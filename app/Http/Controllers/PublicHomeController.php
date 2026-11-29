<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Support\TenantContext;
use Illuminate\View\View;

class PublicHomeController extends Controller
{
    public function __invoke(?string $organizationSlug = null): View
    {
        $organizations = Organization::query()->where('active', true);
        $organization = $organizationSlug
            ? $organizations->where('slug', $organizationSlug)->firstOrFail()
            : $organizations->orderBy('id')->first();
        $events = collect();

        if ($organization) {
            app(TenantContext::class)->set($organization);
            $events = Event::query()
                ->where('status', EventStatus::Published->value)
                ->whereDate('ends_on', '>=', today())
                ->orderBy('starts_on')
                ->get();
        }

        return view('home', [
            'organization' => $organization,
            'organizationSlug' => $organizationSlug,
            'homeUrl' => $organizationSlug ? route('organizations.home', $organizationSlug) : route('home'),
            'events' => $events,
            'categories' => $events->pluck('category')->filter()->unique()->values(),
        ]);
    }
}
