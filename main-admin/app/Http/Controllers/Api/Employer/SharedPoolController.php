<?php

namespace App\Http\Controllers\Api\Employer;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Employer;
use App\Services\FeatureAuthorizationService;
use App\Services\SharedResourcePoolService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class SharedPoolController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly FeatureAuthorizationService $authService,
        private readonly SharedResourcePoolService $poolService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $this->tenantContext->company() ?? $employer->company;

        if (!$this->authService->actorCan($employer, 'shared_network_pool.access_shared_candidates', $company->id)
            && $employer->parent_employer_id !== null) {
            return response()->json(['success' => false, 'message' => 'Permission denied for shared candidate pool.'], 403);
        }

        if (!$company->access_shared_candidates || !$this->authService->isFeatureEnabledForCompany($company->id, 'shared_network_pool')) {
            return response()->json([
                'success' => false,
                'message' => 'Shared candidate pool is not enabled for this company portal.',
            ], 403);
        }

        $candidates = $this->poolService->searchSharedCandidates(
            $company,
            $request->input('q'),
            (int) $request->input('per_page', 15)
        );

        return response()->json([
            'success' => true,
            'data' => $candidates,
        ]);
    }

    public function requestReveal(Request $request, int $companyEmployeeId): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $this->tenantContext->company() ?? $employer->company;

        $validated = $request->validate([
            'job_posting_id' => 'nullable|integer',
            'message' => 'nullable|string|max:1000',
        ]);

        try {
            $revealReq = $this->poolService->requestContactReveal(
                $company,
                $employer,
                $companyEmployeeId,
                $validated['job_posting_id'] ?? null,
                $validated['message'] ?? null
            );

            ActivityLog::record('shared_pool.reveal_requested', $employer, $revealReq, $company->id, [
                'company_employee_id' => $companyEmployeeId,
            ], $request);

            return response()->json([
                'success' => true,
                'message' => 'Contact reveal request sent to candidate.',
                'data' => $revealReq,
            ], 201);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        }
    }
}
