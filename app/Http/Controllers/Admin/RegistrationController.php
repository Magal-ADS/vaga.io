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
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RegistrationController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Registration::class);

        $searchParameter = $request->query('q', '');
        if (! is_string($searchParameter)) {
            abort(404);
        }
        $search = trim($searchParameter);
        if (mb_strlen($search) > 100) {
            abort(404);
        }
        $eventId = $request->integer('event');
        $status = $request->query('payment_status') ?: null;
        $groupStatus = $request->query('group_status') ?: null;
        $registrationStatus = $request->query('registration_status') ?: 'active';
        $validStatuses = array_column(PaymentStatus::cases(), 'value');

        if ($search === '' && $eventId && ! Event::query()->whereKey($eventId)->exists()) {
            abort(404);
        }

        if ($search === '' && $status !== null && ! in_array($status, $validStatuses, true)) {
            abort(404);
        }
        if ($search === '' && $groupStatus !== null && ! in_array($groupStatus, ['joined', 'missing'], true)) {
            abort(404);
        }
        if ($search === '' && ! in_array($registrationStatus, ['active', 'canceled', 'all'], true)) {
            abort(404);
        }

        $activeCount = Registration::query()->active()->count();
        $searchIds = $search !== '' ? $this->searchIds($search) : null;

        $registrations = Registration::query()
            ->with(['event', 'payments' => fn ($query) => $query->where('type', 'registration')->latest()])
            ->when($searchIds !== null, fn ($query) => $query->whereKey($searchIds))
            ->when($searchIds === null && $eventId, fn ($query) => $query->where('event_id', $eventId))
            ->when($searchIds === null && $status, fn ($query) => $query->whereHas('payments', fn ($payments) => $payments->where('type', 'registration')->where('status', $status)))
            ->when($searchIds === null && $groupStatus, fn ($query) => $query->where('joined_group', $groupStatus === 'joined'))
            ->when($searchIds === null && $registrationStatus === 'active', fn ($query) => $query->active())
            ->when($searchIds === null && $registrationStatus === 'canceled', fn ($query) => $query->where('status', RegistrationStatus::Canceled->value))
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
            'search' => $search,
            'activeCount' => $activeCount,
            'hasFilters' => $eventId || $status || $groupStatus || $registrationStatus !== 'active',
        ]);
    }

    public function tutorial(): BinaryFileResponse
    {
        Gate::authorize('viewAny', Registration::class);

        $response = response()->file(base_path('tutoriais/inscricoes/encontrar-inscricoes.mp4'), [
            'Content-Type' => 'video/mp4',
        ]);
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');
        $response->headers->addCacheControlDirective('max-age', 0);

        return $response;
    }

    private function searchIds(string $search): array
    {
        $needle = $this->normalizeSearch($search);

        return Registration::query()->select(['id', 'full_name', 'tracking_code'])
            ->cursor()
            ->filter(fn (Registration $record) => str_contains($this->normalizeSearch($record->full_name), $needle)
                || str_contains(Str::lower($record->tracking_code), $needle))
            ->pluck('id')
            ->all();
    }

    private function normalizeSearch(string $value): string
    {
        return Str::lower(preg_replace('/\s+/u', ' ', trim(Str::ascii($value))));
    }

    public function show(int $registration): View
    {
        $record = Registration::query()
            ->with(['event', 'duplicateOf', 'ageExceptionCode', 'photos', 'exemptions.authorizedBy', 'shirtOrders.size', 'shirtOrders.payments', 'payments' => fn ($query) => $query->where('type', 'registration')->latest()])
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
