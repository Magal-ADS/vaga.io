<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AgeExceptionCode;
use App\Models\AuditLog;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AgeExceptionCodeController extends Controller
{
    public function index(int $event): View
    {
        $record = Event::query()->findOrFail($event);
        Gate::authorize('view', $record);

        return view('admin.events.age-exceptions', [
            'event' => $record,
            'codes' => AgeExceptionCode::query()->with(['creator', 'registration'])->where('event_id', $record->id)->latest()->get(),
        ]);
    }

    public function store(Request $request, int $event): RedirectResponse
    {
        $record = Event::query()->findOrFail($event);
        Gate::authorize('update', $record);
        $data = $request->validate([
            'authorized_age' => ['required', 'integer', 'min:0', 'max:'.max(0, $record->minimum_age - 1)],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
            'duration_minutes' => ['required', 'integer', Rule::in([30, 60, 1440])],
        ]);
        if ($record->minimum_age === 0) {
            return back()->withErrors(['authorized_age' => 'Este evento não exige idade mínima.']);
        }

        $code = strtoupper(bin2hex(random_bytes(6)));
        DB::transaction(function () use ($request, $record, $data, $code): void {
            $authorization = AgeExceptionCode::query()->create([
                'event_id' => $record->id,
                'created_by' => $request->user()->id,
                'code_hash' => hash('sha256', $code),
                'authorized_age' => $data['authorized_age'],
                'reason' => $data['reason'],
                'expires_at' => now()->addMinutes((int) $data['duration_minutes']),
            ]);
            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'auditable_type' => AgeExceptionCode::class,
                'auditable_id' => $authorization->id,
                'action' => 'age_exception.created',
                'after_values' => [
                    'event_id' => $record->id,
                    'authorized_age' => $authorization->authorized_age,
                    'reason' => $authorization->reason,
                    'expires_at' => $authorization->expires_at->toIso8601String(),
                ],
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()->route('admin.events.age-exceptions.index', $record)
            ->with('generated_age_exception_code', substr($code, 0, 6).'-'.substr($code, 6))
            ->with('success', 'Código criado. Copie e envie antes de sair desta página; ele não será mostrado novamente.');
    }

    public function tutorial(int $event): BinaryFileResponse
    {
        $record = Event::query()->findOrFail($event);
        Gate::authorize('view', $record);

        $response = response()->file(base_path('tutoriais/liberacao-idade/liberacao-idade.mp4'), [
            'Content-Type' => 'video/mp4',
        ]);
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');
        $response->headers->addCacheControlDirective('max-age', 0);

        return $response;
    }

    public function destroy(Request $request, int $event, int $code): RedirectResponse
    {
        $record = Event::query()->findOrFail($event);
        Gate::authorize('update', $record);
        $revoked = DB::transaction(function () use ($request, $record, $code): bool {
            Event::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();
            $authorization = AgeExceptionCode::query()->where('event_id', $record->id)->findOrFail($code);
            if ($authorization->used_at || $authorization->revoked_at || $authorization->expires_at->isPast()) {
                return false;
            }
            $authorization->update(['revoked_at' => now()]);
            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'auditable_type' => AgeExceptionCode::class,
                'auditable_id' => $authorization->id,
                'action' => 'age_exception.revoked',
                'after_values' => ['revoked_at' => $authorization->revoked_at->toIso8601String()],
                'ip_address' => $request->ip(),
            ]);

            return true;
        });

        return $revoked
            ? back()->with('success', 'Código cancelado.')
            : back()->withErrors(['code' => 'Este código já foi usado, cancelado ou vencido.']);
    }
}
