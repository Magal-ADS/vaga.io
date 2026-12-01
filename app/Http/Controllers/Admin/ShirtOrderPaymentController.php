<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePaymentRequest;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\ShirtOrder;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ShirtOrderPaymentController extends Controller
{
    public function update(UpdatePaymentRequest $request, int $order, int $payment): RedirectResponse
    {
        $record = ShirtOrder::query()->whereNull('registration_id')->with('event')->findOrFail($order);
        Gate::authorize('update', $record);
        $entry = $record->payments()->findOrFail($payment);
        $data = $request->validated();

        if ($data['status'] === PaymentStatus::Exempt->value) {
            throw ValidationException::withMessages(['status' => 'A isenção não está disponível para camisetas.']);
        }
        if ($data['status'] === PaymentStatus::Paid->value && ! in_array($data['method'], $record->event->payment_methods ?? [], true)) {
            throw ValidationException::withMessages(['method' => 'Esta forma de pagamento não está habilitada para o evento.']);
        }

        $previousReceipt = $entry->receipt_path;
        $newReceipt = null;
        if ($request->hasFile('receipt')) {
            $newReceipt = $request->file('receipt')->store('receipts/'.$record->organization_id.'/'.$entry->id.'/'.Str::uuid(), 'local');
            if ($newReceipt === false) {
                throw ValidationException::withMessages(['receipt' => 'Não foi possível salvar o comprovante. Tente novamente.']);
            }
        }

        try {
            DB::transaction(function () use ($request, $record, $entry, $data, $newReceipt): void {
                $status = PaymentStatus::from($data['status']);
                $before = $this->values($entry);
                $entry->update([
                    'amount' => number_format((float) $data['amount'], 2, '.', ''),
                    'status' => $status,
                    'method' => $status === PaymentStatus::Paid ? $data['method'] : null,
                    'paid_at' => $status === PaymentStatus::Paid ? Carbon::createFromFormat('!d/m/Y', $data['paid_at'])->toDateString() : null,
                    'receipt_path' => $status === PaymentStatus::Paid ? ($newReceipt ?? $entry->receipt_path) : null,
                    'recorded_by' => auth()->id(),
                ]);
                $record->update(['payment_status' => $status, 'total_amount' => $entry->amount]);
                AuditLog::query()->create([
                    'user_id' => auth()->id(),
                    'auditable_type' => Payment::class,
                    'auditable_id' => $entry->id,
                    'action' => 'payment.updated',
                    'before_values' => $before,
                    'after_values' => $this->values($entry),
                    'ip_address' => $request->ip(),
                ]);
            });
        } catch (Throwable $exception) {
            if ($newReceipt) {
                Storage::disk('local')->delete($newReceipt);
            }
            throw $exception;
        }

        if ($previousReceipt && $previousReceipt !== $entry->receipt_path) {
            Storage::disk('local')->delete($previousReceipt);
        }

        return back()->with('success', 'Pagamento da camiseta atualizado.');
    }

    private function values(Payment $payment): array
    {
        return [
            'status' => $payment->status->value,
            'amount' => $payment->amount,
            'method' => $payment->method?->value,
            'paid_at' => $payment->paid_at?->toIso8601String(),
            'has_receipt' => $payment->receipt_path !== null,
        ];
    }
}
