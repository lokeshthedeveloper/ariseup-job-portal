<?php

namespace App\Support\Traits;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope('company_tenant', function (Builder $builder) {
            if (app()->bound(TenantContext::class)) {
                $tenantId = app(TenantContext::class)->id();
                if ($tenantId !== null) {
                    $builder->where($builder->getModel()->qualifyColumn('company_id'), $tenantId);
                }
            }
        });

        static::creating(function (Model $model) {
            if (empty($model->company_id) && app()->bound(TenantContext::class)) {
                $tenantId = app(TenantContext::class)->id();
                if ($tenantId !== null) {
                    $model->company_id = $tenantId;
                }
            }
        });
    }

    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->withoutGlobalScope('company_tenant')
            ->where($this->qualifyColumn('company_id'), $companyId);
    }

    public function scopeWithoutCompanyScope(Builder $query): Builder
    {
        return $query->withoutGlobalScope('company_tenant');
    }
}
