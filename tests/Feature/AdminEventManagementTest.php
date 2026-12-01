<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\ShirtSize;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminEventManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
    }

    private function signIn(Organization $organization): User
    {
        app(TenantContext::class)->set($organization);
        $user = User::factory()->create(['role' => UserRole::Admin]);
        app(TenantContext::class)->clear();
        $this->actingAs($user)->withSession(['admin_organization_id' => $organization->id]);

        return $user;
    }

    private function eventData(array $overrides = []): array
    {
        return array_replace([
            'title' => 'Retiro de Carnaval 2027',
            'category' => 'Retiro',
            'description' => 'Cinco dias de espiritualidade, diversão e festas em Monte Alto.',
            'schedule_overview' => 'Celebrações, oração e convivência durante cinco dias.',
            'starts_on' => '05/02/2027',
            'ends_on' => '09/02/2027',
            'location' => 'Escola Norival Mendes, Monte Alto – SP',
            'minimum_age' => 12,
            'registration_price' => '110.00',
            'shirt_enabled' => '1',
            'shirt_price' => '45.00',
            'payment_methods' => ['pix', 'cash', 'card'],
            'whatsapp_group_url' => 'https://chat.whatsapp.com/ConviteDeTeste2027',
            'status' => 'published',
            'registrations_open' => '1',
            'schedule' => [['day' => '05/02/2027', 'time' => '18:00', 'activity' => 'Acolhida e abertura']],
            'payment_windows' => [
                ['label' => 'Primeira janela', 'starts_on' => '10/12/2026', 'ends_on' => '10/01/2027', 'confirmed' => '1'],
                ['label' => 'Data a confirmar', 'starts_on' => '20/01/2027', 'ends_on' => '20/01/2027', 'confirmed' => '0'],
            ],
        ], $overrides);
    }

    public function test_admin_creates_the_first_event_with_schedule_payment_windows_and_public_banner(): void
    {
        $organization = Organization::factory()->create(['name' => 'Grupo de Oração Bom Pastor – RCC']);
        $this->signIn($organization);

        $this->get(route('admin.events.create'))->assertOk()->assertSee('Criar evento')->assertSee('Ainda não há tamanhos cadastrados');
        $this->post(route('admin.events.store'), $this->eventData([
            'banner' => UploadedFile::fake()->image('arte-oficial.png'),
            'shirt_image' => UploadedFile::fake()->image('camiseta.png'),
            'shirt_size_chart' => UploadedFile::fake()->image('medidas.png'),
            'shirt_size_chart_adult' => UploadedFile::fake()->image('medidas-adulto.png'),
            'shirt_size_chart_baby_look' => UploadedFile::fake()->image('medidas-baby-look.png'),
        ]))->assertRedirect();

        app(TenantContext::class)->set($organization);
        $event = Event::query()->firstOrFail();
        $this->assertSame('retiro-de-carnaval-2027', $event->slug);
        $this->assertSame(EventStatus::Published, $event->status);
        $this->assertFalse($event->is_demo);
        $this->assertSame('2027-02-05', $event->schedule[0]['day']);
        $this->assertSame('Celebrações, oração e convivência durante cinco dias.', $event->schedule_overview);
        $this->assertSame(2, $event->paymentWindows()->count());
        $this->assertSame('https://chat.whatsapp.com/ConviteDeTeste2027', $event->whatsapp_group_url);
        $this->assertFalse($event->paymentWindows()->where('label', 'Data a confirmar')->firstOrFail()->confirmed);
        Storage::disk('public')->assertExists($event->banner_path);
        Storage::disk('public')->assertExists($event->shirt_image_path);
        Storage::disk('public')->assertExists($event->shirt_size_chart_path);
        Storage::disk('public')->assertExists($event->shirt_size_chart_adult_path);
        Storage::disk('public')->assertExists($event->shirt_size_chart_baby_look_path);
        $this->assertNotSame($event->shirt_image_path, $event->shirt_size_chart_path);
        $this->assertSame('event.created', AuditLog::query()->firstOrFail()->action);

        $this->get(route('admin.events.show', $event))->assertOk()->assertSee('A opção “Sim” só aparece na inscrição')->assertSee('Tabela de medidas infantil')->assertSee('Tabela de medidas adulto')->assertSee('Tabela de medidas baby look');

        $this->get(route('organizations.events.show', [$organization->slug, $event->slug]))
            ->assertOk()->assertSee('Acolhida e abertura')->assertSee('Celebrações, oração e convivência durante cinco dias.')->assertSee('https://chat.whatsapp.com/ConviteDeTeste2027')->assertSee(Storage::disk('public')->url($event->banner_path));
        $this->get(route('organizations.home', $organization->slug))->assertOk()->assertSee('Retiro de Carnaval 2027')->assertSee(Storage::disk('public')->url($event->banner_path));
        $this->get(route('organizations.events.registration', [$organization->slug, $event->slug]))->assertOk()->assertSee('A organização ainda precisa cadastrar os tamanhos disponíveis.');
        foreach (['organizations.events.show', 'organizations.events.registration'] as $route) {
            $this->get(route($route, [$organization->slug, $event->slug]))
                ->assertSee(Storage::disk('public')->url($event->shirt_image_path))
                ->assertSee(Storage::disk('public')->url($event->shirt_size_chart_path))
                ->assertSee(Storage::disk('public')->url($event->shirt_size_chart_adult_path))
                ->assertSee(Storage::disk('public')->url($event->shirt_size_chart_baby_look_path));
        }
        ShirtSize::factory()->create(['label' => 'M']);
        $this->get(route('organizations.events.shirts.create', [$organization->slug, $event->slug]))
            ->assertOk()
            ->assertSee('Ver medidas infantil')
            ->assertSee('Ver medidas adulto')
            ->assertSee('Ver medidas baby look');
    }

    public function test_event_can_be_updated_without_changing_its_public_url_and_old_art_is_removed(): void
    {
        $organization = Organization::factory()->create();
        $this->signIn($organization);
        app(TenantContext::class)->set($organization);
        $event = Event::factory()->published()->create(['title' => 'Retiro original', 'slug' => 'retiro-original']);
        $event->paymentWindows()->create(['label' => 'Antigo', 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-02', 'confirmed' => true]);
        $oldBanner = UploadedFile::fake()->image('antigo.png')->storePublicly('event-banners/test', 'public');
        $oldShirt = UploadedFile::fake()->image('camiseta-antiga.png')->storePublicly('event-images/test', 'public');
        $oldChart = UploadedFile::fake()->image('medidas-antigas.png')->storePublicly('event-images/test', 'public');
        $oldAdultChart = UploadedFile::fake()->image('medidas-adulto-antigas.png')->storePublicly('event-images/test', 'public');
        $event->update(['banner_path' => $oldBanner, 'shirt_image_path' => $oldShirt, 'shirt_size_chart_path' => $oldChart, 'shirt_size_chart_adult_path' => $oldAdultChart]);
        app(TenantContext::class)->clear();

        $this->get(route('admin.events.edit', $event))->assertOk()->assertSee('Retiro original');
        $this->put(route('admin.events.update', $event), $this->eventData([
            'title' => 'Retiro atualizado',
            'requires_photo_current' => '0',
            'requires_photo_childhood' => '1',
            'requires_photo_family' => '0',
            'status' => 'draft',
            'registrations_open' => '0',
            'banner' => UploadedFile::fake()->image('novo.png'),
            'shirt_image' => UploadedFile::fake()->image('camiseta-nova.png'),
            'remove_shirt_size_chart' => '1',
            'shirt_size_chart_baby_look' => UploadedFile::fake()->image('medidas-baby-look-novas.png'),
        ]))->assertRedirect(route('admin.events.show', $event));

        app(TenantContext::class)->set($organization);
        $event->refresh();
        $this->assertSame('retiro-original', $event->slug);
        $this->assertSame(EventStatus::Draft, $event->status);
        $this->assertFalse($event->registrations_open);
        $this->assertFalse($event->requires_photo_current);
        $this->assertTrue($event->requires_photo_childhood);
        $this->assertFalse($event->requires_photo_family);
        $this->assertSame(2, $event->paymentWindows()->count());
        Storage::disk('public')->assertMissing($oldBanner);
        Storage::disk('public')->assertMissing($oldShirt);
        Storage::disk('public')->assertMissing($oldChart);
        Storage::disk('public')->assertExists($event->banner_path);
        Storage::disk('public')->assertExists($event->shirt_image_path);
        $this->assertNull($event->shirt_size_chart_path);
        $this->assertSame($oldAdultChart, $event->shirt_size_chart_adult_path);
        Storage::disk('public')->assertExists($oldAdultChart);
        Storage::disk('public')->assertExists($event->shirt_size_chart_baby_look_path);
        $this->assertSame('event.updated', AuditLog::query()->firstOrFail()->action);
        $this->get(route('organizations.events.show', [$organization->slug, $event->slug]))->assertNotFound();
    }

    public function test_first_retreat_shows_adapted_concept_art_until_official_art_is_uploaded(): void
    {
        $organization = Organization::factory()->create(['name' => 'Grupo de Oração Bom Pastor – RCC']);
        app(TenantContext::class)->set($organization);
        $event = Event::factory()->published()->create([
            'title' => 'Retiro de Carnaval 2027',
            'slug' => 'retiro-de-carnaval-2027',
            'starts_on' => '2027-02-05',
            'ends_on' => '2027-02-09',
            'location' => 'Escola Norival Mendes, Monte Alto – SP',
        ]);
        app(TenantContext::class)->clear();

        $this->get(route('organizations.events.show', [$organization->slug, $event->slug]))
            ->assertOk()->assertSee('Arte conceito adaptada')->assertSee('Escola Norival Mendes', false);
        $this->get(route('organizations.home', $organization->slug))
            ->assertOk()->assertSee('card-cover-concept');
        $this->assertFileExists(resource_path('images/retiro-2027-conceito-padrao.png'));

        $banner = UploadedFile::fake()->image('arte-oficial.png')->storePublicly('event-banners/test', 'public');
        app(TenantContext::class)->set($organization);
        $event->update(['banner_path' => $banner]);
        app(TenantContext::class)->clear();

        $this->get(route('organizations.events.show', [$organization->slug, $event->slug]))
            ->assertOk()->assertDontSee('Arte conceito adaptada')->assertSee(Storage::disk('public')->url($banner));
    }

    public function test_invalid_schedule_dates_and_unsafe_art_are_rejected(): void
    {
        $organization = Organization::factory()->create();
        $this->signIn($organization);

        $this->post(route('admin.events.store'), $this->eventData([
            'schedule' => [['day' => '10/02/2027', 'time' => '18:00', 'activity' => 'Fora do retiro']],
        ]))->assertSessionHasErrors('schedule.0.day');

        $this->post(route('admin.events.store'), $this->eventData([
            'banner' => UploadedFile::fake()->create('arte.svg', 1, 'image/svg+xml'),
        ]))->assertSessionHasErrors('banner');

        $this->post(route('admin.events.store'), $this->eventData([
            'status' => 'draft',
        ]))->assertSessionHasErrors('registrations_open');

        $this->post(route('admin.events.store'), $this->eventData([
            'whatsapp_group_url' => 'https://example.com/grupo',
        ]))->assertSessionHasErrors('whatsapp_group_url');

        $this->assertDatabaseCount('events', 0);
    }

    public function test_admin_cannot_edit_other_organizations_event_or_delete_one_with_registrations(): void
    {
        $first = Organization::factory()->create();
        $second = Organization::factory()->create();
        $this->signIn($first);
        app(TenantContext::class)->set($second);
        $other = Event::factory()->create();
        app(TenantContext::class)->set($first);
        $own = Event::factory()->create();
        Registration::factory()->create(['event_id' => $own->id]);
        app(TenantContext::class)->clear();

        $this->get(route('admin.events.edit', $other))->assertNotFound();
        $this->put(route('admin.events.update', $other), $this->eventData())->assertNotFound();
        $this->delete(route('admin.events.destroy', $other))->assertNotFound();
        $this->delete(route('admin.events.destroy', $own))->assertSessionHasErrors('event');
        $this->assertDatabaseHas('events', ['id' => $own->id, 'deleted_at' => null]);
    }

    public function test_empty_event_can_be_deleted_with_its_public_art(): void
    {
        $organization = Organization::factory()->create();
        $this->signIn($organization);
        app(TenantContext::class)->set($organization);
        $event = Event::factory()->create();
        $banner = UploadedFile::fake()->image('cartaz.png')->storePublicly('event-banners/test', 'public');
        $event->update(['banner_path' => $banner]);
        app(TenantContext::class)->clear();

        $this->delete(route('admin.events.destroy', $event))->assertRedirect(route('admin.events.index'));
        $this->assertSoftDeleted($event);
        Storage::disk('public')->assertMissing($banner);
        app(TenantContext::class)->set($organization);
        $this->assertSame('event.deleted', AuditLog::query()->firstOrFail()->action);
    }
}
