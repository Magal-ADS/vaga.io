<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\TenantContext;

class AdminUserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $this->isActiveAdministrator($actor);
    }

    public function create(User $actor): bool
    {
        return $this->isActiveAdministrator($actor);
    }

    public function update(User $actor, User $target): bool
    {
        return $this->isActiveAdministrator($actor)
            && $this->belongsToCurrentOrganization($target)
            && ($target->role === UserRole::Admin || $actor->is($target));
    }

    public function delete(User $actor, User $target): bool
    {
        return $this->isActiveAdministrator($actor)
            && $this->belongsToCurrentOrganization($target)
            && $target->role === UserRole::Admin
            && ! $actor->is($target);
    }

    public function restore(User $actor, User $target): bool
    {
        return $this->delete($actor, $target);
    }

    private function isActiveAdministrator(User $actor): bool
    {
        return $this->belongsToCurrentOrganization($actor)
            && in_array($actor->role, [UserRole::Owner, UserRole::Admin], true)
            && $actor->organization?->active === true;
    }

    private function belongsToCurrentOrganization(User $user): bool
    {
        $organizationId = app(TenantContext::class)->id();

        return $organizationId !== null && (int) $user->organization_id === $organizationId;
    }
}
