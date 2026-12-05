<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\UserRole;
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

class AdminReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_reports_require_admin_and_reject_invalid_options_or_foreign_events(): void
    {
        $first = Organization::factory()->create();
        $second = Organization::factory()->create();
        app(TenantContext::class)->set($first);
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $event = Event::factory()->create();
        app(TenantContext::class)->set($second);
        $foreignEvent = Event::factory()->create();
        app(TenantContext::class)->clear();

        $this->get(route('admin.reports.index'))->assertRedirect(route('login'));
        $this->get(route('admin.reports.tutorial'))->assertRedirect(route('login'));
        $this->get(route('admin.reports.download', $this->reportOptions('registrations_all')))->assertRedirect(route('login'));

        $this->actingAs($admin)->withSession(['admin_organization_id' => $first->id]);
        $this->get(route('admin.reports.index'))->assertOk()
            ->assertSee('Inscrições não pagas')->assertSee('Camisetas pagas')
            ->assertSee('Inscritos que usam medicamento')->assertSee('Ordem alfabética')
            ->assertSee(route('admin.reports.tutorial'));
        $this->get(route('admin.reports.tutorial'))->assertOk()->assertHeader('content-type', 'video/mp4');
        $this->get(route('admin.reports.tutorial'), ['Range' => 'bytes=0-99'])
            ->assertStatus(206)->assertHeader('content-range', 'bytes 0-99/'.filesize(base_path('tutoriais/relatorios/menu-relatorios.mp4')));
        $this->get(route('admin.reports.download', $this->reportOptions('registrations_all', ['event' => $foreignEvent->id])))->assertNotFound();
        $this->get(route('admin.reports.download', $this->reportOptions('registrations_all', ['event' => $event->id, 'format' => 'csv'])))->assertSessionHasErrors('format');
        $this->get(route('admin.reports.download', $this->reportOptions('registrations_all', ['order' => 'invalid'])))->assertSessionHasErrors('order');
    }

    public function test_registration_and_medication_spreadsheets_have_correct_filters_order_and_tenant_data(): void
    {
        $first = Organization::factory()->create();
        $second = Organization::factory()->create();
        app(TenantContext::class)->set($first);
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $event = Event::factory()->create(['title' => 'Retiro local']);
        $paid = Registration::factory()->create(['event_id' => $event->id, 'full_name' => 'Zélia', 'uses_continuous_medication' => '1', 'continuous_medication_details' => '=SOMA(1;1)']);
        $paid->payments()->create(['type' => 'registration', 'amount' => 110, 'status' => PaymentStatus::Paid]);
        $unpaid = Registration::factory()->create(['event_id' => $event->id, 'full_name' => 'Ana', 'uses_continuous_medication' => '0']);
        $unpaid->payments()->create(['type' => 'registration', 'amount' => 110, 'status' => PaymentStatus::Unpaid]);
        $exempt = Registration::factory()->create(['event_id' => $event->id, 'full_name' => 'Maria']);
        $exempt->payments()->create(['type' => 'registration', 'amount' => 110, 'status' => PaymentStatus::Exempt]);

        app(TenantContext::class)->set($second);
        $foreignEvent = Event::factory()->create(['title' => 'Outro evento']);
        Registration::factory()->create(['event_id' => $foreignEvent->id, 'full_name' => 'Participante estrangeiro', 'uses_continuous_medication' => '1', 'continuous_medication_details' => 'Segredo']);
        app(TenantContext::class)->clear();

        $this->actingAs($admin)->withSession(['admin_organization_id' => $first->id]);
        $all = $this->spreadsheet($this->reportOptions('registrations_all'));
        $this->assertSame(['Ana', 'Maria', 'Zélia'], array_column(array_slice($all, 1), 1));
        $this->assertSame(['Não pago', 'Isento', 'Pago'], array_column(array_slice($all, 1), 5));
        $this->assertSame(['Zélia', 'Ana', 'Maria'], array_column(array_slice($this->spreadsheet($this->reportOptions('registrations_all', ['order' => 'registration'])), 1), 1));
        $this->assertSame(['Zélia'], array_column(array_slice($this->spreadsheet($this->reportOptions('registrations_paid')), 1), 1));
        $this->assertSame(['Ana'], array_column(array_slice($this->spreadsheet($this->reportOptions('registrations_unpaid')), 1), 1));
        $medications = $this->spreadsheet($this->reportOptions('medications'));
        $this->assertSame(['Zélia'], array_column(array_slice($medications, 1), 1));
        $this->assertSame('=SOMA(1;1)', $medications[1][3]);
        $response = $this->get(route('admin.reports.download', $this->reportOptions('medications')));
        $cell = IOFactory::load($response->baseResponse->getFile()->getPathname())->getActiveSheet()->getCell('D2');
        $this->assertSame('s', $cell->getDataType());
    }

    public function test_shirt_spreadsheets_include_sizes_and_paid_unpaid_orders_and_pdf_downloads(): void
    {
        $organization = Organization::factory()->create();
        app(TenantContext::class)->set($organization);
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $event = Event::factory()->create(['title' => 'Retiro']);
        $size = ShirtSize::factory()->create(['label' => 'GG']);
        $registration = Registration::factory()->create(['event_id' => $event->id]);
        ShirtOrder::factory()->create(['event_id' => $event->id, 'registration_id' => $registration->id, 'shirt_size_id' => $size->id, 'name' => 'Zélia', 'quantity' => 2, 'payment_status' => PaymentStatus::Paid]);
        ShirtOrder::factory()->create(['event_id' => $event->id, 'shirt_size_id' => $size->id, 'name' => 'Ana', 'payment_status' => PaymentStatus::Unpaid]);
        app(TenantContext::class)->clear();

        $this->actingAs($admin)->withSession(['admin_organization_id' => $organization->id]);
        $all = $this->spreadsheet($this->reportOptions('shirts_all', ['event' => $event->id]));
        $this->assertSame(['Ana', 'Zélia'], array_column(array_slice($all, 1), 1));
        $this->assertSame('GG', $all[2][5]);
        $this->assertSame('2', $all[2][6]);
        $this->assertSame(['Zélia'], array_column(array_slice($this->spreadsheet($this->reportOptions('shirts_paid')), 1), 1));
        $this->assertSame(['Ana'], array_column(array_slice($this->spreadsheet($this->reportOptions('shirts_unpaid')), 1), 1));

        $response = $this->get(route('admin.reports.download', $this->reportOptions('shirts_all', ['format' => 'pdf'])));
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    private function reportOptions(string $type, array $overrides = []): array
    {
        return array_replace(['type' => $type, 'order' => 'alphabetical', 'format' => 'xlsx'], $overrides);
    }

    private function spreadsheet(array $options): array
    {
        $response = $this->get(route('admin.reports.download', $options));
        $response->assertOk();
        $sheet = IOFactory::load($response->baseResponse->getFile()->getPathname())->getActiveSheet();

        return $sheet->toArray();
    }
}
