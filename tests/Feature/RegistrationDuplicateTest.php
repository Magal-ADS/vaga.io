<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\ShirtOrder;
use App\Models\ShirtSize;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class RegistrationDuplicateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function fixture(): array
    {
        $organization = Organization::factory()->create();
        app(TenantContext::class)->set($organization);
        $admin = User::factory()->create();
        $event = Event::factory()->create();
        $kept = Registration::factory()->for($event)->create(['full_name' => 'Participante repetido']);
        $duplicate = Registration::factory()->for($event)->create(['full_name' => 'Participante repetido', 'uses_continuous_medication' => '1', 'continuous_medication_details' => 'Remédio de teste']);
        $duplicate->payments()->create(['type' => 'registration', 'amount' => 110, 'status' => PaymentStatus::Unpaid]);
        $size = ShirtSize::factory()->create();
        $order = ShirtOrder::factory()->for($event)->for($size, 'size')->create(['registration_id' => $duplicate->id, 'name' => 'Camiseta da duplicata']);
        $order->payments()->create(['type' => 'shirt', 'amount' => 45, 'status' => PaymentStatus::Unpaid]);
        $this->actingAs($admin)->withSession(['admin_organization_id' => $organization->id]);

        return [$event, $kept, $duplicate, $order];
    }

    public function test_admin_cancels_duplicate_with_audit_and_active_lists_exclude_it(): void
    {
        [$event, $kept, $duplicate, $order] = $this->fixture();
        $this->patch(route('admin.registrations.duplicate.cancel', $duplicate), [
            'kept_registration_code' => strtolower($kept->tracking_code),
            'reason' => 'Inscrição enviada duas vezes',
            'confirm' => '1',
        ])->assertRedirect(route('admin.registrations.show', $duplicate));

        $this->assertSame(RegistrationStatus::Canceled, $duplicate->fresh()->status);
        $this->assertSame($kept->id, $duplicate->fresh()->duplicate_of_registration_id);
        $this->assertSame(1, AuditLog::query()->where('action', 'registration.duplicate_canceled')->count());
        $this->get(route('admin.registrations.index'))->assertOk()->assertDontSee($duplicate->tracking_code);
        $this->get(route('admin.registrations.index', ['registration_status' => 'canceled']))->assertOk()->assertSee($duplicate->tracking_code);
        $this->get(route('admin.shirts.index'))->assertOk()->assertDontSee($order->name);
        $registrationsReport = $this->get(route('admin.reports.download', ['type' => 'registrations_all', 'order' => 'registration', 'format' => 'xlsx']));
        $registrationsReport->assertOk();
        $registrationRows = IOFactory::load($registrationsReport->baseResponse->getFile()->getPathname())->getActiveSheet()->toArray();
        $this->assertSame([$kept->tracking_code], array_column(array_slice($registrationRows, 1), 3));
        $medicationReport = $this->get(route('admin.reports.download', ['type' => 'medications', 'order' => 'registration', 'format' => 'xlsx']));
        $medicationReport->assertOk();
        $this->assertCount(1, IOFactory::load($medicationReport->baseResponse->getFile()->getPathname())->getActiveSheet()->toArray());
        $shirtsReport = $this->get(route('admin.reports.download', ['type' => 'shirts_all', 'order' => 'registration', 'format' => 'xlsx']));
        $shirtsReport->assertOk();
        $this->assertCount(1, IOFactory::load($shirtsReport->baseResponse->getFile()->getPathname())->getActiveSheet()->toArray());
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Total de inscritos</span><strong>1</strong>', false);
        $this->get(route('admin.registrations.show', $duplicate))->assertOk()->assertSee($kept->tracking_code)->assertSee('Inscrição enviada duas vezes');
        $this->patch(route('admin.registrations.group.update', $duplicate), ['joined_group' => '1'])->assertStatus(409);
        $this->post(route('admin.registrations.payments.update', ['registration' => $duplicate->id, 'payment' => $duplicate->payments->first()->id]), ['status' => 'unpaid', 'amount' => '110'])->assertStatus(409);
        $this->assertDatabaseCount('registrations', 2);
        $this->assertDatabaseCount('shirt_orders', 1);
    }

    public function test_paid_and_cross_event_targets_are_rejected(): void
    {
        [$event, $kept, $duplicate] = $this->fixture();
        $otherEvent = Event::factory()->create();
        $other = Registration::factory()->for($otherEvent)->create();
        $url = route('admin.registrations.duplicate.cancel', $duplicate);
        $payload = ['kept_registration_code' => $other->tracking_code, 'reason' => 'Inscrição enviada duas vezes', 'confirm' => '1'];
        $this->patch($url, $payload)->assertSessionHasErrors('kept_registration_code');

        $duplicate->payments()->first()->update(['status' => PaymentStatus::Paid]);
        $this->patch($url, [...$payload, 'kept_registration_code' => $kept->tracking_code])
            ->assertSessionHasErrors('kept_registration_code');
        $this->assertSame(RegistrationStatus::Pending, $duplicate->fresh()->status);
    }

    public function test_paid_shirt_prevents_canceling_duplicate(): void
    {
        [, $kept, $duplicate, $order] = $this->fixture();
        $order->payments()->first()->update(['status' => PaymentStatus::Paid]);

        $this->patch(route('admin.registrations.duplicate.cancel', $duplicate), [
            'kept_registration_code' => $kept->tracking_code,
            'reason' => 'Inscrição enviada duas vezes',
            'confirm' => '1',
        ])->assertSessionHasErrors('kept_registration_code');
        $this->assertSame(RegistrationStatus::Pending, $duplicate->fresh()->status);
    }

    public function test_admin_cannot_cancel_registration_from_another_organization(): void
    {
        [, $kept, $duplicate] = $this->fixture();
        $otherOrganization = Organization::factory()->create();
        app(TenantContext::class)->set($otherOrganization);
        $otherAdmin = User::factory()->create();
        $this->actingAs($otherAdmin)->withSession(['admin_organization_id' => $otherOrganization->id]);

        $this->patch(route('admin.registrations.duplicate.cancel', $duplicate), [
            'kept_registration_code' => $kept->tracking_code,
            'reason' => 'Inscrição enviada duas vezes',
            'confirm' => '1',
        ])->assertNotFound();
        $this->assertDatabaseHas('registrations', ['id' => $duplicate->id, 'status' => RegistrationStatus::Pending->value]);
    }
}
