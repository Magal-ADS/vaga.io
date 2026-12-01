<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Models\Event;
use App\Models\ShirtSize;
use App\Support\PublicEventFinder;
use App\Support\SafeWhatsappInvite;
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
            'trackingUrl' => route($organizationSlug ? 'organizations.events.tracking' : 'events.tracking', $eventParams),
            'shirtOrderUrl' => route($organizationSlug ? 'organizations.events.shirts.create' : 'events.shirts.create', $eventParams),
            'shirtOrdersAvailable' => $event->shirt_enabled && $event->ends_on->gte(today()) && ShirtSize::query()->exists(),
            'bannerUrl' => $this->publicImageUrl($event->banner_path),
            'shirtImageUrl' => $this->publicImageUrl($event->shirt_image_path),
            'shirtSizeChartUrl' => $this->publicImageUrl($event->shirt_size_chart_path),
            'shirtSizeChartAdultUrl' => $this->publicImageUrl($event->shirt_size_chart_adult_path),
            'shirtSizeChartBabyLookUrl' => $this->publicImageUrl($event->shirt_size_chart_baby_look_path),
            'logoUrl' => $this->publicImageUrl($event->organization->logo_path),
            'whatsappUrl' => SafeWhatsappInvite::url($event->whatsapp_group_url),
            'paymentMethods' => collect($event->payment_methods ?? [])
                ->map(fn (string $method): string => PaymentMethod::tryFrom($method)?->label() ?? $method),
        ]);
    }

    private function publishedEvent(string $slug, ?string $organizationSlug = null): Event
    {
        return app(PublicEventFinder::class)->find($slug, $organizationSlug);
    }

    private function publicImageUrl(?string $path): ?string
    {
        return $path && Storage::disk('public')->exists($path)
            ? Storage::disk('public')->url($path)
            : null;
    }
}
