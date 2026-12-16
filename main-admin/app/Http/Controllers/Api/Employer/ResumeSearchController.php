<?php

namespace App\Http\Controllers\Api\Employer;

use App\Exceptions\QuotaExceededException;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CompanyEmployee;
use App\Models\Employer;
use App\Models\Resume;
use App\Models\ResumeAccessLog;
use App\Models\ResumeAccessPermission;
use App\Models\ResumeUnlock;
use App\Services\FeatureAuthorizationService;
use App\Services\ResumeDocumentService;
use App\Services\ResumeSearchAndUnlockService;
use App\Services\ResumeSharingService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ResumeSearchController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly FeatureAuthorizationService $authService,
        private readonly ResumeSearchAndUnlockService $searchService,
    ) {}

    public function internalSearch(Request $request): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $this->tenantContext->company() ?? $employer->company;

        if ($employer->parent_employer_id !== null
            && ! $this->authService->actorCan($employer, 'employee_management.view', $company->id)
            && ! $this->authService->actorCan($employer, 'ats_pipeline.view', $company->id)
        ) {
            return response()->json(['success' => false, 'message' => 'Permission denied for candidate search.'], 403);
        }

        try {
            $results = $this->searchService->searchInternal(
                $company,
                $employer,
                $request->only(['q', 'min_exp', 'city_id', 'job_posting_id']),
                (int) $request->input('per_page', 15)
            );

            return response()->json(['success' => true, 'data' => $results]);
        } catch (QuotaExceededException $e) {
            return response()->json(['success' => false, 'error_code' => $e->errorCode, 'message' => $e->getMessage()], $e->statusCode);
        }
    }

    public function networkSearch(Request $request): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $this->tenantContext->company() ?? $employer->company;

        if ($employer->parent_employer_id !== null
            && ! $this->authService->actorCan($employer, 'shared_network_pool.access_shared_candidates', $company->id)
        ) {
            return response()->json(['success' => false, 'message' => 'Permission denied for Talent Network Search.'], 403);
        }

        try {
            $results = $this->searchService->searchTalentNetwork(
                $company,
                $employer,
                $request->only(['q', 'min_exp', 'city_id', 'job_posting_id']),
                (int) $request->input('per_page', 15)
            );

            return response()->json(['success' => true, 'data' => $results]);
        } catch (QuotaExceededException $e) {
            return response()->json(['success' => false, 'error_code' => $e->errorCode, 'message' => $e->getMessage()], $e->statusCode);
        }
    }

    public function unlock(Request $request, int $companyEmployeeId): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $this->tenantContext->company() ?? $employer->company;

        $validated = $request->validate([
            'job_posting_id' => 'nullable|integer',
        ]);

        try {
            $result = $this->searchService->unlockResume(
                $company,
                $employer,
                $companyEmployeeId,
                $validated['job_posting_id'] ?? null
            );

            ActivityLog::record('employer.resume.unlocked', $employer, $result['unlock'], $company->id, [
                'company_employee_id' => $companyEmployeeId,
                'already_unlocked' => $result['already_unlocked'],
                'credits_charged' => $result['credits_charged'],
            ], $request);

            return response()->json([
                'success' => true,
                'already_unlocked' => $result['already_unlocked'],
                'credits_charged' => $result['credits_charged'],
                'data' => $result['candidate'],
            ]);
        } catch (QuotaExceededException $e) {
            return response()->json(['success' => false, 'error_code' => $e->errorCode, 'message' => $e->getMessage()], $e->statusCode);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function revealAction(Request $request, int $companyEmployeeId): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $this->tenantContext->company() ?? $employer->company;

        $validated = $request->validate([
            'action' => 'required|in:view_email,view_mobile,download_resume',
            'job_posting_id' => 'nullable|integer',
        ]);

        try {
            $result = $this->searchService->performPostUnlockAction(
                $company,
                $employer,
                $companyEmployeeId,
                $validated['action'],
                $validated['job_posting_id'] ?? null
            );

            return response()->json([
                'success' => true,
                'already_unlocked' => $result['already_unlocked'],
                'credits_charged' => $result['credits_charged'],
                'data' => $result['candidate'],
            ]);
        } catch (QuotaExceededException $e) {
            return response()->json(['success' => false, 'error_code' => $e->errorCode, 'message' => $e->getMessage()], $e->statusCode);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function communicate(Request $request, int $companyEmployeeId): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $this->tenantContext->company() ?? $employer->company;

        $validated = $request->validate([
            'channel' => 'required|in:email,sms',
            'subject' => 'nullable|string|max:200',
            'message' => 'required|string|max:2000',
            'idempotency_key' => 'nullable|string|max:120',
        ]);

        try {
            $result = $this->searchService->sendCommunication(
                $company,
                $employer,
                $companyEmployeeId,
                $validated['channel'],
                $validated['message'],
                $validated['subject'] ?? null,
                $validated['idempotency_key'] ?? null
            );

            ActivityLog::record('employer.candidate.communicated', $employer, $company, $company->id, [
                'channel' => $validated['channel'],
                'company_employee_id' => $companyEmployeeId,
            ], $request);

            return response()->json([
                'success' => true,
                'message' => ucfirst($validated['channel']).' dispatched and communication credit deducted.',
                'data' => $result,
            ]);
        } catch (QuotaExceededException $e) {
            return response()->json(['success' => false, 'error_code' => $e->errorCode, 'message' => $e->getMessage()], $e->statusCode);
        }
    }

    public function previewCandidateResume(
        Request $request,
        int $companyEmployeeId,
        ResumeDocumentService $documentService,
        ResumeSharingService $sharingService
    ): BinaryFileResponse|JsonResponse {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $this->tenantContext->company() ?? $employer->company;

        $membership = CompanyEmployee::query()->findOrFail($companyEmployeeId);
        $isInternal = (int) $membership->company_id === (int) $company->id;
        $hasUnlock = ResumeUnlock::query()
            ->where('consumer_company_id', $company->id)
            ->where('company_employee_id', $companyEmployeeId)
            ->exists();

        if (! $isInternal && ! $hasUnlock) {
            $perm = ResumeAccessPermission::query()
                ->where('requesting_tenant_id', $company->id)
                ->where('candidate_id', $membership->employee_id)
                ->orderByDesc('id')
                ->first();

            if ($perm) {
                $res = $sharingService->resolveAuthorizedResumeFile($company, $employer, $perm->id, 'preview', $request);
                if (! $res['authorized']) {
                    return response()->json([
                        'success' => false,
                        'error_code' => $res['error_code'] ?? 'ACCESS_DENIED',
                        'message' => $res['message'] ?? 'You do not have permission to view this resume.',
                    ], (int) ($res['status_code'] ?? 403));
                }

                return response()->file($res['path'], [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="'.$res['filename'].'"',
                    'Cache-Control' => 'private, no-store, max-age=0',
                    'X-Content-Type-Options' => 'nosniff',
                ]);
            }

            return response()->json([
                'success' => false,
                'error_code' => 'ACCESS_NOT_GRANTED',
                'message' => 'You do not have permission to view this resume.',
            ], 403);
        }

        if ($employer->parent_employer_id !== null
            && ! $this->authService->actorCan($employer, 'employee_management.view_resumes', $company->id)
            && ! $this->authService->actorCan($employer, 'employee_management.view', $company->id)
        ) {
            return response()->json(['success' => false, 'message' => 'Permission denied to preview candidate resume.'], 403);
        }

        $resume = Resume::query()
            ->withoutGlobalScope('company_tenant')
            ->where('employee_id', $membership->employee_id)
            ->where('is_uploaded_resume', true)
            ->orderByDesc('id')
            ->first();

        if (! $resume) {
            return response()->json(['success' => false, 'message' => 'No uploaded resume found for this candidate.'], 404);
        }

        $documentService->generateDerivatives($resume);
        $path = $documentService->resolveAbsoluteFilePath($resume->fresh(), 'preview');
        if (! $path || ! is_file($path)) {
            return response()->json(['success' => false, 'message' => 'Resume preview binary not found.'], 404);
        }

        ResumeAccessLog::query()->create([
            'candidate_id' => $membership->employee_id,
            'resume_id' => $resume->id,
            'tenant_id' => $company->id,
            'user_id' => $employer->id,
            'actor_type' => Employer::class,
            'action' => 'internal_resume_previewed',
            'accessed_at' => now(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $safeName = pathinfo($resume->original_filename ?: 'resume.pdf', PATHINFO_FILENAME).'.pdf';

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$safeName.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
