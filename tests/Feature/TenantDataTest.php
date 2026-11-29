<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Exemption;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\RegistrationPhoto;
use App\Models\ShirtOrder;
use App\Models\Sponsor;
use App\Models\User;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Tests\TestCase;

class TenantDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_tenant_record_cannot_be_created_without_an_active_organization(): void
    {
        $organization = Organization::factory()->create();

        $this->expectException(LogicException::class);
        Event::factory()->create(['organization_id' => $organization->id]);
    }

    public function test_tenant_queries_fail_closed_and_cross_tenant_updates_are_rejected(): void
    {
        $first = Organization::factory()->create();
        $second = Organization::factory()->create();
        $context = app(TenantContext::class);

        $context->set($first);
        $firstEvent = Event::factory()->create();

        $context->set($second);
        $secondEvent = Event::factory()->create();
        $this->assertSame([$secondEvent->id], Event::pluck('id')->all());

        $context->clear();
        $this->assertSame(0, Event::count());

        $context->set($first);
        $this->assertSame([$firstEvent->id], Event::pluck('id')->all());

        $this->expectException(LogicException::class);
        $secondEvent->title = 'Alteração indevida';
        $secondEvent->save();
    }

    public function test_health_fields_are_encrypted_at_rest_and_age_is_derived(): void
    {
        $this->travelTo(Carbon::parse('2026-11-29'));
        $organization = Organization::factory()->create();
        app(TenantContext::class)->set($organization);
        $event = Event::factory()->create();

        $registration = Registration::factory()->create([
            'event_id' => $event->id,
            'allergy' => 'Amendoim',
            'dietary_restriction' => 'Sem lactose',
            'birth_date' => '2012-05-10',
        ]);

        $raw = DB::table('registrations')->where('id', $registration->id)->first();
        $this->assertNotSame('Amendoim', $raw->allergy);
        $this->assertNotSame('Sem lactose', $raw->dietary_restriction);
        $this->assertSame('Amendoim', $registration->fresh()->allergy);
        $this->assertSame(14, $registration->age);
    }

    public function test_a_registration_cannot_point_to_another_organizations_event(): void
    {
        $first = Organization::factory()->create();
        $second = Organization::factory()->create();
        $context = app(TenantContext::class);
        $context->set($second);
        $otherEvent = Event::factory()->create();

        $context->set($first);
        $this->expectException(QueryException::class);
        Registration::factory()->create(['event_id' => $otherEvent->id]);
    }

    public function test_seeders_create_the_first_event_and_are_safe_to_run_again(): void
    {
        Storage::fake('local');
        config()->set('seeding.owner_email', null);
        config()->set('seeding.owner_password_hash', null);
        $this->seed();
        $this->seed();

        $organization = Organization::where('slug', 'grupo-de-oracao-bom-pastor-rcc')->firstOrFail();
        app(TenantContext::class)->set($organization);

        $this->assertSame(3, User::count());
        $this->assertSame(1, Event::count());
        $this->assertSame(2, Event::first()->paymentWindows()->count());
        $this->assertSame(25, Registration::count());
        $this->assertSame(9, ShirtOrder::count());
        $this->assertSame(2, Sponsor::count());
        $this->assertSame(5, Exemption::count());
        $this->assertSame(3, RegistrationPhoto::count());
        $this->assertSame(34, Payment::count());
        $this->assertGreaterThan(0, Registration::all()->filter(fn (Registration $registration) => $registration->age < 18)->count());
        Storage::disk('local')->assertExists('seed/placeholder-avatar.svg');
    }
}
