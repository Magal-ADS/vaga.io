<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\RegistrationPhoto;
use App\Support\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AnonymizeEventRegistrations extends Command
{
    protected $signature = 'registrations:anonymize {event : ID do evento} {--days=365 : Dias após o fim do evento} {--dry-run : Mostrar quantidade sem alterar dados}';

    protected $description = 'Anonimiza inscrições e exclui fotos e comprovantes privados após o prazo de guarda configurado.';

    public function handle(): int
    {
        $days = filter_var($this->option('days'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($days === false) {
            $this->error('O prazo em dias deve ser um inteiro não negativo.');

            return self::FAILURE;
        }

        $event = Event::withoutGlobalScopes()->find($this->argument('event'));
        if (! $event) {
            $this->error('Evento não encontrado.');

            return self::FAILURE;
        }

        $organization = Organization::findOrFail($event->organization_id);
        app(TenantContext::class)->set($organization);
        $event = Event::query()->findOrFail($event->id);

        if ($event->ends_on->addDays($days)->gt(today())) {
            $this->error('O prazo de guarda ainda não terminou.');

            return self::FAILURE;
        }

        $registrations = $event->registrations()->with(['photos', 'payments', 'shirtOrders.payments'])->get();
        $pending = $registrations->filter(fn ($registration) => $registration->full_name !== 'Participante anonimizado');
        $this->info("Inscrições a anonimizar: {$pending->count()}.");

        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        foreach ($pending as $registration) {
            $photos = $registration->photos->pluck('path')->all();
            $payments = $registration->payments->concat($registration->shirtOrders->flatMap->payments);
            $receipts = $payments->pluck('receipt_path')->filter()->unique()->all();
            DB::transaction(function () use ($registration): void {
                foreach ($registration->shirtOrders as $order) {
                    $order->update(['name' => 'Participante anonimizado', 'phone' => '0000000000']);
                    foreach ($order->payments as $payment) {
                        $payment->update(['receipt_path' => null]);
                    }
                }
                foreach ($registration->payments as $payment) {
                    $payment->update(['receipt_path' => null]);
                }
                $registration->photos()->delete();
                $registration->update([
                    'tracking_code' => strtoupper(Str::random(16)),
                    'full_name' => 'Participante anonimizado',
                    'birth_date' => '1900-01-01',
                    'phone' => '0000000000',
                    'address' => 'Anonimizado',
                    'guardian_one_name' => null,
                    'guardian_one_phone' => null,
                    'guardian_two_name' => null,
                    'guardian_two_phone' => null,
                    'allergy' => null,
                    'dietary_restriction' => null,
                    'uses_continuous_medication' => null,
                    'continuous_medication_details' => null,
                    'sport' => null,
                    'instrument' => null,
                    'talent' => null,
                    'previous_retreat_name' => null,
                    'ministry' => null,
                    'privacy_acceptance_ip' => '0.0.0.0',
                    'guardians_acceptance_ip' => null,
                ]);
            });
            foreach ($photos as $path) {
                if (! RegistrationPhoto::withoutGlobalScopes()->where('disk', 'local')->where('path', $path)->exists()) {
                    Storage::disk('local')->delete($path);
                }
            }
            foreach ($receipts as $path) {
                if (! Payment::withoutGlobalScopes()->where('receipt_path', $path)->exists()) {
                    Storage::disk('local')->delete($path);
                }
            }
        }

        $this->info('Anonimização concluída.');

        return self::SUCCESS;
    }
}
