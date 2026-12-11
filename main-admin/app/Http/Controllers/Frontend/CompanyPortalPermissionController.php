<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Services\CompanyPortalContext;
use App\Services\FeatureAuthorizationService;
use App\Support\CompanyResolver;
use Illuminate\Http\Request;

class CompanyPortalPermissionController extends Controller
{
    public function __construct(private readonly FeatureAuthorizationService $authService)
    {
    }

    public function index(Request $request)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company, 403);

        $activeTab = $request->query('role', Role::SCOPE_EMPLOYER);
        if (!in_array($activeTab, [Role::SCOPE_EMPLOYER, Role::SCOPE_REFERRAL, Role::SCOPE_EMPLOYEE], true)) {
            $activeTab = Role::SCOPE_EMPLOYER;
        }

        $this->authService->cloneDefaultRolesToCompany($company);

        $portalRole = Role::where('company_id', $company->id)
            ->where('scope', $activeTab)
            ->where('is_default', true)
            ->first()
            ?? Role::create([
                'company_id' => $company->id,
                'scope' => $activeTab,
                'name' => 'Default ' . ucfirst($activeTab) . ' Role',
                'slug' => 'default-' . $activeTab,
                'is_system' => true,
                'is_default' => true,
                'is_active' => true,
            ]);

        return view('company.portal-permissions.index', [
            'company' => $company,
            'activeTab' => $activeTab,
            'portalRole' => $portalRole,
            'features' => $this->authService->getMatrixFeaturesForScope('company'),
            'disabledFeatureKeys' => $this->authService->getDisabledFeatureKeysForCompany($company->id),
            'selectedPermissionIds' => $portalRole->permissions()->pluck('permissions.id')->all(),
        ]);
    }

    public function update(Request $request, string $scope)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company || !in_array($scope, [Role::SCOPE_EMPLOYER, Role::SCOPE_REFERRAL, Role::SCOPE_EMPLOYEE], true), 404);

        $validated = $request->validate([
            'permission_ids' => 'array',
            'permission_ids.*' => 'integer|exists:permissions,id',
        ]);

        $portalRole = Role::where('company_id', $company->id)
            ->where('scope', $scope)
            ->where('is_default', true)
            ->firstOrFail();

        $updated = $this->authService->saveRole($portalRole, [
            'name' => $portalRole->name,
            'description' => $portalRole->description,
            'is_active' => true,
            'is_default' => true,
        ], $validated['permission_ids'] ?? [], $company->id);

        app(CompanyResolver::class)->clearCacheForCompany($company);

        ActivityLog::record('company_portal_permissions.updated', CompanyPortalContext::user(), $updated, $company->id, ['scope' => $scope], $request);

        return response()->json([
            'success' => true,
            'message' => ucfirst($scope) . ' portal permissions updated successfully.',
            'data' => $updated,
        ]);
    }
}
