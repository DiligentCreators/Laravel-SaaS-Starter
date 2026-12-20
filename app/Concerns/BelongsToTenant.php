<?php

namespace App\Concerns;

use App\Models\Scopes\TenantScope;
use App\Models\Team;
use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTenant
{
    /**
     * Boot the tenant scope and assign the current tenant on create.
     */
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (Model $model): void {
            $foreignKey = method_exists($model, 'getTenantForeignKey')
                ? $model->getTenantForeignKey()
                : 'team_id';

            if (! empty($model->getAttribute($foreignKey))) {
                return;
            }

            $tenantId = app(TenantContext::class)->id();

            if ($tenantId !== null) {
                $model->setAttribute($foreignKey, $tenantId);
            }
        });
    }

    /**
     * Get the tenant that owns the model.
     *
     * @return BelongsTo<Team, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Team::class, $this->getTenantForeignKey());
    }

    /**
     * Get the foreign key that stores the tenant identifier.
     */
    public function getTenantForeignKey(): string
    {
        return 'team_id';
    }

    /**
     * Query the model without the tenant scope.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWithoutTenantScope(Builder $query): Builder
    {
        return $query->withoutGlobalScope(TenantScope::class);
    }
}
