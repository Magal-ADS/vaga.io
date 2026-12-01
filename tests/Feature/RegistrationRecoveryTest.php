<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationRecoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guardian_phone_recovers_code_and_invalidates_previous_code(): void
    {
        $organization = Organization::factory()->create();
        app(TenantContext::class)->set($organization);
        $event = Event::factory()->published()->create();
        $registration = Registration::factory()->create([
            'event_id' => $event->id,
            'full_name' => 'Maria de Souza',
            'phone' => null,
            'guardian_one_phone' => '16999991234',
            'guardian_two_phone' => '16999994567',
        ]);
        $oldCode = $registration->tracking_code;
        app(TenantContext::class)->clear();

        $this->get(route('events.tracking', $event->slug))->assertSee('Perdi meu código de acompanhamento');
        $this->post(route('events.tracking.recovery.search', $event->slug), ['phone' => '(16) 99999-1234'])
            ->assertOk()->assertSee('Inscrição de Maria')->assertSee('Gerar novo código')->assertDontSee($oldCode);
        $this->post(route('events.tracking.recovery.renew', [$event->slug, $registration->id]))
            ->assertRedirect(route('events.tracking.recovery.confirmation', $event->slug));

        app(TenantContext::class)->set($organization);
        $newCode = $registration->refresh()->tracking_code;
        $this->assertNotSame($oldCode, $newCode);
        $this->assertSame(8, strlen($newCode));
        $this->assertSame('registration.tracking_code_renewed', AuditLog::query()->firstOrFail()->action);
        app(TenantContext::class)->clear();

        $this->get(route('events.tracking.recovery.confirmation', $event->slug))
            ->assertOk()->assertSee($newCode)->assertSee('Copiar código');
        $this->post(route('events.tracking.lookup', $event->slug), ['code' => $oldCode, 'phone' => '16999991234'])
            ->assertOk()->assertSee('Código ou telefone não conferem');
        $this->post(route('events.tracking.lookup', $event->slug), ['code' => $newCode, 'phone' => '16999994567'])
            ->assertOk()->assertSee('Inscrição de Maria');
        $this->post(route('events.tracking.recovery.renew', [$event->slug, $registration->id]))
            ->assertRedirect(route('events.tracking.recovery', $event->slug));
    }

    public function test_recovery_stays_inside_event_and_requires_matched_phone_session(): void
    {
        $organization = Organization::factory()->create();
        app(TenantContext::class)->set($organization);
        $event = Event::factory()->published()->create();
        $otherEvent = Event::factory()->published()->create();
        $registration = Registration::factory()->create(['event_id' => $event->id, 'full_name' => 'Ana Souza', 'phone' => '16999991234']);
        $sibling = Registration::factory()->create(['event_id' => $event->id, 'full_name' => 'Pedro Souza', 'phone' => null, 'guardian_one_phone' => '16999991234']);
        $otherRegistration = Registration::factory()->create(['event_id' => $otherEvent->id, 'phone' => '16999991234']);
        app(TenantContext::class)->clear();

        $this->post(route('events.tracking.recovery.renew', [$event->slug, $registration->id]))
            ->assertRedirect(route('events.tracking.recovery', $event->slug));
        $this->post(route('events.tracking.recovery.search', $event->slug), ['phone' => '16999991234'])
            ->assertOk()->assertSee('Inscrição de Ana')->assertSee('Inscrição de Pedro')
            ->assertDontSee($otherRegistration->tracking_code);
        $this->post(route('events.tracking.recovery.renew', [$event->slug, $otherRegistration->id]))
            ->assertNotFound();
        $this->post(route('events.tracking.recovery.renew', [$event->slug, $sibling->id]))->assertRedirect();
        $this->assertDatabaseHas('registrations', ['id' => $registration->id, 'tracking_code' => $registration->tracking_code]);
    }
}
