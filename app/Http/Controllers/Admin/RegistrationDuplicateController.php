<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RegistrationDuplicateController extends Controller
{
    public function __invoke(Request $request, int $registration): RedirectResponse
    {
        $record = Registration::query()->findOrFail($registration);
        Gate::authorize('update', $record);
        $data = $request->validate([
            'kept_registration_code' => ['required', 'string', 'max:20'],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
            'confirm' => ['accepted'],
        ]);

        DB::transaction(function () use ($request, $record, $data): void {
            $record = Registration::query()->lockForUpdate()->findOrFail($record->id);
            $kept = Registration::query()->where('event_id', $record->event_id)
                ->where('tracking_code', strtoupper(trim($data['kept_registration_code'])))
                ->lockForUpdate()->first();

            if (! $kept || $kept->id === $record->id || $kept->status === RegistrationStatus::Canceled) {
                throw ValidationException::withMessages(['kept_registration_code' => 'Informe o código de outra inscrição ativa do mesmo evento.']);
            }
            if ($record->status === RegistrationStatus::Canceled) {
                throw ValidationException::withMessages(['kept_registration_code' => 'Esta inscrição já foi cancelada.']);
            }
            if ($record->payments()->where('status', PaymentStatus::Paid->value)->exists()
                || $record->shirtOrders()->where(fn ($orders) => $orders->where('payment_status', PaymentStatus::Paid->value)
                    ->orWhereHas('payments', fn ($payments) => $payments->where('status', PaymentStatus::Paid->value)))->exists()) {
                throw ValidationException::withMessages(['kept_registration_code' => 'Esta inscrição tem pagamento recebido. Resolva o pagamento antes de cancelar a duplicata.']);
            }

            $previousStatus = $record->status->value;
            $record->update([
                'status' => RegistrationStatus::Canceled,
                'joined_group' => false,
                'duplicate_of_registration_id' => $kept->id,
            ]);
            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'auditable_type' => Registration::class,
                'auditable_id' => $record->id,
                'action' => 'registration.duplicate_canceled',
                'before_values' => ['status' => $previousStatus],
                'after_values' => [
                    'status' => RegistrationStatus::Canceled->value,
                    'duplicate_of_registration_id' => $kept->id,
                    'reason' => $data['reason'],
                ],
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()->route('admin.registrations.show', $record)->with('success', 'Inscrição duplicada cancelada.');
    }
}
