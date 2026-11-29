<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $this->withoutVite();
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee(config('app.name'));
    }

    public function test_home_shows_published_events_from_the_active_organization(): void
    {
        $this->withoutVite();
        $organization = Organization::factory()->create(['active' => true]);
        app(TenantContext::class)->set($organization);
        Event::factory()->create(['title' => 'Retiro visível', 'status' => EventStatus::Published, 'ends_on' => today()->addDays(5)]);
        Event::factory()->create(['title' => 'Rascunho oculto', 'status' => EventStatus::Draft, 'ends_on' => today()->addDays(5)]);
        $otherOrganization = Organization::factory()->create(['active' => true]);
        app(TenantContext::class)->set($otherOrganization);
        Event::factory()->create(['title' => 'Evento de outra organização', 'status' => EventStatus::Published, 'ends_on' => today()->addDays(5)]);

        $this->get('/')->assertOk()->assertSee('Retiro visível')->assertDontSee('Rascunho oculto')->assertDontSee('Evento de outra organização');
    }
}
