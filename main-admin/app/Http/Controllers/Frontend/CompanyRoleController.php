<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Services\CompanyPortalContext;
use App\Services\FeatureAuthorizationService;
use Illuminate\Http\Request;

class CompanyRoleController extends Controller
{
    public function __construct(private readonly FeatureAuthorizationService $authService)
    {
    }

    public function index()
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company, 403);

        $roles = Role::query()
            ->where('company_id', $company->id)
            ->where('scope', Role::SCOPE_COMPANY)
            ->withCount('permissions')
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();

        return view('company.roles.index', compact('roles', 'company'));
    }

    public function create()
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company, 403);

        return view('company.roles.form', [
            'role' => null,
            'company' => $company,
            'features' => $this->authService->getMatrixFeaturesForScope('company'),
            'disabledFeatureKeys' => $this->authService->getDisabledFeatureKeysForCompany($company->id),
            'selectedPermissionIds' => [],
        ]);
    }

    public function store(Request $request)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company, 403);

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'permission_ids' => 'array',
            'permission_ids.*' => 'integer|exists:permissions,id',
        ]);

        $role = $this->authService->saveRole(null, [
            'company_id' => $company->id,
            'scope' => Role::SCOPE_COMPANY,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'is_default' => $request->boolean('is_default', false),
        ], $validated['permission_ids'] ?? [], $company->id);

        ActivityLog::record('company_role.created', CompanyPortalContext::user(), $role, $company->id, [], $request);

        return response()->json([
            'success' => true,
            'message' => 'Company role created successfully.',
            'data' => $role,
        ], 201);
    }

    public function edit(Role $role)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company || (int) $role->company_id !== (int) $company->id || $role->scope !== Role::SCOPE_COMPANY, 404);

        return view('company.roles.form', [
            'role' => $role,
            'company' => $company,
            'features' => $this->authService->getMatrixFeaturesForScope('company'),
            'disabledFeatureKeys' => $this->authService->getDisabledFeatureKeysForCompany($company->id),
            'selectedPermissionIds' => $role->permissions()->pluck('permissions.id')->all(),
        ]);
    }

    public function update(Request $request, Role $role)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company || (int) $role->company_id !== (int) $company->id || $role->scope !== Role::SCOPE_COMPANY, 404);

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'permission_ids' => 'array',
            'permission_ids.*' => 'integer|exists:permissions,id',
        ]);

        $updated = $this->authService->saveRole($role, [
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'is_default' => $request->boolean('is_default', false),
        ], $validated['permission_ids'] ?? [], $company->id);

        ActivityLog::record('company_role.updated', CompanyPortalContext::user(), $updated, $company->id, [], $request);

        return response()->json([
            'success' => true,
            'message' => 'Company role updated successfully.',
            'data' => $updated,
        ]);
    }

    public function destroy(Role $role)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company || (int) $role->company_id !== (int) $company->id || $role->scope !== Role::SCOPE_COMPANY, 404);

        if ($role->is_system) {
            return back()->with('error', 'System company owner role cannot be deleted.');
        }

        $role->delete();

        return redirect()->route('company.roles.index')->with('success', 'Company role deleted successfully.');
    }
}
