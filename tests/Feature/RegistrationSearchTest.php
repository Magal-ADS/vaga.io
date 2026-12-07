<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_search_finds_older_and_canceled_registrations_across_filters_and_stays_inside_organization(): void
    {
        $organization = Organization::factory()->create();
        app(TenantContext::class)->set($organization);
        $admin = User::factory()->create();
        $event = Event::factory()->create();
        $older = Registration::factory()->for($event)->create([
            'full_name' => 'Érica Beatriz de Paula',
            'joined_group' => true,
            'created_at' => now()->subDays(3),
        ]);
        $canceled = Registration::factory()->for($event)->create([
            'full_name' => 'Erica Beatriz cancelada',
            'status' => RegistrationStatus::Canceled,
            'created_at' => now()->subDays(2),
        ]);
        Registration::factory()->count(21)->for($event)->create(['created_at' => now()]);

        $otherOrganization = Organization::factory()->create();
        app(TenantContext::class)->set($otherOrganization);
        $otherEvent = Event::factory()->create();
        $other = Registration::factory()->for($otherEvent)->create(['full_name' => 'Erica de outra organização']);
        app(TenantContext::class)->set($organization);
        $this->actingAs($admin)->withSession(['admin_organization_id' => $organization->id]);

        $this->get(route('admin.registrations.index'))
            ->assertOk()
            ->assertDontSee($older->tracking_code)
            ->assertSee('Exibindo 1–20 nesta página');

        $this->get(route('admin.registrations.index', ['group_status' => 'missing']))
            ->assertOk()
            ->assertDontSee($older->tracking_code)
            ->assertSee('Filtros ativos')
            ->assertSee('Grupo: Ainda não entrou')
            ->assertSee('Mostrar todas as ativas');

        $this->get(route('admin.registrations.index', [
            'q' => 'erica beatriz',
            'group_status' => 'missing',
            'payment_status' => 'paid',
            'registration_status' => 'active',
        ]))->assertOk()
            ->assertSee($older->tracking_code)
            ->assertSee($canceled->tracking_code)
            ->assertDontSee($other->tracking_code)
            ->assertSee('2 resultados')
            ->assertSee('ignora os filtros');

        $this->get(route('admin.registrations.index', ['q' => strtolower($older->tracking_code)]))
            ->assertOk()
            ->assertSee($older->tracking_code)
            ->assertDontSee($canceled->tracking_code);
    }

    public function test_group_change_explains_which_list_contains_the_registration(): void
    {
        $organization = Organization::factory()->create();
        app(TenantContext::class)->set($organization);
        $admin = User::factory()->create();
        $event = Event::factory()->create();
        $record = Registration::factory()->for($event)->create(['joined_group' => false]);
        $this->actingAs($admin)->withSession(['admin_organization_id' => $organization->id]);

        $this->from(route('admin.registrations.show', $record))
            ->patch(route('admin.registrations.group.update', $record), ['joined_group' => '1'])
            ->assertRedirect(route('admin.registrations.show', $record))
            ->assertSessionHas('group_update', 'joined')
            ->assertSessionHas('success', fn (string $message) => str_contains($message, 'saiu da lista'));

        $this->get(route('admin.registrations.index', ['group_status' => 'missing']))
            ->assertDontSee($record->tracking_code);
        $this->get(route('admin.registrations.index', ['group_status' => 'joined']))
            ->assertSee($record->tracking_code);
    }

    public function test_tutorial_video_is_available_only_in_the_admin_panel(): void
    {
        $this->get(route('admin.registrations.tutorial'))->assertRedirect(route('login'));

        $organization = Organization::factory()->create();
        app(TenantContext::class)->set($organization);
        $admin = User::factory()->create();
        $this->actingAs($admin)->withSession(['admin_organization_id' => $organization->id]);

        $response = $this->get(route('admin.registrations.tutorial'))
            ->assertOk()
            ->assertHeader('Content-Type', 'video/mp4');
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }
}
