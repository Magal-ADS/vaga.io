<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_owner_can_log_in_view_the_dashboard_and_log_out(): void
    {
        $organization = Organization::factory()->create();
        app(TenantContext::class)->set($organization);
        $owner = User::factory()->create([
            'email' => 'owner@example.test',
            'password' => 'senha-de-teste',
            'role' => UserRole::Owner,
        ]);
        Event::factory()->create(['title' => 'Evento desta organização']);
        app(TenantContext::class)->clear();

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee($organization->name);

        $this->post(route('admin.login.store'), [
            'organization_slug' => $organization->slug,
            'email' => 'owner@example.test',
            'password' => 'senha-de-teste',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($owner);
        $this->assertSame($organization->id, session('admin_organization_id'));
        Auth::forgetGuards();
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Evento desta organização');

        $this->post(route('admin.logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_login_is_bound_to_the_selected_organization(): void
    {
        $first = Organization::factory()->create();
        $second = Organization::factory()->create();
        $context = app(TenantContext::class);

        $context->set($first);
        User::factory()->create(['email' => 'admin@example.test', 'password' => 'primeira-senha']);
        Event::factory()->create(['title' => 'Evento da primeira']);

        $context->set($second);
        User::factory()->create(['email' => 'admin@example.test', 'password' => 'segunda-senha']);
        Event::factory()->create(['title' => 'Evento da segunda']);
        $context->clear();

        $this->from(route('login'))->post(route('admin.login.store'), [
            'organization_slug' => $first->slug,
            'email' => 'admin@example.test',
            'password' => 'segunda-senha',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('admin.login.store'), [
            'organization_slug' => $second->slug,
            'email' => 'admin@example.test',
            'password' => 'segunda-senha',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Evento da segunda')
            ->assertDontSee('Evento da primeira');
    }

    public function test_inactive_organization_cannot_log_in(): void
    {
        $organization = Organization::factory()->create(['active' => false]);
        app(TenantContext::class)->set($organization);
        User::factory()->create(['email' => 'admin@example.test', 'password' => 'senha-de-teste']);
        app(TenantContext::class)->clear();

        $this->post(route('admin.login.store'), [
            'organization_slug' => $organization->slug,
            'email' => 'admin@example.test',
            'password' => 'senha-de-teste',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_pages_have_working_links_and_hide_other_organizations_records(): void
    {
        $first = Organization::factory()->create();
        $second = Organization::factory()->create();
        $context = app(TenantContext::class);

        $context->set($first);
        $owner = User::factory()->create(['role' => UserRole::Owner]);
        $event = Event::factory()->create(['title' => 'Evento autorizado', 'is_demo' => true]);
        $registration = Registration::factory()->create(['event_id' => $event->id, 'full_name' => 'Participante visível', 'is_demo' => true]);
        $registration->payments()->create(['type' => 'registration', 'amount' => 110, 'status' => PaymentStatus::Paid]);

        $context->set($second);
        $otherEvent = Event::factory()->create(['title' => 'Evento de outra organização']);
        $otherRegistration = Registration::factory()->create(['event_id' => $otherEvent->id, 'full_name' => 'Participante oculto']);
        $context->clear();

        $this->actingAs($owner)->withSession(['admin_organization_id' => $first->id]);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Dados de demonstração nesta base')->assertSee(route('admin.events.index'))->assertSee(route('admin.registrations.index'));
        $this->get(route('admin.events.index'))->assertOk()->assertSee('Evento autorizado')->assertDontSee('Evento de outra organização');
        $this->get(route('admin.events.show', $event))->assertOk()->assertSee('Ver inscrições (1)');
        $this->get(route('admin.events.show', $otherEvent))->assertNotFound();
        $this->get(route('admin.registrations.index', ['payment_status' => 'paid']))->assertOk()->assertSee('Participante visível')->assertDontSee('Participante oculto');
        $this->get(route('admin.registrations.show', $registration))->assertOk()->assertSee('Participante visível');
        $this->get(route('admin.registrations.show', $otherRegistration))->assertNotFound();
    }

    public function test_policies_allow_only_the_active_organizations_records(): void
    {
        $first = Organization::factory()->create();
        $second = Organization::factory()->create();
        $context = app(TenantContext::class);

        $context->set($first);
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $ownEvent = Event::factory()->create();

        $context->set($second);
        $otherEvent = Event::factory()->create();

        $context->set($first);
        $this->assertTrue(Gate::forUser($admin)->allows('view', $ownEvent));
        $this->assertFalse(Gate::forUser($admin)->allows('view', $otherEvent));

        $context->set($second);
        $this->assertFalse(Gate::forUser($admin)->allows('viewAny', Event::class));
    }

    public function test_seeded_owner_credentials_can_be_overridden_without_plaintext_in_git(): void
    {
        config()->set('seeding.owner_email', 'dono@example.test');
        config()->set('seeding.owner_password_hash', Hash::make('senha-configurada'));

        $this->seed();
        $organization = Organization::firstOrFail();
        app(TenantContext::class)->set($organization);
        $owner = User::where('role', UserRole::Owner->value)->firstOrFail();

        $this->assertSame('dono@example.test', $owner->email);
        $this->assertTrue(Hash::check('senha-configurada', $owner->password));
        $this->assertSame(1, Event::query()->where('is_demo', true)->count());
        $this->assertSame(25, Registration::query()->where('is_demo', true)->count());
    }
}
