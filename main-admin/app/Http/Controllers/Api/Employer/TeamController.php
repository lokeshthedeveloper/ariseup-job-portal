<?php

namespace App\Http\Controllers\Api\Employer;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Employer;
use App\Models\Permission;
use App\Models\Role;
use App\Services\BillingAndQuotaService;
use App\Services\FeatureAuthorizationService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TeamController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly FeatureAuthorizationService $authService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $companyId = $this->tenantContext->id() ?? $employer->company_id;

        if ($employer->parent_employer_id !== null) {
            return response()->json([
                'success' => false,
                'message' => 'Only the primary employer account holder can manage recruiters.',
            ], 403);
        }

        $members = Employer::query()
            ->where('company_id', $companyId)
            ->where('parent_employer_id', $employer->id)
            ->orderByDesc('id')
            ->get(['id', 'fullname', 'email', 'mobile_number', 'role_label', 'permissions', 'is_active', 'created_at']);

        $availableKeys = $this->authService->getPermissionKeysForActor($employer, Role::SCOPE_EMPLOYER, $companyId);
        $availablePermissions = Permission::query()
            ->whereIn('key', $availableKeys)
            ->orderBy('key')
            ->get(['key', 'label']);

        return response()->json([
            'success' => true,
            'data' => [
                'members' => $members,
                'available_permissions' => $availablePermissions,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        /** @var Employer $owner */
        $owner = $request->user();
        $companyId = $this->tenantContext->id() ?? $owner->company_id;

        if ($owner->parent_employer_id !== null) {
            return response()->json([
                'success' => false,
                'message' => 'Only the primary employer owner can add team members.',
            ], 403);
        }

        $email = strtolower(trim($request->string('email')->toString()));
        $request->merge(['email' => $email]);

        $validated = $request->validate([
            'fullname' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('employers', 'email')->where(fn ($q) => $q->where('company_id', $companyId)->whereNull('deleted_at')),
            ],
            'mobile_number' => 'required|string|max:20',
            'password' => 'required|string|min:8',
            'role_label' => 'required|in:recruiter,hiring_manager',
            'permissions' => 'nullable|array',
            'permissions.*' => 'string|max:120',
        ]);

        $allowedPool = $this->authService->getPermissionKeysForActor($owner, Role::SCOPE_EMPLOYER, $companyId);
        $scopedPerms = array_values(array_intersect($validated['permissions'] ?? [], $allowedPool));

        $quota = app(BillingAndQuotaService::class)->canAddSubRecruiter($owner->company()->firstOrFail());
        if (!$quota['allowed']) {
            return response()->json([
                'success' => false,
                'error_code' => 'SUBSCRIPTION_QUOTA_EXCEEDED',
                'message' => $quota['reason'],
            ], 422);
        }

        $member = Employer::create([
            'company_id' => $companyId,
            'parent_employer_id' => $owner->id,
            'role_label' => $validated['role_label'],
            'permissions' => $scopedPerms,
            'fullname' => $validated['fullname'],
            'company_name' => $owner->company_name ?: $owner->fullname,
            'company_type' => $owner->company_type ?? 'company',
            'email' => $email,
            'password' => $validated['password'],
            'mobile_number' => trim($validated['mobile_number']),
            'industry_id' => $owner->industry_id,
            'country_id' => $owner->country_id,
            'state_id' => $owner->state_id,
            'city_id' => $owner->city_id,
            'terms_accepted_at' => now(),
            'is_verified' => (bool) $owner->is_verified,
            'is_active' => true,
        ]);

        ActivityLog::record('employer.team.added', $owner, $member, $companyId, [], $request);

        return response()->json([
            'success' => true,
            'message' => 'Sub-recruiter added successfully.',
            'data' => $member,
        ], 201);
    }

    public function update(Request $request, int $memberId): JsonResponse
    {
        /** @var Employer $owner */
        $owner = $request->user();
        $companyId = $this->tenantContext->id() ?? $owner->company_id;

        if ($owner->parent_employer_id !== null) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $member = Employer::where('company_id', $companyId)
            ->where('parent_employer_id', $owner->id)
            ->findOrFail($memberId);

        $validated = $request->validate([
            'fullname' => 'required|string|max:255',
            'mobile_number' => 'required|string|max:20',
            'role_label' => 'required|in:recruiter,hiring_manager',
            'permissions' => 'nullable|array',
            'permissions.*' => 'string|max:120',
            'is_active' => 'boolean',
        ]);

        $allowedPool = $this->authService->getPermissionKeysForActor($owner, Role::SCOPE_EMPLOYER, $companyId);
        $scopedPerms = array_values(array_intersect($validated['permissions'] ?? [], $allowedPool));

        $quota = app(BillingAndQuotaService::class)->canAddSubRecruiter($owner->company()->firstOrFail());
        if (!$quota['allowed']) {
            return response()->json([
                'success' => false,
                'error_code' => 'SUBSCRIPTION_QUOTA_EXCEEDED',
                'message' => $quota['reason'],
            ], 422);
        }

        $member->update([
            'fullname' => $validated['fullname'],
            'mobile_number' => trim($validated['mobile_number']),
            'role_label' => $validated['role_label'],
            'permissions' => $scopedPerms,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $member->is_active,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Team member updated successfully.',
            'data' => $member->fresh(),
        ]);
    }

    public function toggleStatus(Request $request, int $memberId): JsonResponse
    {
        /** @var Employer $owner */
        $owner = $request->user();
        $companyId = $this->tenantContext->id() ?? $owner->company_id;

        if ($owner->parent_employer_id !== null) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $member = Employer::where('company_id', $companyId)
            ->where('parent_employer_id', $owner->id)
            ->findOrFail($memberId);

        $member->update(['is_active' => !$member->is_active]);

        return response()->json([
            'success' => true,
            'message' => 'Team member status updated.',
            'data' => $member,
        ]);
    }

    public function destroy(Request $request, int $memberId): JsonResponse
    {
        /** @var Employer $owner */
        $owner = $request->user();
        $companyId = $this->tenantContext->id() ?? $owner->company_id;

        if ($owner->parent_employer_id !== null) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $member = Employer::where('company_id', $companyId)
            ->where('parent_employer_id', $owner->id)
            ->findOrFail($memberId);

        $member->delete();

        return response()->json([
            'success' => true,
            'message' => 'Team member removed.',
        ]);
    }
}
