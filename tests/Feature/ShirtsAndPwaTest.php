<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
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
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ShirtsAndPwaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
    }

    private function signIn(Organization $organization): User
    {
        app(TenantContext::class)->set($organization);
        $user = User::factory()->create(['role' => UserRole::Admin]);
        app(TenantContext::class)->clear();
        $this->actingAs($user)->withSession(['admin_organization_id' => $organization->id]);

        return $user;
    }

    public function test_public_can_order_only_a_shirt_with_size_chart_and_private_payment(): void
    {
        $organization = Organization::factory()->create();
        app(TenantContext::class)->set($organization);
        $event = Event::factory()->published()->create(['shirt_price' => 45]);
        $size = ShirtSize::factory()->create(['label' => 'M']);
        app(TenantContext::class)->clear();

        $this->get(route('organizations.events.shirts.create', [$organization->slug, $event->slug]))
            ->assertOk()->assertSee('Pedido de camiseta')->assertSee('Este pedido não reserva vaga');
        $response = $this->post(route('organizations.events.shirts.store', [$organization->slug, $event->slug]), [
            'name' => 'Maria da Silva',
            'phone' => '(16) 99999-1234',
            'shirt_size_id' => $size->id,
            'model' => 'baby_look',
            'quantity' => 2,
            'privacy_accepted' => '1',
            'website' => '',
        ]);
        $response->assertRedirect();

        app(TenantContext::class)->set($organization);
        $order = ShirtOrder::query()->firstOrFail();
        $this->assertNull($order->registration_id);
        $this->assertSame('16999991234', $order->phone);
        $this->assertSame('90.00', $order->total_amount);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertNotNull($order->privacy_accepted_at);
        $this->assertSame(8, strlen($order->tracking_code));
        $this->assertSame('90.00', $order->payments()->firstOrFail()->amount);
        $this->assertDatabaseCount('registrations', 0);
        $this->get(route('organizations.events.shirts.confirmation', [$organization->slug, $event->slug, $order->tracking_code]))
            ->assertOk()->assertSee($order->tracking_code)->assertSee('R$ 90,00');
    }

    public function test_shirt_order_rejects_size_from_another_organization(): void
    {
        $first = Organization::factory()->create();
        $second = Organization::factory()->create();
        app(TenantContext::class)->set($first);
        $event = Event::factory()->published()->create();
        app(TenantContext::class)->set($second);
        $otherSize = ShirtSize::factory()->create();
        app(TenantContext::class)->clear();

        $this->post(route('organizations.events.shirts.store', [$first->slug, $event->slug]), [
            'name' => 'Maria da Silva',
            'phone' => '16999991234',
            'shirt_size_id' => $otherSize->id,
            'model' => 'normal',
            'quantity' => 1,
            'privacy_accepted' => '1',
        ])->assertSessionHasErrors('shirt_size_id');
        $this->assertDatabaseCount('shirt_orders', 0);
    }

    public function test_each_shirt_model_accepts_only_its_size_category(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $organization = Organization::factory()->create();
        app(TenantContext::class)->set($organization);
        $event = Event::factory()->published()->create(['shirt_price' => 45]);
        $child = ShirtSize::factory()->create(['label' => '12', 'category' => 'infantil']);
        $adult = ShirtSize::factory()->create(['label' => 'M', 'category' => 'adulto']);
        app(TenantContext::class)->clear();

        $url = route('organizations.events.shirts.store', [$organization->slug, $event->slug]);
        $this->get(route('organizations.events.shirts.create', [$organization->slug, $event->slug]))
            ->assertOk()->assertSee('value="infantil"', false);
        $data = [
            'name' => 'Maria da Silva',
            'phone' => '16999991234',
            'shirt_size_id' => $child->id,
            'model' => 'baby_look',
            'quantity' => 1,
            'privacy_accepted' => '1',
        ];

        $this->post($url, $data)->assertSessionHasErrors('shirt_size_id');
        $this->post($url, [...$data, 'model' => 'normal'])->assertSessionHasErrors('shirt_size_id');
        $this->post($url, [...$data, 'model' => 'infantil', 'shirt_size_id' => $adult->id])->assertSessionHasErrors('shirt_size_id');
        $this->assertDatabaseCount('shirt_orders', 0);
        $infantOrder = $this->post($url, [...$data, 'model' => 'infantil']);
        $infantOrder->assertRedirect();
        $this->get($infantOrder->headers->get('Location'))->assertOk()->assertSee('Infantil');
        $this->post($url, [...$data, 'shirt_size_id' => $adult->id])->assertRedirect();
        $this->post($url, [...$data, 'model' => 'normal', 'shirt_size_id' => $adult->id])->assertRedirect();
        $this->assertDatabaseHas('shirt_orders', ['shirt_size_id' => $child->id, 'model' => 'infantil']);
    }

    public function test_admin_can_manage_sizes_and_preserve_archived_size_on_existing_order(): void
    {
        $organization = Organization::factory()->create();
        $this->signIn($organization);
        $this->post(route('admin.shirt-sizes.store'), ['label' => ' gg ', 'sort_order' => 5])->assertRedirect();
        app(TenantContext::class)->set($organization);
        $size = ShirtSize::query()->firstOrFail();
        $event = Event::factory()->create();
        ShirtOrder::factory()->create(['event_id' => $event->id, 'shirt_size_id' => $size->id]);
        app(TenantContext::class)->clear();
        $this->assertSame('GG', $size->label);
        $this->assertSame('adulto', $size->category);

        $this->put(route('admin.shirt-sizes.update', $size), ['label' => 'XG', 'category' => 'infantil', 'sort_order' => 6])->assertRedirect();
        $this->assertSame('infantil', $size->fresh()->category);
        $this->delete(route('admin.shirt-sizes.destroy', $size))->assertRedirect();
        app(TenantContext::class)->set($organization);
        $this->assertSoftDeleted($size);
        $this->assertSame('XG', ShirtOrder::query()->firstOrFail()->size->label);
        app(TenantContext::class)->clear();
        $this->get(route('admin.shirts.index'))->assertOk()->assertSee('XG')->assertSee('1 un.');
        $this->post(route('admin.shirt-sizes.restore', $size))->assertRedirect();
        $this->assertDatabaseHas('shirt_sizes', ['id' => $size->id, 'deleted_at' => null]);
        $this->assertGreaterThanOrEqual(3, AuditLog::query()->count());
    }

    public function test_admin_can_confirm_standalone_shirt_payment_and_download_private_receipt(): void
    {
        $organization = Organization::factory()->create();
        $this->signIn($organization);
        app(TenantContext::class)->set($organization);
        $event = Event::factory()->published()->create();
        $size = ShirtSize::factory()->create();
        $order = ShirtOrder::factory()->create(['event_id' => $event->id, 'shirt_size_id' => $size->id, 'registration_id' => null]);
        $payment = $order->payments()->create(['type' => 'shirt', 'amount' => '45.00', 'status' => PaymentStatus::Unpaid]);
        app(TenantContext::class)->clear();

        $this->post(route('admin.shirts.payments.update', [$order, $payment]), [
            'status' => 'paid',
            'amount' => '45.00',
            'method' => 'pix',
            'paid_at' => today()->format('d/m/Y'),
            'receipt' => UploadedFile::fake()->create('comprovante.pdf', 10, 'application/pdf'),
        ])->assertRedirect()->assertSessionHasNoErrors();

        app(TenantContext::class)->set($organization);
        $payment->refresh();
        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertSame(PaymentStatus::Paid, $order->refresh()->payment_status);
        Storage::disk('local')->assertExists($payment->receipt_path);
        $this->assertSame('payment.updated', AuditLog::query()->firstOrFail()->action);
        app(TenantContext::class)->clear();
        $response = $this->get(route('admin.shirts.payments.receipt', [$order, $payment]))->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_admin_can_mark_group_entry_and_filter_people_still_outside(): void
    {
        $organization = Organization::factory()->create();
        $this->signIn($organization);
        app(TenantContext::class)->set($organization);
        $event = Event::factory()->create();
        $registration = Registration::factory()->create(['event_id' => $event->id, 'full_name' => 'Participante do Grupo', 'joined_group' => false]);
        app(TenantContext::class)->clear();

        $this->get(route('admin.registrations.index', ['group_status' => 'missing']))->assertOk()->assertSee('Participante do Grupo');
        $this->patch(route('admin.registrations.group.update', $registration), ['joined_group' => '1'])->assertRedirect();
        $this->get(route('admin.registrations.index', ['group_status' => 'missing']))->assertOk()->assertDontSee('Participante do Grupo');
        $this->get(route('admin.registrations.index', ['group_status' => 'joined']))->assertOk()->assertSee('Participante do Grupo');
        $this->assertDatabaseHas('registrations', ['id' => $registration->id, 'joined_group' => true]);
        app(TenantContext::class)->set($organization);
        $this->assertSame('registration.group_updated', AuditLog::query()->firstOrFail()->action);
    }
}
