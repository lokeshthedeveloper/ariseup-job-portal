<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Company;
use App\Models\CompanyFeatureOverride;
use App\Models\CompanyUser;
use App\Models\Employee;
use App\Models\Employer;
use App\Models\Feature;
use App\Models\Permission;
use App\Models\ReferralPartner;
use App\Models\Role;
use App\Support\CompanyResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FeatureAuthorizationService
{
    public function getEnabledFeatureKeysForCompany(int $companyId): array
    {
        $companyFeatures = Feature::query()
            ->active()
            ->forCompany()
            ->get(['id', 'key']);

        $enabled = [];
        $planFeatures = null;

        // Subscription plan ceiling when subscriptions module is migrated (Phase 7)
        if (Schema::hasTable('subscription_plans')) {
            $company = Company::find($companyId);
            if ($company && isset($company->subscription_plan_id) && $company->subscription_plan_id) {
                $rawPlanFeatures = DB::table('subscription_plans')
                    ->where('id', $company->subscription_plan_id)
                    ->value('included_features');
                if ($rawPlanFeatures) {
                    $decoded = is_string($rawPlanFeatures) ? json_decode($rawPlanFeatures, true) : $rawPlanFeatures;
                    if (is_array($decoded)) {
                        $planFeatures = $decoded;
                    }
                }
            }
        }

        $overrides = CompanyFeatureOverride::where('company_id', $companyId)
            ->pluck('is_enabled', 'feature_id')
            ->all();

        foreach ($companyFeatures as $feature) {
            if (array_key_exists($feature->id, $overrides)) {
                if ((bool) $overrides[$feature->id]) {
                    $enabled[] = $feature->key;
                }

                continue;
            }

            if ($planFeatures !== null && ! in_array($feature->key, $planFeatures, true)) {
                continue;
            }

            $enabled[] = $feature->key;
        }

        return array_values(array_unique($enabled));
    }

    public function getDisabledFeatureKeysForCompany(int $companyId): array
    {
        $allKeys = Feature::query()
            ->active()
            ->forCompany()
            ->pluck('key')
            ->all();

        $enabledKeys = $this->getEnabledFeatureKeysForCompany($companyId);

        return array_values(array_diff($allKeys, $enabledKeys));
    }

    public function isFeatureEnabledForCompany(int $companyId, string $featureKey): bool
    {
        return in_array($featureKey, $this->getEnabledFeatureKeysForCompany($companyId), true);
    }

    public function actorCan(mixed $actor, string $permissionKey, ?int $companyId = null): bool
    {
        if (! $actor) {
            return false;
        }

        $featureKey = explode('.', $permissionKey)[0] ?? '';

        if ($companyId !== null && $featureKey !== '') {
            if (! $this->isFeatureEnabledForCompany($companyId, $featureKey)) {
                return false;
            }
        }

        if ($actor instanceof Admin) {
            if (! $actor->isActive()) {
                return false;
            }
            if ($actor->isSuperAdmin()) {
                return true;
            }

            return method_exists($actor, 'hasPermissionKey') && $actor->hasPermissionKey($permissionKey);
        }

        if ($actor instanceof Company) {
            return true; // Ceiling already verified above
        }

        if ($actor instanceof CompanyUser) {
            if (! $actor->isActive()) {
                return false;
            }
            if ($actor->isOwner()) {
                return true;
            }

            return $actor->hasPermissionKey($permissionKey, $companyId ?? $actor->company_id);
        }

        if ($actor instanceof Employer) {
            $effectiveCompanyId = $companyId ?? $actor->company_id;
            $allowed = $this->getPermissionKeysForActor($actor, Role::SCOPE_EMPLOYER, $effectiveCompanyId);
            if (! in_array($permissionKey, $allowed, true)) {
                return false;
            }

            // Sub-recruiter optional JSON permission cap
            if ($actor->parent_employer_id && is_array($actor->permissions ?? null)) {
                return in_array($permissionKey, $actor->permissions, true);
            }

            return true;
        }

        if ($actor instanceof Employee) {
            $allowed = $this->getPermissionKeysForActor($actor, Role::SCOPE_EMPLOYEE, $companyId);

            return in_array($permissionKey, $allowed, true);
        }

        if ($actor instanceof ReferralPartner) {
            $allowed = $this->getPermissionKeysForActor($actor, Role::SCOPE_REFERRAL, $companyId ?? $actor->company_id);

            return in_array($permissionKey, $allowed, true);
        }

        // Fallback for future ReferralPartner or other role-bearing models
        if (method_exists($actor, 'hasPermissionKey')) {
            return $actor->hasPermissionKey($permissionKey, $companyId);
        }

        return false;
    }

    public function getPermissionKeysForActor(Model $actor, ?string $defaultScope = null, ?int $companyId = null): array
    {
        $keys = [];
        if (method_exists($actor, 'getRolePermissionKeys')) {
            $keys = $actor->getRolePermissionKeys($companyId);
        }

        if (empty($keys) && $defaultScope && $companyId) {
            $defaultRole = Role::where('company_id', $companyId)
                ->where('scope', $defaultScope)
                ->where('is_default', true)
                ->where('is_active', true)
                ->with('permissions:id,key')
                ->first();

            if ($defaultRole) {
                $keys = $defaultRole->permissions->pluck('key')->all();
            }
        }

        if ($companyId !== null) {
            $enabledFeatures = $this->getEnabledFeatureKeysForCompany($companyId);
            $keys = array_values(array_filter($keys, function (string $permKey) use ($enabledFeatures) {
                $featureKey = explode('.', $permKey)[0] ?? '';

                return in_array($featureKey, $enabledFeatures, true);
            }));
        }

        return array_values(array_unique($keys));
    }

    public function filterPermissionIdsForCompany(int $companyId, array $permissionIds): array
    {
        $enabledFeatures = $this->getEnabledFeatureKeysForCompany($companyId);

        return Permission::query()
            ->whereIn('id', array_filter(array_map('intval', $permissionIds)))
            ->whereHas('feature', fn ($q) => $q->whereIn('key', $enabledFeatures))
            ->pluck('id')
            ->all();
    }

    public function cloneDefaultRolesToCompany(Company $company, bool $overwriteExisting = false): int
    {
        $templates = Role::query()
            ->whereNull('company_id')
            ->where('scope', Role::SCOPE_COMPANY_DEFAULT)
            ->where('is_active', true)
            ->with('permissions:id')
            ->get();

        $cloned = 0;

        DB::transaction(function () use ($templates, $company, $overwriteExisting, &$cloned) {
            foreach ($templates as $template) {
                $targetScope = $template->target_scope ?: Role::SCOPE_COMPANY;

                $existing = Role::where('company_id', $company->id)
                    ->where('scope', $targetScope)
                    ->where('slug', $template->slug)
                    ->first();

                if ($existing && ! $overwriteExisting) {
                    continue;
                }

                $role = $existing ?: new Role;
                $role->fill([
                    'company_id' => $company->id,
                    'scope' => $targetScope,
                    'target_scope' => null,
                    'name' => $template->name,
                    'slug' => $template->slug,
                    'description' => $template->description,
                    'is_system' => $template->is_system,
                    'is_default' => $template->is_default,
                    'is_active' => true,
                ]);
                $role->save();

                $allowedPermissionIds = $this->filterPermissionIdsForCompany(
                    $company->id,
                    $template->permissions->pluck('id')->all()
                );

                $role->permissions()->sync($allowedPermissionIds);
                $cloned++;
            }
        });

        app(CompanyResolver::class)->clearCacheForCompany($company);

        return $cloned;
    }

    /**
     * Load structured feature groups and permissions for RolePermissionMatrix.vue.
     */
    public function getMatrixFeaturesForScope(string $scopeGroup = 'company'): array
    {
        $query = Feature::query()->active()->with(['permissions' => fn ($q) => $q->orderBy('id')])->orderBy('sort_order');

        if ($scopeGroup === 'platform') {
            $query->forPlatform();
        } else {
            $query->forCompany();
        }

        return $query->get()->map(function (Feature $feature) {
            return [
                'id' => $feature->id,
                'key' => $feature->key,
                'name' => $feature->name,
                'module_group' => $feature->module_group,
                'scope' => $feature->scope,
                'description' => $feature->description,
                'permissions' => $feature->permissions->map(fn (Permission $perm) => [
                    'id' => $perm->id,
                    'key' => $perm->key,
                    'action' => $perm->action,
                    'label' => $perm->label,
                    'guard_scope' => $perm->guard_scope,
                ])->values()->all(),
            ];
        })->values()->all();
    }

    /**
     * Persist a role and sync permissions with optional tenant ceiling enforcement.
     */
    public function saveRole(
        ?Role $role,
        array $attributes,
        array $permissionIds,
        ?int $enforceCompanyCeilingId = null
    ): Role {
        $requestedIds = array_values(array_unique(array_filter(array_map('intval', $permissionIds))));

        if ($enforceCompanyCeilingId !== null && ! empty($requestedIds)) {
            $allowedIds = $this->filterPermissionIdsForCompany($enforceCompanyCeilingId, $requestedIds);
            if (count($allowedIds) !== count($requestedIds)) {
                throw ValidationException::withMessages([
                    'permission_ids' => ['One or more selected permissions belong to features disabled for this company plan/override.'],
                ]);
            }
            $requestedIds = $allowedIds;
        }

        return DB::transaction(function () use ($role, $attributes, $requestedIds) {
            $target = $role ?: new Role;
            $slug = Str::slug((string) ($attributes['slug'] ?? $attributes['name'] ?? 'role'));
            if ($slug === '') {
                $slug = 'role-'.Str::random(6);
            }

            $target->fill([
                'company_id' => $attributes['company_id'] ?? $target->company_id,
                'scope' => $attributes['scope'] ?? $target->scope,
                'target_scope' => $attributes['target_scope'] ?? null,
                'name' => $attributes['name'],
                'slug' => $target->exists ? $target->slug : $slug,
                'description' => $attributes['description'] ?? null,
                'is_default' => (bool) ($attributes['is_default'] ?? false),
                'is_active' => (bool) ($attributes['is_active'] ?? true),
            ]);
            $target->save();

            $target->permissions()->sync($requestedIds);

            return $target->fresh('permissions');
        });
    }
}
