<?php

namespace App\Models\Scopes;

use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * @implements Scope<Model>
 */
class TenantScope implements Scope
{
    /**
     * Apply the tenant constraint, or fail closed when isolation is required.
     *
     * @param  Builder<covariant Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        $context = app(TenantContext::class);

        if ($context->isBypassed()) {
            return;
        }

        $tenantId = $context->id();

        if ($tenantId !== null) {
            $foreignKey = method_exists($model, 'getTenantForeignKey')
                ? $model->getTenantForeignKey()
                : 'team_id';

            $builder->where($model->qualifyColumn($foreignKey), $tenantId);

            return;
        }

        if ($context->isolationRequired()) {
            $builder->whereRaw('0 = 1');
        }
    }
}
