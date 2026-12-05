<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Payment;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Registration::class);

        $eventId = $request->integer('event');
        $status = $request->query('payment_status') ?: null;
        $groupStatus = $request->query('group_status') ?: null;
        $registrationStatus = $request->query('registration_status') ?: 'active';
        $validStatuses = array_column(PaymentStatus::cases(), 'value');

        if ($eventId && ! Event::query()->whereKey($eventId)->exists()) {
            abort(404);
        }

        if ($status !== null && ! in_array($status, $validStatuses, true)) {
            abort(404);
        }
        if ($groupStatus !== null && ! in_array($groupStatus, ['joined', 'missing'], true)) {
            abort(404);
        }
        if (! in_array($registrationStatus, ['active', 'canceled', 'all'], true)) {
            abort(404);
        }

        $registrations = Registration::query()
            ->with(['event', 'payments' => fn ($query) => $query->where('type', 'registration')->latest()])
            ->when($eventId, fn ($query) => $query->where('event_id', $eventId))
            ->when($status, fn ($query) => $query->whereHas('payments', fn ($payments) => $payments->where('type', 'registration')->where('status', $status)))
            ->when($groupStatus, fn ($query) => $query->where('joined_group', $groupStatus === 'joined'))
            ->when($registrationStatus === 'active', fn ($query) => $query->active())
            ->when($registrationStatus === 'canceled', fn ($query) => $query->where('status', RegistrationStatus::Canceled->value))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.registrations.index', [
            'registrations' => $registrations,
            'events' => Event::query()->orderBy('starts_on')->get(),
            'eventId' => $eventId,
            'paymentStatus' => $status,
            'groupStatus' => $groupStatus,
            'registrationStatus' => $registrationStatus,
        ]);
    }

    public function show(int $registration): View
    {
        $record = Registration::query()
            ->with(['event', 'duplicateOf', 'photos', 'exemptions.authorizedBy', 'shirtOrders.size', 'shirtOrders.payments', 'payments' => fn ($query) => $query->where('type', 'registration')->latest()])
            ->findOrFail($registration);
        Gate::authorize('view', $record);

        $paymentIds = $record->payments->pluck('id')->concat($record->shirtOrders->flatMap->payments->pluck('id'));

        return view('admin.registrations.show', [
            'registration' => $record,
            'duplicateAuditLog' => AuditLog::query()->with('user')->where('auditable_type', Registration::class)
                ->where('auditable_id', $record->id)->where('action', 'registration.duplicate_canceled')->latest()->first(),
            'paymentAuditLogs' => AuditLog::query()
                ->with('user')
                ->where('auditable_type', Payment::class)
                ->whereIn('auditable_id', $paymentIds)
                ->latest()
                ->limit(20)
                ->get(),
        ]);
    }
}
