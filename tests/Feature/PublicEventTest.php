<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicEventTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_published_event_page_shows_database_details_and_links(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('banners/retiro.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');
        Storage::disk('public')->put('logos/grupo.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');
        $organization = Organization::factory()->create(['name' => 'Grupo Bom Pastor – RCC', 'logo_path' => 'logos/grupo.svg']);
        app(TenantContext::class)->set($organization);
        $event = Event::factory()->create([
            'title' => 'Retiro da comunidade',
            'slug' => 'retiro-da-comunidade',
            'description' => 'Uma programação para toda a família.',
            'status' => EventStatus::Published,
            'registrations_open' => true,
            'starts_on' => today()->addDays(10),
            'ends_on' => today()->addDays(12),
            'location' => 'Monte Alto, SP',
            'registration_price' => 110,
            'shirt_enabled' => true,
            'shirt_price' => 45,
            'banner_path' => 'banners/retiro.svg',
            'whatsapp_group_url' => 'https://chat.whatsapp.com/abc123',
            'payment_methods' => ['pix', 'cash', 'card'],
            'schedule' => [['day' => today()->addDays(10)->toDateString(), 'time' => '18:00', 'activity' => 'Acolhida']],
        ]);
        $event->paymentWindows()->create([
            'starts_on' => today()->addDay(),
            'ends_on' => today()->addDays(5),
            'label' => 'Primeira janela',
            'confirmed' => true,
        ]);

        $this->get(route('events.show', $event->slug))
            ->assertOk()
            ->assertSee('Retiro da comunidade')
            ->assertSee('Grupo Bom Pastor – RCC')
            ->assertSee('Monte Alto, SP')
            ->assertSee('R$ 110,00')
            ->assertSee('R$ 45,00')
            ->assertSee('Acolhida')
            ->assertSee('Primeira janela')
            ->assertSee('PIX')
            ->assertSee('Dinheiro')
            ->assertSee('Cartão')
            ->assertSee('banners/retiro.svg')
            ->assertSee('logos/grupo.svg')
            ->assertSee('https://chat.whatsapp.com/abc123')
            ->assertSee(route('events.registration', $event->slug));

        $this->get(route('home'))->assertOk()->assertSee(route('events.show', $event->slug));
    }

    public function test_draft_inactive_and_other_organizations_events_are_not_public(): void
    {
        $first = Organization::factory()->create(['active' => true]);
        app(TenantContext::class)->set($first);
        $draft = Event::factory()->create(['status' => EventStatus::Draft]);
        $published = Event::factory()->published()->create(['slug' => 'primeiro-evento']);

        $second = Organization::factory()->create(['active' => true]);
        app(TenantContext::class)->set($second);
        $other = Event::factory()->published()->create(['slug' => 'evento-de-outra-organizacao']);

        $this->get(route('events.show', $draft->slug))->assertNotFound();
        $this->get(route('events.show', $other->slug))->assertNotFound();
        $this->get(route('events.show', $published->slug))->assertOk();

        $first->update(['active' => false]);
        $this->get(route('events.show', $published->slug))->assertNotFound();
    }

    public function test_registration_destination_is_clear_and_does_not_accept_a_booking(): void
    {
        $organization = Organization::factory()->create();
        app(TenantContext::class)->set($organization);
        $event = Event::factory()->published()->create();

        $this->get(route('events.registration', $event->slug))
            ->assertOk()
            ->assertSee('Inscrição online em preparação')
            ->assertSee('Nenhuma vaga foi reservada');

        $event->update(['registrations_open' => false]);
        $this->get(route('events.registration', $event->slug))->assertOk()->assertSee('Inscrições encerradas');
    }

    public function test_unsafe_whatsapp_link_is_not_rendered_as_a_link(): void
    {
        $organization = Organization::factory()->create();
        app(TenantContext::class)->set($organization);
        $event = Event::factory()->published()->create([
            'title' => 'Evento <script>alert(1)</script>',
            'whatsapp_group_url' => 'javascript:alert(1)',
        ]);

        $this->get(route('events.show', $event->slug))
            ->assertOk()
            ->assertDontSee('javascript:alert(1)')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('Link do grupo ainda não configurado');
    }

    public function test_organization_routes_keep_same_event_slugs_isolated(): void
    {
        $first = Organization::factory()->create(['name' => 'Primeira organização']);
        app(TenantContext::class)->set($first);
        Event::factory()->published()->create(['slug' => 'retiro', 'title' => 'Retiro da primeira']);

        $second = Organization::factory()->create(['name' => 'Segunda organização']);
        app(TenantContext::class)->set($second);
        Event::factory()->published()->create(['slug' => 'retiro', 'title' => 'Retiro da segunda']);

        $eventUrl = route('organizations.events.show', ['organizationSlug' => $second->slug, 'slug' => 'retiro']);
        $registrationUrl = route('organizations.events.registration', ['organizationSlug' => $second->slug, 'slug' => 'retiro']);

        $this->get(route('organizations.home', $second->slug))
            ->assertOk()
            ->assertSee('Retiro da segunda')
            ->assertDontSee('Retiro da primeira')
            ->assertSee($eventUrl);
        $this->get($eventUrl)
            ->assertOk()
            ->assertSee('Retiro da segunda')
            ->assertDontSee('Retiro da primeira')
            ->assertSee($registrationUrl);
        $this->get($registrationUrl)->assertOk()->assertSee($eventUrl);
        $this->get(route('events.show', 'retiro'))->assertOk()->assertSee('Retiro da primeira');

        $second->update(['active' => false]);
        $this->get(route('organizations.home', $second->slug))->assertNotFound();
        $this->get($eventUrl)->assertNotFound();
    }
}
