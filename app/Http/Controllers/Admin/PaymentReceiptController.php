<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentReceiptController extends Controller
{
    public function __invoke(Request $request, PaymentController $payments, int $registration, int $payment): StreamedResponse
    {
        $record = Registration::query()->findOrFail($registration);
        Gate::authorize('view', $record);
        $entry = $payments->paymentFor($record, $payment);

        abort_unless($entry->receipt_path && Storage::disk('local')->exists($entry->receipt_path), 404);

        $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];

        return $request->boolean('download')
            ? Storage::disk('local')->download($entry->receipt_path, 'comprovante-'.$entry->id.'.'.pathinfo($entry->receipt_path, PATHINFO_EXTENSION), $headers)
            : Storage::disk('local')->response($entry->receipt_path, null, $headers);
    }
}
