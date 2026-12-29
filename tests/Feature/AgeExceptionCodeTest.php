<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AgeExceptionCode;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgeExceptionCodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function event(): Event
    {
        $organization = Organization::factory()->create();
        app(TenantContext::class)->set($organization);

        return Event::factory()->published()->create([
            'shirt_enabled' => false,
            'requires_photo_current' => false,
            'requires_photo_childhood' => false,
            'requires_photo_family' => false,
        ]);
    }

    private function signIn(Event $event): void
    {
        app(TenantContext::class)->set($event->organization);
        $user = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($user)->withSession(['admin_organization_id' => $event->organization_id]);
    }

    private function code(Event $event, int $age = 11, int $duration = 30): string
    {
        $this->signIn($event);
        $this->post(route('admin.events.age-exceptions.store', $event), [
            'authorized_age' => $age,
            'duration_minutes' => $duration,
            'reason' => 'Autorização excepcional acordada com a coordenação.',
        ])->assertRedirect(route('admin.events.age-exceptions.index', $event));

        return session('generated_age_exception_code');
    }

    private function registrationData(Event $event, int $age, ?string $code = null, string $name = 'Maria de Souza'): array
    {
        return [
            'full_name' => $name,
            'birth_date' => $event->starts_on->copy()->subYears($age)->subDays(2)->format('d/m/Y'),
            'age_exception_code' => $code,
            'has_phone' => '0',
            'address' => 'Rua das Flores, 123, Centro, Monte Alto, SP',
            'guardian_one_name' => 'Ana de Souza',
            'guardian_one_phone' => '(16) 99999-2345',
            'guardian_two_name' => 'João de Souza',
            'guardian_two_phone' => '(16) 99999-3456',
            'uses_continuous_medication' => '0',
            'likes_dancing' => '1',
            'likes_games' => '0',
            'sings' => '0',
            'dances' => '0',
            'previous_retreat' => '0',
            'authorizes_image' => '0',
            'guardians_consent' => '1',
            'privacy_accepted' => '1',
        ];
    }

    public function test_admin_creates_one_use_code_and_minor_can_register_without_changing_public_age(): void
    {
        $event = $this->event();
        $this->get(route('admin.events.age-exceptions.index', $event))->assertRedirect(route('login'));
        $code = $this->code($event);
        $this->assertMatchesRegularExpression('/^[A-F0-9]{6}-[A-F0-9]{6}$/', $code);
        $authorization = AgeExceptionCode::query()->firstOrFail();
        $this->assertSame(11, $authorization->authorized_age);
        $this->assertSame(hash('sha256', str_replace('-', '', $code)), $authorization->code_hash);
        $this->get(route('admin.events.age-exceptions.index', $event))->assertOk()->assertSee($code);
        $this->get(route('admin.events.age-exceptions.index', $event))->assertOk()->assertDontSee($code);
        $this->get(route('admin.events.age-exceptions.tutorial', $event))->assertOk()->assertHeader('Content-Type', 'video/mp4');
        $this->get(route('events.show', $event->slug))->assertSee('12 anos');

        $url = route('events.registration.store', $event->slug);
        $this->post($url, $this->registrationData($event, 11))->assertSessionHasErrors('birth_date');
        $this->post($url, $this->registrationData($event, 10, $code))->assertSessionHasErrors('age_exception_code');
        $this->post($url, array_replace($this->registrationData($event, 11, $code, 'Joana de Souza'), ['guardians_consent' => '0']))->assertSessionHasErrors('guardians_consent');
        $this->assertNull($authorization->fresh()->used_at);

        $this->post($url, $this->registrationData($event, 11, $code))->assertRedirect();
        $registration = Registration::query()->firstOrFail();
        $this->assertSame($registration->id, $authorization->fresh()->registration_id);
        $this->assertNotNull($authorization->fresh()->used_at);
        $this->get(route('admin.registrations.show', $registration))->assertSee('Liberação de idade')->assertSee('Autorização excepcional acordada');
        $this->post($url, $this->registrationData($event, 11, $code, 'Outra Criança'))->assertSessionHasErrors('age_exception_code');
        $this->assertDatabaseCount('registrations', 1);
    }

    public function test_code_expires_and_only_works_for_its_event(): void
    {
        $event = $this->event();
        $otherEvent = Event::factory()->published()->create([
            'shirt_enabled' => false,
            'requires_photo_current' => false,
            'requires_photo_childhood' => false,
            'requires_photo_family' => false,
        ]);
        $code = $this->code($event, 11, 30);
        $this->post(route('organizations.events.registration.store', ['organizationSlug' => $event->organization->slug, 'slug' => $otherEvent->slug]), $this->registrationData($otherEvent, 11, $code))
            ->assertSessionHasErrors('age_exception_code');

        $this->travel(31)->minutes();
        $this->post(route('events.registration.store', $event->slug), $this->registrationData($event, 11, $code))
            ->assertSessionHasErrors('age_exception_code');
        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_admin_can_cancel_unused_code_and_another_organization_cannot_access_it(): void
    {
        $event = $this->event();
        $code = $this->code($event);
        $authorization = AgeExceptionCode::query()->firstOrFail();
        $otherOrganization = Organization::factory()->create();
        app(TenantContext::class)->set($otherOrganization);
        $otherUser = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($otherUser)->withSession(['admin_organization_id' => $otherOrganization->id]);
        $this->get(route('admin.events.age-exceptions.index', $event))->assertNotFound();
        $this->get(route('admin.events.age-exceptions.tutorial', $event))->assertNotFound();
        $this->delete(route('admin.events.age-exceptions.destroy', ['event' => $event, 'code' => $authorization]))->assertNotFound();

        $this->signIn($event);
        $this->delete(route('admin.events.age-exceptions.destroy', ['event' => $event, 'code' => $authorization]))->assertRedirect();
        $this->assertNotNull($authorization->fresh()->revoked_at);
        $this->post(route('events.registration.store', $event->slug), $this->registrationData($event, 11, $code))
            ->assertSessionHasErrors('age_exception_code');
    }
}
