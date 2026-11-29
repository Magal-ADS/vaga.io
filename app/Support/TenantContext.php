<?php

namespace App\Support;

use App\Models\Organization;

class TenantContext
{
    private ?int $organizationId = null;

    public function id(): ?int
    {
        return $this->organizationId;
    }

    public function set(Organization|int $organization): void
    {
        $this->organizationId = $organization instanceof Organization ? $organization->getKey() : $organization;
    }

    public function clear(): void
    {
        $this->organizationId = null;
    }
}
