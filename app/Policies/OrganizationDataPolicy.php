<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;

class OrganizationDataPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isActiveAdministrator($user);
    }

    public function view(User $user, Model $record): bool
    {
        return $this->isActiveAdministrator($user)
            && (int) $record->organization_id === app(TenantContext::class)->id();
    }

    public function create(User $user): bool
    {
        return $this->isActiveAdministrator($user);
    }

    public function update(User $user, Model $record): bool
    {
        return $this->view($user, $record);
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->view($user, $record);
    }

    private function isActiveAdministrator(User $user): bool
    {
        $organizationId = app(TenantContext::class)->id();

        return $organizationId !== null
            && (int) $user->organization_id === $organizationId
            && in_array($user->role, [UserRole::Owner, UserRole::Admin], true)
            && $user->organization?->active === true;
    }
}
