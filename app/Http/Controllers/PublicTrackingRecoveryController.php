<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Registration;
use App\Support\BrazilianPhone;
use App\Support\PublicEventFinder;
use App\Support\TrackingCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class PublicTrackingRecoveryController extends Controller
{
    public function create(string $slug): Response
    {
        return $this->form($slug);
    }

    public function createForOrganization(string $organizationSlug, string $slug): Response
    {
        return $this->form($slug, $organizationSlug);
    }

    public function search(Request $request, string $slug): Response
    {
        return $this->form($slug, null, $request);
    }

    public function searchForOrganization(Request $request, string $organizationSlug, string $slug): Response
    {
        return $this->form($slug, $organizationSlug, $request);
    }

    public function renew(Request $request, string $slug, int $registration): RedirectResponse
    {
        return $this->replaceCode($request, $slug, $registration);
    }

    public function renewForOrganization(Request $request, string $organizationSlug, string $slug, int $registration): RedirectResponse
    {
        return $this->replaceCode($request, $slug, $registration, $organizationSlug);
    }

    public function confirmation(string $slug): Response|RedirectResponse
    {
        return $this->confirmationPage($slug);
    }

    public function confirmationForOrganization(string $organizationSlug, string $slug): Response|RedirectResponse
    {
        return $this->confirmationPage($slug, $organizationSlug);
    }

    private function form(string $slug, ?string $organizationSlug = null, ?Request $request = null): Response
    {
        $event = app(PublicEventFinder::class)->find($slug, $organizationSlug);
        $params = $this->params($slug, $organizationSlug);
        $matches = null;

        if ($request) {
            $rawPhone = $request->input('phone', '');
            $phone = BrazilianPhone::normalize(is_string($rawPhone) ? $rawPhone : '');
            $request->merge(['phone' => $phone]);
            $request->validate(['phone' => ['required', 'regex:/^[1-9][0-9](?:9[0-9]{8}|[2-9][0-9]{7})$/']]);

            $matches = Registration::query()->where('event_id', $event->id)
                ->active()
                ->matchesContactPhone($phone)->orderBy('id')->limit(11)->get();
            if ($matches->isNotEmpty() && $matches->count() <= 10) {
                $request->session()->put($this->sessionKey($event->id), [
                    'phone' => $phone,
                    'expires_at' => now()->addMinutes(10)->timestamp,
                ]);
            } else {
                $request->session()->forget($this->sessionKey($event->id));
                $matches = collect();
            }
        }

        return response()->view('events.tracking-recovery', [
            'event' => $event,
            'matches' => $matches,
            'trackingUrl' => route($organizationSlug ? 'organizations.events.tracking' : 'events.tracking', $params),
            'searchUrl' => route($organizationSlug ? 'organizations.events.tracking.recovery.search' : 'events.tracking.recovery.search', $params),
            'renewRoute' => $organizationSlug ? 'organizations.events.tracking.recovery.renew' : 'events.tracking.recovery.renew',
            'routeParams' => $params,
        ])->header('Cache-Control', 'no-store, private');
    }

    private function replaceCode(Request $request, string $slug, int $registration, ?string $organizationSlug = null): RedirectResponse
    {
        $event = app(PublicEventFinder::class)->find($slug, $organizationSlug);
        $params = $this->params($slug, $organizationSlug);
        $sessionKey = $this->sessionKey($event->id);
        $recovery = $request->session()->get($sessionKey);

        if (! is_array($recovery) || ! is_string($recovery['phone'] ?? null)
            || ($recovery['expires_at'] ?? 0) < now()->timestamp) {
            $request->session()->forget($sessionKey);

            return redirect()->route($organizationSlug ? 'organizations.events.tracking.recovery' : 'events.tracking.recovery', $params)
                ->withErrors(['phone' => 'Informe o telefone novamente para recuperar o código.']);
        }

        $code = DB::transaction(function () use ($event, $registration, $recovery, $request): string {
            $record = Registration::query()->where('event_id', $event->id)
                ->active()
                ->matchesContactPhone($recovery['phone'])->lockForUpdate()->findOrFail($registration);
            $code = TrackingCode::generate();
            $record->update(['tracking_code' => $code]);
            AuditLog::query()->create([
                'user_id' => null,
                'auditable_type' => Registration::class,
                'auditable_id' => $record->id,
                'action' => 'registration.tracking_code_renewed',
                'before_values' => null,
                'after_values' => ['renewed' => true],
                'ip_address' => $request->ip(),
            ]);

            return $code;
        });

        $request->session()->forget($sessionKey);
        $request->session()->flash('recovered_tracking_code', $code);
        $request->session()->flash('recovered_event_id', $event->id);

        return redirect()->route($organizationSlug ? 'organizations.events.tracking.recovery.confirmation' : 'events.tracking.recovery.confirmation', $params);
    }

    private function confirmationPage(string $slug, ?string $organizationSlug = null): Response|RedirectResponse
    {
        $event = app(PublicEventFinder::class)->find($slug, $organizationSlug);
        $params = $this->params($slug, $organizationSlug);
        $code = session('recovered_tracking_code');
        if (! is_string($code) || session('recovered_event_id') !== $event->id) {
            return redirect()->route($organizationSlug ? 'organizations.events.tracking.recovery' : 'events.tracking.recovery', $params);
        }

        return response()->view('events.tracking-recovered', [
            'event' => $event,
            'code' => $code,
            'trackingUrl' => route($organizationSlug ? 'organizations.events.tracking' : 'events.tracking', $params),
        ])->header('Cache-Control', 'no-store, private');
    }

    private function params(string $slug, ?string $organizationSlug): array
    {
        return $organizationSlug ? compact('organizationSlug', 'slug') : compact('slug');
    }

    private function sessionKey(int $eventId): string
    {
        return 'tracking_recovery.'.$eventId;
    }
}
