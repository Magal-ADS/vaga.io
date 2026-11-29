<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\PaymentMethod;
use App\Models\Event;
use App\Models\Organization;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PublicEventController extends Controller
{
    public function show(string $slug): View
    {
        return $this->eventPage($slug);
    }

    public function showForOrganization(string $organizationSlug, string $slug): View
    {
        return $this->eventPage($slug, $organizationSlug);
    }

    public function registration(string $slug): View
    {
        return $this->registrationPage($slug);
    }

    public function registrationForOrganization(string $organizationSlug, string $slug): View
    {
        return $this->registrationPage($slug, $organizationSlug);
    }

    private function eventPage(string $slug, ?string $organizationSlug = null): View
    {
        $event = $this->publishedEvent($slug, $organizationSlug);
        $eventParams = $organizationSlug
            ? ['organizationSlug' => $organizationSlug, 'slug' => $slug]
            : ['slug' => $slug];

        return view('events.show', [
            'event' => $event,
            'homeUrl' => $organizationSlug ? route('organizations.home', $organizationSlug) : route('home'),
            'registrationUrl' => route($organizationSlug ? 'organizations.events.registration' : 'events.registration', $eventParams),
            'bannerUrl' => $this->publicImageUrl($event->banner_path),
            'logoUrl' => $this->publicImageUrl($event->organization->logo_path),
            'whatsappUrl' => $this->whatsappUrl($event->whatsapp_group_url),
            'paymentMethods' => collect($event->payment_methods ?? [])
                ->map(fn (string $method): string => PaymentMethod::tryFrom($method)?->label() ?? $method),
        ]);
    }

    private function registrationPage(string $slug, ?string $organizationSlug = null): View
    {
        return view('events.registration-coming-soon', [
            'event' => $this->publishedEvent($slug, $organizationSlug),
            'homeUrl' => $organizationSlug ? route('organizations.home', $organizationSlug) : route('home'),
            'eventUrl' => route(
                $organizationSlug ? 'organizations.events.show' : 'events.show',
                $organizationSlug ? ['organizationSlug' => $organizationSlug, 'slug' => $slug] : ['slug' => $slug],
            ),
        ]);
    }

    private function publishedEvent(string $slug, ?string $organizationSlug = null): Event
    {
        $organizations = Organization::query()->where('active', true);
        $organization = $organizationSlug
            ? $organizations->where('slug', $organizationSlug)->firstOrFail()
            : $organizations->orderBy('id')->firstOrFail();
        app(TenantContext::class)->set($organization);

        return Event::query()
            ->with(['organization', 'paymentWindows' => fn ($query) => $query->orderBy('starts_on')])
            ->where('slug', $slug)
            ->where('status', EventStatus::Published->value)
            ->firstOrFail();
    }

    private function publicImageUrl(?string $path): ?string
    {
        return $path && Storage::disk('public')->exists($path)
            ? Storage::disk('public')->url($path)
            : null;
    }

    private function whatsappUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        $parts = parse_url($url);

        return is_array($parts)
            && strtolower($parts['scheme'] ?? '') === 'https'
            && strtolower($parts['host'] ?? '') === 'chat.whatsapp.com'
            && ! isset($parts['user'])
            && ! isset($parts['pass'])
            && ! empty($parts['path'])
            && $parts['path'] !== '/'
                ? $url
                : null;
    }
}
