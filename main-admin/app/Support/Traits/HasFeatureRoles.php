<?php

namespace App\Support\Traits;

use App\Models\Role;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Facades\DB;

trait HasFeatureRoles
{
    public function roles(): MorphToMany
    {
        return $this->morphToMany(Role::class, 'model', 'model_has_roles', 'model_id', 'role_id')
            ->withPivot('company_id');
    }

    public function assignRoles(array $roleIds, ?int $companyId = null): void
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $roleIds))));

        DB::table('model_has_roles')
            ->where('model_type', $this->getMorphClass())
            ->where('model_id', $this->getKey())
            ->when($companyId !== null, fn ($q) => $q->where('company_id', $companyId))
            ->delete();

        $rows = [];
        foreach ($cleanIds as $roleId) {
            $rows[] = [
                'role_id' => $roleId,
                'company_id' => $companyId,
                'model_type' => $this->getMorphClass(),
                'model_id' => $this->getKey(),
            ];
        }

        if (! empty($rows)) {
            DB::table('model_has_roles')->insert($rows);
        }
    }

    public function getRolePermissionKeys(?int $companyId = null): array
    {
        $query = $this->roles()
            ->where('roles.is_active', true)
            ->with('permissions:id,key');

        if ($companyId !== null) {
            $query->wherePivot('company_id', $companyId);
        }

        return $query->get()
            ->flatMap(fn (Role $role) => $role->permissions->pluck('key'))
            ->unique()
            ->values()
            ->all();
    }

    public function hasPermissionKey(string $permissionKey, ?int $companyId = null): bool
    {
        return in_array($permissionKey, $this->getRolePermissionKeys($companyId), true);
    }
}
