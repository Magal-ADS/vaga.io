<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationPhotoType;
use App\Enums\RegistrationStatus;
use App\Enums\ShirtModel;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Exemption;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\RegistrationPhoto;
use App\Models\ShirtOrder;
use App\Models\ShirtSize;
use App\Models\Sponsor;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $organization = Organization::firstOrCreate(
            ['slug' => 'grupo-de-oracao-bom-pastor-rcc'],
            ['name' => 'Grupo de Oração Bom Pastor – RCC', 'plan' => 'basic', 'active' => true],
        );
        app(TenantContext::class)->set($organization);

        $password = config('seeding.admin_password');
        $ownerEmail = strtolower(trim((string) (config('seeding.owner_email') ?: 'owner@bompastor.test')));
        $ownerPasswordHash = config('seeding.owner_password_hash');

        if (app()->environment('production') && (! $password || ! $ownerPasswordHash)) {
            throw new RuntimeException('Defina SEED_ADMIN_PASSWORD e SEED_OWNER_PASSWORD_HASH antes de executar os seeders em produção.');
        }

        $password ??= 'desenvolvimento123';

        $owner = User::firstOrNew(['role' => UserRole::Owner->value]);
        $owner->fill([
            'name' => 'Administrador principal',
            'email' => $ownerEmail,
            'password' => $ownerPasswordHash ?: $password,
            'role' => UserRole::Owner,
        ]);
        $owner->save();

        foreach ([
            ['João Oliveira', 'admin1@bompastor.test', UserRole::Admin],
            ['Teresa Santos', 'admin2@bompastor.test', UserRole::Admin],
        ] as [$name, $email, $role]) {
            User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => $password,
                'role' => $role,
            ]);
        }

        $event = Event::updateOrCreate(['slug' => 'retiro-de-carnaval-2027'], [
            'title' => 'Retiro de Carnaval 2027',
            'category' => 'Retiro',
            'is_demo' => true,
            'description' => 'Dias de oração, convivência, música e partilha para jovens e famílias da comunidade. A inscrição inclui o kit de participação.',
            'starts_on' => '2027-02-05',
            'ends_on' => '2027-02-09',
            'location' => 'Escola Norival Mendes, Monte Alto – SP',
            'minimum_age' => 12,
            'registration_price' => 110,
            'shirt_price' => 45,
            'shirt_enabled' => true,
            'schedule' => [
                ['day' => '2027-02-05', 'time' => '18:00', 'activity' => 'Acolhida e abertura'],
                ['day' => '2027-02-06', 'time' => '09:00', 'activity' => 'Oração e atividades em grupo'],
                ['day' => '2027-02-08', 'time' => '19:00', 'activity' => 'Celebração comunitária'],
                ['day' => '2027-02-09', 'time' => '10:00', 'activity' => 'Encerramento'],
            ],
            'payment_methods' => array_map(fn (PaymentMethod $method) => $method->value, PaymentMethod::cases()),
            'status' => EventStatus::Published,
            'registrations_open' => true,
        ]);

        foreach ([
            ['2026-12-10', '2027-01-10', 'Primeira janela de pagamento', true],
            ['2027-01-20', '2027-01-20', 'Data a confirmar', false],
        ] as [$start, $end, $label, $confirmed]) {
            $event->paymentWindows()->firstOrCreate(['label' => $label], [
                'starts_on' => $start,
                'ends_on' => $end,
                'confirmed' => $confirmed,
            ]);
        }

        $sizes = collect(['PP', 'P', 'M', 'G', 'GG', 'XG'])->mapWithKeys(
            fn (string $label, int $index) => [$label => ShirtSize::firstOrCreate(
                ['label' => $label],
                ['sort_order' => $index + 1],
            )],
        );

        foreach (['Apoio Comunitário Monte Alto', 'Amigos do Retiro'] as $name) {
            Sponsor::firstOrCreate(['event_id' => $event->id, 'name' => $name], [
                'phone' => '16999990000',
                'amount' => 250,
                'payment_method' => PaymentMethod::Pix,
                'paid_at' => now(),
                'authorizes_publicity' => true,
            ]);
        }

        if ($event->registrations()->exists()) {
            return;
        }

        $placeholderPath = 'seed/placeholder-avatar.svg';
        Storage::disk('local')->put($placeholderPath, '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128"><rect width="128" height="128" rx="18" fill="#e6eef0"/><circle cx="64" cy="45" r="22" fill="#8eaeb1"/><path d="M21 111c5-25 21-38 43-38s38 13 43 38" fill="#8eaeb1"/></svg>');

        for ($index = 0; $index < 25; $index++) {
            $minor = $index % 4 === 0;
            $paymentStatus = $index % 5 === 0 ? PaymentStatus::Exempt : ($index % 2 === 0 ? PaymentStatus::Paid : PaymentStatus::Unpaid);
            $factory = $minor ? Registration::factory()->minor() : Registration::factory();
            $registration = $factory->create([
                'event_id' => $event->id,
                'is_demo' => true,
                'allergy' => $index % 6 === 0 ? 'Poeira' : null,
                'dietary_restriction' => $index % 7 === 0 ? 'Sem lactose' : null,
                'joined_group' => $index % 3 === 0,
                'status' => $paymentStatus === PaymentStatus::Unpaid ? RegistrationStatus::Pending : RegistrationStatus::Confirmed,
            ]);

            $registration->payments()->create([
                'type' => 'registration',
                'amount' => 110,
                'method' => $paymentStatus === PaymentStatus::Paid ? PaymentMethod::Pix : null,
                'paid_at' => $paymentStatus === PaymentStatus::Paid ? now() : null,
                'status' => $paymentStatus,
                'recorded_by' => $paymentStatus === PaymentStatus::Paid ? $owner->id : null,
            ]);

            if ($paymentStatus === PaymentStatus::Exempt) {
                Exemption::create([
                    'registration_id' => $registration->id,
                    'reason' => 'Isenção fictícia para demonstração',
                    'authorized_by' => $owner->id,
                    'authorized_at' => now(),
                ]);
            }

            if ($index % 3 === 0) {
                $shirtStatus = $index % 2 === 0 ? PaymentStatus::Paid : PaymentStatus::Unpaid;
                $order = ShirtOrder::factory()->create([
                    'event_id' => $event->id,
                    'registration_id' => $registration->id,
                    'shirt_size_id' => $sizes->values()->get($index % $sizes->count())->id,
                    'name' => $registration->full_name,
                    'phone' => $registration->phone,
                    'model' => $index % 2 === 0 ? ShirtModel::Normal : ShirtModel::BabyLook,
                    'payment_status' => $shirtStatus,
                ]);
                $order->payments()->create([
                    'type' => 'shirt',
                    'amount' => 45,
                    'method' => $shirtStatus === PaymentStatus::Paid ? PaymentMethod::Cash : null,
                    'paid_at' => $shirtStatus === PaymentStatus::Paid ? now() : null,
                    'status' => $shirtStatus,
                ]);
            }

            if ($index < 3) {
                RegistrationPhoto::create([
                    'registration_id' => $registration->id,
                    'type' => RegistrationPhotoType::Current,
                    'path' => $placeholderPath,
                    'disk' => 'local',
                ]);
            }
        }
    }
}
