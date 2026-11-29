<?php

namespace App\Models\Concerns;

use App\Models\Organization;
use App\Models\Scopes\OrganizationScope;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

trait BelongsToOrganization
{
    protected static function bootBelongsToOrganization(): void
    {
        static::addGlobalScope(new OrganizationScope);

        static::saving(function ($model): void {
            $organizationId = app(TenantContext::class)->id();

            if ($organizationId === null) {
                throw new LogicException('Defina a organização antes de criar dados.');
            }

            if ($model->organization_id !== null && (int) $model->organization_id !== $organizationId) {
                throw new LogicException('O registro pertence a outra organização.');
            }

            if ($model->exists && $model->isDirty('organization_id')) {
                throw new LogicException('Não é permitido transferir um registro entre organizações.');
            }

            $model->organization_id = $organizationId;
        });

        static::deleting(function ($model): void {
            if ((int) $model->organization_id !== app(TenantContext::class)->id()) {
                throw new LogicException('O registro pertence a outra organização.');
            }
        });
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
