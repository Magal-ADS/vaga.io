<?php

namespace App\Support;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Organization;

class PublicEventFinder
{
    public function find(string $slug, ?string $organizationSlug = null): Event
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
}
