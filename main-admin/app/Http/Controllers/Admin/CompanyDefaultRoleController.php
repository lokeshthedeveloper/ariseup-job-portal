<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\Role;
use App\Services\FeatureAuthorizationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CompanyDefaultRoleController extends Controller
{
    public function __construct(private readonly FeatureAuthorizationService $authService)
    {
    }

    public function index()
    {
        $roles = Role::query()
            ->whereNull('company_id')
            ->where('scope', Role::SCOPE_COMPANY_DEFAULT)
            ->withCount('permissions')
            ->orderBy('target_scope')
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();

        return view('admin.company-default-roles.index', compact('roles'));
    }

    public function create()
    {
        return view('admin.company-default-roles.form', [
            'role' => null,
            'features' => $this->authService->getMatrixFeaturesForScope('company'),
            'selectedPermissionIds' => [],
            'targetScopes' => $this->targetScopes(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'target_scope' => 'required|in:company,employer,referral,employee',
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'permission_ids' => 'array',
            'permission_ids.*' => 'integer|exists:permissions,id',
        ]);

        $role = $this->authService->saveRole(null, [
            'company_id' => null,
            'scope' => Role::SCOPE_COMPANY_DEFAULT,
            'target_scope' => $validated['target_scope'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'is_default' => $request->boolean('is_default', false),
        ], $validated['permission_ids'] ?? []);

        ActivityLog::record('company_default_role.created', Auth::guard('admin')->user(), $role, null, [], $request);

        return response()->json([
            'success' => true,
            'message' => 'Company default role template created.',
            'data' => $role,
        ], 201);
    }

    public function edit(Role $companyDefaultRole)
    {
        abort_if($companyDefaultRole->company_id !== null || $companyDefaultRole->scope !== Role::SCOPE_COMPANY_DEFAULT, 404);

        return view('admin.company-default-roles.form', [
            'role' => $companyDefaultRole,
            'features' => $this->authService->getMatrixFeaturesForScope('company'),
            'selectedPermissionIds' => $companyDefaultRole->permissions()->pluck('permissions.id')->all(),
            'targetScopes' => $this->targetScopes(),
        ]);
    }

    public function update(Request $request, Role $companyDefaultRole)
    {
        abort_if($companyDefaultRole->company_id !== null || $companyDefaultRole->scope !== Role::SCOPE_COMPANY_DEFAULT, 404);

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'target_scope' => 'required|in:company,employer,referral,employee',
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'permission_ids' => 'array',
            'permission_ids.*' => 'integer|exists:permissions,id',
        ]);

        $updated = $this->authService->saveRole($companyDefaultRole, [
            'target_scope' => $validated['target_scope'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'is_default' => $request->boolean('is_default', false),
        ], $validated['permission_ids'] ?? []);

        ActivityLog::record('company_default_role.updated', Auth::guard('admin')->user(), $updated, null, [], $request);

        return response()->json([
            'success' => true,
            'message' => 'Company default role template updated.',
            'data' => $updated,
        ]);
    }

    public function syncTenants(Request $request)
    {
        $overwrite = $request->boolean('overwrite');
        $companies = Company::where('is_active', true)->get();
        $synced = 0;

        foreach ($companies as $company) {
            $synced += $this->authService->cloneDefaultRolesToCompany($company, $overwrite);
        }

        ActivityLog::record('company_default_role.synced_all', Auth::guard('admin')->user(), null, null, ['count' => $synced], $request);

        return back()->with('success', "Synced {$synced} role template(s) across active companies.");
    }

    public function destroy(Role $companyDefaultRole)
    {
        abort_if($companyDefaultRole->company_id !== null || $companyDefaultRole->scope !== Role::SCOPE_COMPANY_DEFAULT, 404);

        if ($companyDefaultRole->is_system) {
            return back()->with('error', 'System default role templates cannot be deleted.');
        }

        $companyDefaultRole->delete();

        return redirect()->route('admin.company-default-roles.index')->with('success', 'Default role template deleted.');
    }

    private function targetScopes(): array
    {
        return [
            ['value' => Role::SCOPE_COMPANY, 'label' => 'Company Staff Role'],
            ['value' => Role::SCOPE_EMPLOYER, 'label' => 'Tenant Employer Portal Role'],
            ['value' => Role::SCOPE_REFERRAL, 'label' => 'Tenant Referral Partner Role'],
            ['value' => Role::SCOPE_EMPLOYEE, 'label' => 'Tenant Employee / Candidate Role'],
        ];
    }
}
