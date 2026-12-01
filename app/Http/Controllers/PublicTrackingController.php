<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use App\Support\BrazilianPhone;
use App\Support\PublicEventFinder;
use App\Support\SafeWhatsappInvite;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PublicTrackingController extends Controller
{
    public function create(string $slug): Response
    {
        return $this->page($slug);
    }

    public function createForOrganization(string $organizationSlug, string $slug): Response
    {
        return $this->page($slug, $organizationSlug);
    }

    public function lookup(Request $request, string $slug): Response
    {
        return $this->page($slug, null, $request);
    }

    public function lookupForOrganization(Request $request, string $organizationSlug, string $slug): Response
    {
        return $this->page($slug, $organizationSlug, $request);
    }

    private function page(string $slug, ?string $organizationSlug = null, ?Request $request = null): Response
    {
        $event = app(PublicEventFinder::class)->find($slug, $organizationSlug);
        $params = $organizationSlug ? compact('organizationSlug', 'slug') : compact('slug');
        $registration = null;
        $lookupError = null;
        $rawCode = $request?->input('code') ?? request()->query('code', '');
        $code = is_string($rawCode) ? strtoupper(trim($rawCode)) : '';

        if ($request) {
            $rawPhone = $request->input('phone', '');
            $phone = BrazilianPhone::normalize(is_string($rawPhone) ? $rawPhone : '');
            $request->merge(['code' => $code, 'phone' => $phone]);
            $request->validate([
                'code' => ['required', 'alpha_num', 'between:8,16'],
                'phone' => ['required', 'regex:/^[1-9][0-9](?:9[0-9]{8}|[2-9][0-9]{7})$/'],
            ]);

            $registration = Registration::query()
                ->with(['payments', 'shirtOrders.payments', 'shirtOrders.size'])
                ->where('event_id', $event->id)
                ->where('tracking_code', $code)
                ->matchesContactPhone($phone)
                ->first();

            // Códigos antigos podiam conter tanto a letra O quanto o número 0.
            // Aceita a troca apenas quando código e telefone identificam uma única inscrição.
            if (! $registration && strlen($code) > 8 && strpbrk($code, 'O0') !== false) {
                $matches = Registration::query()
                    ->with(['payments', 'shirtOrders.payments', 'shirtOrders.size'])
                    ->where('event_id', $event->id)
                    ->matchesContactPhone($phone)
                    ->whereRaw("REPLACE(tracking_code, 'O', '0') = ?", [str_replace('O', '0', $code)])
                    ->limit(2)
                    ->get();

                if ($matches->count() === 1) {
                    $registration = $matches->first();
                }
            }

            if ($registration) {
                $code = $registration->tracking_code;
            }

            if (! $registration) {
                $lookupError = 'Código ou telefone não conferem. Revise os dados informados.';
            }
        }

        return response()->view('events.tracking', [
            'event' => $event,
            'registration' => $registration,
            'lookupError' => $lookupError,
            'code' => $code,
            'homeUrl' => $organizationSlug ? route('organizations.home', $organizationSlug) : route('home'),
            'eventUrl' => route($organizationSlug ? 'organizations.events.show' : 'events.show', $params),
            'lookupUrl' => route($organizationSlug ? 'organizations.events.tracking.lookup' : 'events.tracking.lookup', $params),
            'recoveryUrl' => route($organizationSlug ? 'organizations.events.tracking.recovery' : 'events.tracking.recovery', $params),
            'whatsappUrl' => SafeWhatsappInvite::url($event->whatsapp_group_url),
        ])->header('Cache-Control', 'no-store, private');
    }
}
