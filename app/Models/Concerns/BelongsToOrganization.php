<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tenant-scoping for org-owned models. `organization_id` is denormalized onto
 * every tenant table so policies and scopes filter on one indexed column instead
 * of multi-join whereHas (the Phase 8 cross-tenant-isolation requirement).
 *
 * On create, organization_id is backfilled from the authenticated user when not
 * set explicitly. Factories and parent-derived inserts set it directly. An
 * invariant test asserts child organization_id always equals the parent's.
 */
trait BelongsToOrganization
{
    public static function bootBelongsToOrganization(): void
    {
        static::creating(function ($model): void {
            if (empty($model->organization_id) && ($user = auth()->user()) !== null) {
                $model->organization_id = $user->organization_id;
            }
        });
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForOrganization(Builder $query, int $organizationId): Builder
    {
        return $query->where($this->getTable().'.organization_id', $organizationId);
    }
}
