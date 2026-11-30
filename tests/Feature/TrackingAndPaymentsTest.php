<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\ShirtOrder;
use App\Models\ShirtSize;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TrackingAndPaymentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
    }

    private function registration(): Registration
    {
        $organization = Organization::factory()->create();
        app(TenantContext::class)->set($organization);
        $event = Event::factory()->published()->create(['slug' => 'retiro']);
        $registration = Registration::factory()->create([
            'event_id' => $event->id,
            'tracking_code' => 'TESTCODE12345678',
            'full_name' => 'Maria Oliveira',
            'phone' => '16997452876',
        ]);
        $registration->payments()->create(['type' => 'registration', 'amount' => 110, 'status' => PaymentStatus::Unpaid]);

        return $registration;
    }

    private function asAdmin(Registration $registration): User
    {
        app(TenantContext::class)->set($registration->organization);
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin)->withSession(['admin_organization_id' => $registration->organization_id]);

        return $admin;
    }

    public function test_tracking_requires_both_code_and_phone_and_isolates_organizations(): void
    {
        $registration = $this->registration();
        $event = $registration->event;
        $event->update(['whatsapp_group_url' => 'https://chat.whatsapp.com/conviteSeguro']);
        $url = route('events.tracking.lookup', $event->slug);

        $this->get(route('events.tracking', ['slug' => $event->slug, 'code' => $registration->tracking_code]))
            ->assertOk()->assertSee($registration->tracking_code)->assertDontSee('Maria Oliveira');
        $this->post($url, ['code' => $registration->tracking_code, 'phone' => '16900000000'])
            ->assertOk()->assertSee('Código ou telefone não conferem')->assertDontSee('Inscrição de Maria');
        $this->post($url, ['code' => strtolower($registration->tracking_code), 'phone' => '+55 (16) 99745-2876'])
            ->assertOk()->assertSee('Inscrição de Maria')->assertSee('Não pago')->assertSee('Pré-inscrição em espera')
            ->assertSee('vaga ainda não está garantida')->assertSee('fila de espera')->assertDontSee('Vaga garantida!')
            ->assertSee('https://chat.whatsapp.com/conviteSeguro')->assertDontSee('Maria Oliveira');
        $this->get(route('events.registration.confirmation', ['slug' => $event->slug, 'code' => $registration->tracking_code]))
            ->assertOk()->assertSee('Pré-inscrição recebida!')->assertSee('Pré-inscrição em espera');

        $other = Organization::factory()->create();
        app(TenantContext::class)->set($other);
        Event::factory()->published()->create(['slug' => 'retiro']);
        $otherUrl = route('organizations.events.tracking.lookup', ['organizationSlug' => $other->slug, 'slug' => 'retiro']);
        $this->post($otherUrl, ['code' => $registration->tracking_code, 'phone' => '16997452876'])
            ->assertOk()->assertSee('Código ou telefone não conferem')->assertDontSee('Inscrição de Maria');
    }

    public function test_legacy_tracking_code_accepts_confusion_between_letter_o_and_zero(): void
    {
        $registration = $this->registration();
        $registration->update(['tracking_code' => 'ABCD0FGHJKLMNPQR']);
        $url = route('events.tracking.lookup', $registration->event->slug);

        $this->post($url, ['code' => 'ABCDOFGHJKLMNPQR', 'phone' => $registration->phone])
            ->assertOk()->assertSee('Inscrição de Maria')->assertSee('ABCD0FGHJKLMNPQR');
        $this->post($url, ['code' => 'ABCDOFGHJKLMNPQR', 'phone' => '16900000000'])
            ->assertOk()->assertSee('Código ou telefone não conferem')->assertDontSee('Inscrição de Maria');

        $registration->update(['tracking_code' => 'ABCDOFGHJKLMNPQR']);
        $this->post($url, ['code' => 'ABCD0FGHJKLMNPQR', 'phone' => $registration->phone])
            ->assertOk()->assertSee('Inscrição de Maria')->assertSee('ABCDOFGHJKLMNPQR');

        $registration->update(['tracking_code' => 'ABCD00GHJKLMNPQR']);
        Registration::factory()->create([
            'event_id' => $registration->event_id,
            'tracking_code' => 'ABCDO0GHJKLMNPQR',
            'phone' => $registration->phone,
        ]);
        $this->post($url, ['code' => 'ABCD0OGHJKLMNPQR', 'phone' => $registration->phone])
            ->assertOk()->assertSee('Código ou telefone não conferem')->assertDontSee('Inscrição de Maria');
    }

    public function test_admin_records_payment_receipt_audit_and_public_status_updates(): void
    {
        $registration = $this->registration();
        $admin = $this->asAdmin($registration);
        $payment = $registration->payments()->firstOrFail();
        $url = route('admin.registrations.payments.update', ['registration' => $registration->id, 'payment' => $payment->id]);

        $this->post($url, [
            'status' => 'paid', 'amount' => '110.00', 'method' => 'pix', 'paid_at' => today()->format('d/m/Y'),
            'receipt' => UploadedFile::fake()->create('comprovante.pdf', 20, 'application/pdf'),
        ])->assertRedirect(route('admin.registrations.show', $registration));

        $payment->refresh();
        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertSame($admin->id, $payment->recorded_by);
        $this->assertNotNull($payment->receipt_path);
        Storage::disk('local')->assertExists($payment->receipt_path);
        $this->assertSame(RegistrationStatus::Confirmed, $registration->fresh()->status);
        $this->assertDatabaseCount('audit_logs', 1);
        $this->assertSame('payment.updated', AuditLog::query()->firstOrFail()->action);
        $this->get(route('admin.registrations.show', $registration))->assertOk()->assertSee('Histórico de pagamentos');

        $receiptUrl = route('admin.registrations.payments.receipt', ['registration' => $registration->id, 'payment' => $payment->id]);
        $this->get($receiptUrl)->assertOk();
        $this->get($receiptUrl.'?download=1')->assertOk()->assertHeader('Content-Disposition');
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Valor arrecadado')->assertSee('R$ 110,00');
        $this->post(route('events.tracking.lookup', $registration->event->slug), ['code' => $registration->tracking_code, 'phone' => $registration->phone])
            ->assertOk()->assertSee('Pago')->assertSee('via PIX')->assertSee('Vaga garantida!')
            ->assertDontSee('Pré-inscrição em espera');
        $this->get(route('events.registration.confirmation', ['slug' => $registration->event->slug, 'code' => $registration->tracking_code]))
            ->assertOk()->assertSee('Acompanhar minha inscrição')->assertSee('Pago')
            ->assertSee('Inscrição confirmada!')->assertSee('Vaga garantida!');
    }

    public function test_exemption_needs_reason_and_shirt_payment_has_separate_state(): void
    {
        $registration = $this->registration();
        $this->asAdmin($registration);
        $payment = $registration->payments()->firstOrFail();
        $paymentUrl = route('admin.registrations.payments.update', ['registration' => $registration->id, 'payment' => $payment->id]);
        $registration->event->update(['payment_methods' => ['pix', 'cash']]);
        $size = ShirtSize::factory()->create();
        $order = ShirtOrder::factory()->create(['event_id' => $registration->event_id, 'registration_id' => $registration->id, 'shirt_size_id' => $size->id]);
        $shirtPayment = $order->payments()->create(['type' => 'shirt', 'amount' => 45, 'status' => PaymentStatus::Unpaid]);
        $shirtUrl = route('admin.registrations.payments.update', ['registration' => $registration->id, 'payment' => $shirtPayment->id]);

        $this->post($paymentUrl, ['status' => 'exempt', 'amount' => '110.00'])->assertSessionHasErrors('exemption_reason');
        $this->post($paymentUrl, ['status' => 'exempt', 'amount' => '110.00', 'exemption_reason' => 'Autorização pastoral'])->assertRedirect();
        $this->assertSame(PaymentStatus::Exempt, $payment->fresh()->status);
        $this->assertSame(RegistrationStatus::Confirmed, $registration->fresh()->status);
        $this->assertDatabaseHas('exemptions', ['registration_id' => $registration->id, 'reason' => 'Autorização pastoral']);
        $trackingUrl = route('events.tracking.lookup', $registration->event->slug);
        $this->post($trackingUrl, ['code' => $registration->tracking_code, 'phone' => $registration->phone])
            ->assertOk()->assertSee('Vaga garantida!')->assertSee('isenção da inscrição');
        $this->get(route('admin.exemptions.index'))->assertOk()->assertSee('Autorização pastoral');
        $this->post($shirtUrl, ['status' => 'exempt', 'amount' => '45.00', 'exemption_reason' => 'Não permitido'])->assertSessionHasErrors('status');
        $this->post($shirtUrl, ['status' => 'paid', 'amount' => '45.00', 'method' => 'card', 'paid_at' => today()->format('d/m/Y')])->assertSessionHasErrors('method');
        $this->post($shirtUrl, ['status' => 'paid', 'amount' => '45.00', 'method' => 'cash', 'paid_at' => '31/02/2026'])->assertSessionHasErrors('paid_at');
        $this->post($shirtUrl, ['status' => 'paid', 'amount' => '45.00', 'method' => 'cash', 'paid_at' => today()->format('d/m/Y')])->assertRedirect();
        $this->assertSame(PaymentStatus::Paid, $shirtPayment->fresh()->status);
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);

        $this->post($paymentUrl, ['status' => 'unpaid', 'amount' => '110.00'])->assertRedirect();
        $this->assertSame(PaymentStatus::Unpaid, $payment->fresh()->status);
        $this->assertSame(RegistrationStatus::Pending, $registration->fresh()->status);
        $this->assertDatabaseCount('exemptions', 1);
        $this->assertCount(0, $registration->exemptions()->get());
        $this->post($trackingUrl, ['code' => $registration->tracking_code, 'phone' => $registration->phone])
            ->assertOk()->assertSee('Pré-inscrição em espera')->assertDontSee('Vaga garantida!');

        $registration->update(['status' => RegistrationStatus::Canceled]);
        $this->post($trackingUrl, ['code' => $registration->tracking_code, 'phone' => $registration->phone])
            ->assertOk()->assertSee('Inscrição cancelada')->assertDontSee('Vaga garantida!');
    }

    public function test_receipts_and_updates_cannot_cross_registration_or_organization(): void
    {
        $registration = $this->registration();
        $payment = $registration->payments()->firstOrFail();
        $otherRegistration = Registration::factory()->create(['event_id' => $registration->event_id]);
        $owner = $this->asAdmin($registration);
        $wrongUrl = route('admin.registrations.payments.update', ['registration' => $otherRegistration->id, 'payment' => $payment->id]);
        $this->post($wrongUrl, ['status' => 'paid', 'amount' => '110.00', 'method' => 'pix', 'paid_at' => today()->format('d/m/Y')])->assertNotFound();

        $other = Organization::factory()->create();
        app(TenantContext::class)->set($other);
        $otherAdmin = User::factory()->create();
        $this->actingAs($otherAdmin)->withSession(['admin_organization_id' => $other->id]);
        $this->post(route('admin.registrations.payments.update', ['registration' => $registration->id, 'payment' => $payment->id]), ['status' => 'paid', 'amount' => '110.00', 'method' => 'pix', 'paid_at' => today()->format('d/m/Y')])->assertNotFound();
        $this->get(route('admin.registrations.payments.receipt', ['registration' => $registration->id, 'payment' => $payment->id]))->assertNotFound();
    }
}
