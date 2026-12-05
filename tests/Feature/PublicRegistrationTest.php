<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\ShirtOrder;
use App\Models\ShirtSize;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
    }

    private function event(): Event
    {
        $organization = Organization::factory()->create();
        app(TenantContext::class)->set($organization);

        return Event::factory()->published()->create();
    }

    private function data(array $overrides = []): array
    {
        return array_replace([
            'full_name' => 'Maria de Souza',
            'birth_date' => today()->subYears(21)->format('d/m/Y'),
            'phone' => '(16) 99999-1234',
            'address' => 'Rua das Flores, 123, Centro, Monte Alto, SP, 15910-000',
            'guardian_one_name' => 'Ana de Souza',
            'guardian_one_phone' => '(16) 99999-2345',
            'guardian_two_name' => 'João de Souza',
            'guardian_two_phone' => '(16) 99999-3456',
            'allergy' => 'Alergia a amendoim',
            'dietary_restriction' => 'Sem lactose',
            'uses_continuous_medication' => '0',
            'sport' => 'Vôlei',
            'likes_dancing' => '1',
            'likes_games' => '0',
            'instrument' => 'Violão',
            'sings' => '1',
            'dances' => '0',
            'talent' => 'Desenho',
            'previous_retreat' => '0',
            'ministry' => 'Pastoral jovem',
            'photo_current' => UploadedFile::fake()->image('atual.jpg'),
            'photo_childhood' => UploadedFile::fake()->image('crianca.jpg'),
            'photo_family' => UploadedFile::fake()->image('familia.jpg'),
            'shirt_requested' => '0',
            'authorizes_image' => '0',
            'privacy_accepted' => '1',
        ], $overrides);
    }

    public function test_repeated_registration_is_blocked_but_sibling_and_canceled_record_are_allowed(): void
    {
        $event = $this->event();
        $url = route('events.registration.store', $event->slug);
        $this->post($url, $this->data())->assertRedirect();

        $this->followingRedirects()->post($url, $this->data(['full_name' => '  MARIA   DE SÓUZA  ']))
            ->assertOk()->assertSee('Perdi meu código de acompanhamento');
        $this->assertDatabaseCount('registrations', 1);
        $this->assertDatabaseCount('payments', 1);

        $this->post($url, $this->data(['full_name' => 'Joana de Souza']))->assertRedirect();
        $this->assertDatabaseCount('registrations', 2);

        $canceled = Registration::query()->where('full_name', 'Maria de Souza')->firstOrFail();
        $canceled->update(['status' => RegistrationStatus::Canceled]);
        $this->post(route('events.tracking.lookup', $event->slug), ['code' => $canceled->tracking_code, 'phone' => $canceled->phone])
            ->assertOk()->assertSee('Inscrição cancelada')->assertDontSee('Entrar no grupo do WhatsApp');
        $this->post($url, $this->data())->assertRedirect();
        $this->assertDatabaseCount('registrations', 3);
    }

    public function test_same_person_can_register_for_another_event(): void
    {
        $first = $this->event();
        $second = Event::factory()->published()->create();
        $this->post(route('events.registration.store', $first->slug), $this->data())->assertRedirect();
        $this->post(route('events.registration.store', $second->slug), $this->data())->assertRedirect();
        $this->assertDatabaseCount('registrations', 2);
    }

    public function test_public_registration_persists_private_photos_encrypted_health_and_pending_payment(): void
    {
        $event = $this->event();
        $size = ShirtSize::factory()->create(['label' => 'M']);
        $response = $this->post(route('events.registration.store', $event->slug), $this->data([
            'phone' => '+55 16 99999-1234', 'guardian_two_phone' => '016999993456',
            'shirt_requested' => '1', 'shirt_size_id' => $size->id, 'shirt_model' => 'normal', 'shirt_quantity' => '2',
            'uses_continuous_medication' => '1', 'continuous_medication_details' => 'Medicamento informado ao responsável',
        ]));

        $registration = Registration::query()->firstOrFail();
        $response->assertRedirect(route('events.registration.confirmation', ['slug' => $event->slug, 'code' => $registration->tracking_code]));
        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{8}$/', $registration->tracking_code);
        $this->assertSame(today()->subYears(21)->toDateString(), $registration->birth_date->toDateString());
        $this->assertSame('16999991234', $registration->phone);
        $this->assertSame('16999993456', $registration->guardian_two_phone);
        $this->assertSame('Alergia a amendoim', $registration->allergy);
        $this->assertSame('Sem lactose', $registration->dietary_restriction);
        $this->assertSame('1', $registration->uses_continuous_medication);
        $this->assertSame('Medicamento informado ao responsável', $registration->continuous_medication_details);
        $this->assertNotSame('Alergia a amendoim', DB::table('registrations')->value('allergy'));
        $this->assertNotSame('1', DB::table('registrations')->value('uses_continuous_medication'));
        $this->assertNotSame('Medicamento informado ao responsável', DB::table('registrations')->value('continuous_medication_details'));
        $this->assertNotNull($registration->privacy_accepted_at);
        $this->assertNotNull($registration->privacy_acceptance_ip);
        $this->assertFalse($registration->authorizes_image);
        $this->assertCount(3, $registration->photos);
        foreach ($registration->photos as $photo) {
            $this->assertSame('local', $photo->disk);
            Storage::disk('local')->assertExists($photo->path);
            Storage::disk('public')->assertMissing($photo->path);
        }
        $this->assertSame(PaymentStatus::Unpaid, $registration->payments->first()->status);
        $order = $registration->shirtOrders->firstOrFail();
        $this->assertSame('90.00', $order->total_amount);
        $this->assertSame(PaymentStatus::Unpaid, $order->payments->first()->status);
        $this->get($response->headers->get('Location'))->assertOk()->assertSee($registration->tracking_code)->assertSee('Copiar código')->assertSee('Como acompanhar agora?')->assertDontSee('Maria de Souza');
        $this->post(route('events.tracking.lookup', $event->slug), ['code' => $registration->tracking_code, 'phone' => $registration->phone])->assertOk()->assertSee('Inscrição de Maria');
        $owner = User::factory()->create();
        $this->actingAs($owner)->withSession(['admin_organization_id' => $event->organization_id]);
        $this->get(route('admin.registrations.show', $registration))->assertOk()->assertSee('Remédio de uso contínuo:')->assertSee('Medicamento informado ao responsável');
    }

    public function test_event_controls_each_required_photo_and_can_request_none(): void
    {
        $event = $this->event();
        $event->update([
            'requires_photo_current' => false,
            'requires_photo_childhood' => true,
            'requires_photo_family' => false,
        ]);
        $url = route('events.registration.store', $event->slug);

        $this->get(route('events.registration', $event->slug))
            ->assertOk()->assertSee('Foto de quando era criança')->assertDontSee('Foto atual *')->assertDontSee('Foto com a família *');
        $this->post($url, $this->data(['photo_childhood' => null]))->assertSessionHasErrors('photo_childhood');
        $this->post($url, $this->data())->assertRedirect();
        $this->assertSame(['childhood'], Registration::query()->firstOrFail()->photos->pluck('type')->map->value->all());

        $event->update(['requires_photo_childhood' => false]);
        $this->get(route('events.registration', $event->slug))->assertOk()->assertSee('de <span x-text="totalSteps">5</span>', false)->assertDontSee('Envie as fotos solicitadas');
        $withoutPhotos = array_diff_key($this->data(['full_name' => 'Joana de Souza']), array_flip(['photo_current', 'photo_childhood', 'photo_family']));
        $this->post($url, $withoutPhotos)->assertRedirect();
        $this->assertSame(0, Registration::query()->latest('id')->firstOrFail()->photos()->count());
    }

    public function test_participant_without_phone_can_register_and_use_guardian_contact(): void
    {
        $event = $this->event();
        $size = ShirtSize::factory()->create(['label' => 'P']);
        $data = $this->data([
            'has_phone' => '0',
            'phone' => null,
            'shirt_requested' => '1',
            'shirt_size_id' => $size->id,
            'shirt_model' => 'normal',
            'shirt_quantity' => '1',
        ]);

        $this->post(route('events.registration.store', $event->slug), $data)->assertRedirect();
        $registration = Registration::query()->firstOrFail();
        $this->assertNull($registration->phone);
        $this->assertSame($registration->guardian_one_phone, $registration->shirtOrders()->firstOrFail()->phone);
        $this->post(route('events.tracking.lookup', $event->slug), [
            'code' => $registration->tracking_code,
            'phone' => $registration->guardian_two_phone,
        ])->assertOk()->assertSee('Inscrição de Maria');

        $this->post(route('events.registration.store', $event->slug), $this->data(['has_phone' => '1', 'phone' => null]))
            ->assertSessionHasErrors('phone');
    }

    public function test_registration_requires_matching_shirt_model_and_size_category(): void
    {
        $event = $this->event();
        $child = ShirtSize::factory()->create(['label' => '12', 'category' => 'infantil']);
        $adult = ShirtSize::factory()->create(['label' => 'M', 'category' => 'adulto']);

        $data = [
            'shirt_requested' => '1',
            'shirt_size_id' => $child->id,
            'shirt_model' => 'baby_look',
            'shirt_quantity' => '1',
        ];
        $url = route('events.registration.store', $event->slug);
        $this->post($url, $this->data($data))->assertSessionHasErrors('shirt_size_id');
        $this->post($url, $this->data([...$data, 'shirt_model' => 'normal']))->assertSessionHasErrors('shirt_size_id');
        $this->post($url, $this->data([...$data, 'shirt_model' => 'infantil', 'shirt_size_id' => $adult->id]))->assertSessionHasErrors('shirt_size_id');
        $this->assertDatabaseCount('registrations', 0);
        $this->post($url, $this->data([...$data, 'shirt_model' => 'infantil']))->assertRedirect();
        $this->assertDatabaseHas('shirt_orders', ['shirt_size_id' => $child->id, 'model' => 'infantil']);
    }

    public function test_continuous_medication_answer_is_required_and_details_only_saved_for_yes(): void
    {
        $event = $this->event();
        $url = route('events.registration.store', $event->slug);

        $this->post($url, $this->data(['uses_continuous_medication' => null]))
            ->assertSessionHasErrors('uses_continuous_medication');
        $this->post($url, $this->data(['uses_continuous_medication' => '1', 'continuous_medication_details' => null]))
            ->assertSessionHasErrors('continuous_medication_details');
        $this->assertDatabaseCount('registrations', 0);

        $this->post($url, $this->data(['uses_continuous_medication' => '0', 'continuous_medication_details' => 'Não deve ser salvo']))
            ->assertRedirect();
        $registration = Registration::query()->firstOrFail();
        $this->assertSame('0', $registration->uses_continuous_medication);
        $this->assertNull($registration->continuous_medication_details);
    }

    public function test_minor_needs_guardian_consent_and_minimum_age_is_checked_on_event_start(): void
    {
        $event = $this->event();
        $url = route('events.registration.store', $event->slug);

        $this->post($url, $this->data(['birth_date' => $event->starts_on->copy()->subYears(11)->format('d/m/Y'), 'guardians_consent' => '1']))
            ->assertSessionHasErrors('birth_date');
        $this->post($url, $this->data(['birth_date' => $event->starts_on->copy()->subYears(15)->format('d/m/Y')]))
            ->assertSessionHasErrors('guardians_consent');
        $this->assertDatabaseCount('registrations', 0);

        $this->post($url, $this->data(['birth_date' => $event->starts_on->copy()->subYears(15)->format('d/m/Y'), 'guardians_consent' => '1']))
            ->assertRedirect();
        $registration = Registration::query()->firstOrFail();
        $this->assertTrue($registration->guardians_consent);
        $this->assertNotNull($registration->guardians_accepted_at);
        $this->assertNotNull($registration->guardians_acceptance_ip);
    }

    public function test_closed_event_invalid_upload_privacy_and_honeypot_do_not_create_records(): void
    {
        $event = $this->event();
        $url = route('events.registration.store', $event->slug);

        $this->post($url, $this->data(['privacy_accepted' => '0']))->assertSessionHasErrors('privacy_accepted');
        $this->post($url, $this->data(['website' => 'spam']))->assertSessionHasErrors('website');
        $this->post($url, $this->data(['photo_current' => UploadedFile::fake()->create('script.svg', 1, 'image/svg+xml')]))->assertSessionHasErrors('photo_current');
        $this->post($url, $this->data(['phone' => '123']))->assertSessionHasErrors('phone');
        $event->update(['registrations_open' => false]);
        $this->post($url, $this->data())->assertSessionHasErrors('event');
        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_brazilian_birth_date_rejects_impossible_and_future_dates(): void
    {
        $event = $this->event();
        $url = route('events.registration.store', $event->slug);

        $this->post($url, $this->data(['birth_date' => '31/02/2000']))->assertSessionHasErrors('birth_date');
        $this->post($url, $this->data(['birth_date' => today()->addDay()->format('d/m/Y')]))->assertSessionHasErrors('birth_date');
        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_organization_route_keeps_registration_and_confirmation_isolated(): void
    {
        $first = $this->event();
        $second = $this->event();
        $second->update(['slug' => $first->slug]);

        $url = route('organizations.events.registration.store', ['organizationSlug' => $second->organization->slug, 'slug' => $second->slug]);
        $response = $this->post($url, $this->data());
        $registration = Registration::query()->firstOrFail();
        $this->assertSame($second->id, $registration->event_id);
        $response->assertRedirect();
        $this->get(route('events.registration.confirmation', ['slug' => $first->slug, 'code' => $registration->tracking_code]))->assertNotFound();
        $this->get($response->headers->get('Location'))->assertOk();
    }

    public function test_private_photos_and_emergency_contacts_require_the_right_administrator(): void
    {
        $event = $this->event();
        $organization = $event->organization;
        $owner = User::factory()->create();
        $this->post(route('events.registration.store', $event->slug), $this->data())->assertRedirect();
        $registration = Registration::query()->firstOrFail();
        $photo = $registration->photos()->firstOrFail();
        $photoUrl = route('admin.registrations.photos.show', ['registration' => $registration->id, 'photo' => $photo->id]);

        $this->get($photoUrl)->assertRedirect(route('login'));
        $this->actingAs($owner)->withSession(['admin_organization_id' => $organization->id]);
        $this->get($photoUrl)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->get(route('admin.emergency-contacts'))->assertOk()->assertSee('Ana de Souza');

        $other = Organization::factory()->create();
        app(TenantContext::class)->set($other);
        $otherOwner = User::factory()->create();
        $this->actingAs($otherOwner)->withSession(['admin_organization_id' => $other->id]);
        $this->get($photoUrl)->assertNotFound();
        $this->get(route('admin.emergency-contacts'))->assertOk()->assertDontSee('Ana de Souza');
    }

    public function test_anonymization_command_respects_retention_period_and_deletes_private_files(): void
    {
        $event = $this->event();
        $registration = Registration::factory()->create(['event_id' => $event->id, 'full_name' => 'Dados a excluir', 'allergy' => 'Poeira', 'uses_continuous_medication' => '1', 'continuous_medication_details' => 'Medicamento privado']);
        Storage::disk('local')->put('registrations/old/photo.jpg', 'foto');
        Storage::disk('local')->put('receipts/old/registration.pdf', 'recibo');
        Storage::disk('local')->put('receipts/old/shirt.pdf', 'recibo');
        $registration->photos()->create(['type' => 'current', 'disk' => 'local', 'path' => 'registrations/old/photo.jpg']);
        $payment = $registration->payments()->create(['type' => 'registration', 'amount' => 110, 'status' => PaymentStatus::Paid, 'receipt_path' => 'receipts/old/registration.pdf']);
        $size = ShirtSize::factory()->create();
        $order = ShirtOrder::factory()->create(['event_id' => $event->id, 'registration_id' => $registration->id, 'shirt_size_id' => $size->id]);
        $shirtPayment = $order->payments()->create(['type' => 'shirt', 'amount' => 45, 'status' => PaymentStatus::Paid, 'receipt_path' => 'receipts/old/shirt.pdf']);

        $this->artisan('registrations:anonymize', ['event' => $event->id])->assertFailed();
        $event->update(['starts_on' => today()->subDays(500), 'ends_on' => today()->subDays(490)]);
        $this->artisan('registrations:anonymize', ['event' => $event->id, '--dry-run' => true])->assertSuccessful();
        $this->assertSame('Dados a excluir', $registration->fresh()->full_name);
        $this->artisan('registrations:anonymize', ['event' => $event->id])->assertSuccessful();
        $this->assertSame('Participante anonimizado', $registration->fresh()->full_name);
        $this->assertNull($registration->fresh()->allergy);
        $this->assertNull($registration->fresh()->uses_continuous_medication);
        $this->assertNull($registration->fresh()->continuous_medication_details);
        $this->assertCount(0, $registration->photos()->get());
        $this->assertNull($payment->fresh()->receipt_path);
        $this->assertNull($shirtPayment->fresh()->receipt_path);
        Storage::disk('local')->assertMissing('registrations/old/photo.jpg');
        Storage::disk('local')->assertMissing('receipts/old/registration.pdf');
        Storage::disk('local')->assertMissing('receipts/old/shirt.pdf');
    }
}
