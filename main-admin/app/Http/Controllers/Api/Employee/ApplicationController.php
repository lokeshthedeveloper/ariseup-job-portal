<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ApplicationStageHistory;
use App\Models\Company;
use App\Models\CompanyEmployee;
use App\Models\Employee;
use App\Models\EmployeeProfile;
use App\Models\Interview;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\OfferLetter;
use App\Models\Resume;
use App\Models\SharedPoolRequest;
use App\Services\AtsWorkflowService;
use App\Services\DocumentExportService;
use App\Services\FeatureAuthorizationService;
use App\Services\ReferralService;
use App\Services\SharedResourcePoolService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ApplicationController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly AtsWorkflowService $atsService,
        private readonly DocumentExportService $exportService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        /** @var Employee $employee */
        $employee = $request->user();
        $profileId = $this->activeProfileId($company->id, $employee);

        $applications = JobApplication::query()
            ->withoutGlobalScope('company_tenant')
            ->where(function ($q) use ($company) {
                $q->where('company_id', $company->id)
                    ->orWhere('source_company_id', $company->id);
            })
            ->where('employee_id', $employee->id)
            ->when($profileId, fn ($q) => $q->where('employee_profile_id', $profileId))
            ->with([
                'jobPosting:id,title,slug,display_company_name,employment_type,work_mode,location_text',
                'currentStage:id,slug,name,color',
                'interviews' => fn ($q) => $q->orderByDesc('scheduled_at'),
                'offerLetters' => fn ($q) => $q->whereIn('status', ['sent', 'accepted', 'declined'])->latest(),
            ])
            ->orderByDesc('applied_at')
            ->orderByDesc('id')
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $applications,
        ]);
    }

    public function apply(Request $request, int $jobId): JsonResponse
    {
        $company = $this->tenantContext->company();
        /** @var Employee $employee */
        $employee = $request->user();
        $profileId = $this->activeProfileId($company->id, $employee);

        $canReadShared = $company->access_shared_jobs && app(FeatureAuthorizationService::class)->isFeatureEnabledForCompany($company->id, 'shared_network_pool');

        $job = JobPosting::query()
            ->withoutGlobalScope('company_tenant')
            ->active()
            ->where(function ($scope) use ($company, $canReadShared) {
                $scope->where('company_id', $company->id);
                if ($canReadShared) {
                    $scope->orWhere(function ($shared) {
                        $shared->where('visibility', 'shared_network')
                            ->whereHas('company', fn ($c) => $c->where('share_jobs_pool', true)
                                ->where('approval_status', Company::APPROVAL_APPROVED)
                                ->where('is_active', true));
                    });
                }
            })
            ->with(['screeningQuestions' => fn ($q) => $q->where('is_enabled', true)->orderBy('sort_order')])
            ->findOrFail($jobId);

        $targetCompanyId = (int) $job->company_id;

        $alreadyApplied = JobApplication::query()
            ->withoutGlobalScope('company_tenant')
            ->where('company_id', $targetCompanyId)
            ->where('job_posting_id', $job->id)
            ->where('employee_profile_id', $profileId)
            ->exists();

        if ($alreadyApplied) {
            return response()->json([
                'success' => false,
                'message' => 'You have already applied for this opening with this profile.',
            ], 422);
        }

        $validated = $request->validate([
            'resume_id' => 'nullable|integer|exists:resumes,id',
            'cover_note' => 'nullable|string|max:5000',
            'screening_answers' => 'nullable|array',
            'referral_token' => 'nullable|string|max:80',
        ]);

        if (! empty($validated['resume_id'])) {
            Resume::where('company_id', $company->id)
                ->where('employee_id', $employee->id)
                ->findOrFail($validated['resume_id']);
        }

        $answers = $validated['screening_answers'] ?? [];
        foreach ($job->screeningQuestions as $question) {
            if ($question->is_required) {
                $val = $answers[$question->question_key] ?? null;
                if ($val === null || trim((string) $val) === '') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Please answer all required screening questions: '.$question->question_text,
                        'errors' => ['screening_answers.'.$question->question_key => ['This screening question is required.']],
                    ], 422);
                }
            }
        }

        $application = DB::transaction(function () use ($company, $targetCompanyId, $job, $employee, $profileId, $validated, $answers) {
            $pipeline = $this->atsService->ensureDefaultPipelineForCompany($targetCompanyId);
            $appliedStage = $pipeline->stages->firstWhere('slug', 'applied') ?? $pipeline->stages->first();

            $app = JobApplication::create([
                'company_id' => $targetCompanyId,
                'source_company_id' => $targetCompanyId !== (int) $company->id ? $company->id : null,
                'job_posting_id' => $job->id,
                'employee_id' => $employee->id,
                'employee_profile_id' => $profileId,
                'resume_id' => $validated['resume_id'] ?? null,
                'current_stage_id' => $appliedStage?->id,
                'status' => $appliedStage?->slug ?? 'applied',
                'screening_answers' => $answers,
                'cover_note' => $validated['cover_note'] ?? null,
                'applied_at' => now(),
            ]);

            ApplicationStageHistory::create([
                'job_application_id' => $app->id,
                'from_stage_id' => null,
                'to_stage_id' => $appliedStage?->id,
                'from_status' => null,
                'to_status' => $app->status,
                'changed_by_type' => 'Employee',
                'changed_by_id' => $employee->id,
                'remarks' => 'Candidate submitted application',
                'changed_at' => now(),
            ]);

            $job->increment('applications_count');

            return $app;
        });

        app(ReferralService::class)->linkApplicationIfReferred(
            $application,
            $employee,
            $validated['referral_token'] ?? null
        );

        ActivityLog::record('job.applied', $employee, $application, $targetCompanyId, ['job_id' => $job->id, 'source_company_id' => $company->id], $request);

        return response()->json([
            'success' => true,
            'message' => 'Application submitted successfully.',
            'data' => $application->load(['jobPosting:id,title,slug,display_company_name', 'currentStage:id,slug,name,color']),
        ], 201);
    }

    public function respondInterview(Request $request, int $id): JsonResponse
    {
        $company = $this->tenantContext->company();
        /** @var Employee $employee */
        $employee = $request->user();

        $interview = Interview::where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:accepted,declined',
        ]);

        $interview->update(['status' => $validated['status']]);

        return response()->json([
            'success' => true,
            'message' => 'Interview '.$validated['status'].'.',
            'data' => $interview,
        ]);
    }

    public function downloadInterviewIcs(Request $request, int $id): Response
    {
        $company = $this->tenantContext->company();
        /** @var Employee $employee */
        $employee = $request->user();

        $interview = Interview::where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->findOrFail($id);

        return response($this->atsService->buildIcsContent($interview), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="interview-'.$interview->id.'.ics"',
        ]);
    }

    public function respondOffer(Request $request, int $id): JsonResponse
    {
        $company = $this->tenantContext->company();
        /** @var Employee $employee */
        $employee = $request->user();

        $offer = OfferLetter::where('company_id', $company->id)
            ->whereHas('jobApplication', fn ($q) => $q->where('employee_id', $employee->id))
            ->with('jobApplication')
            ->findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:accepted,declined',
        ]);

        $offer->update([
            'status' => $validated['status'],
            'responded_at' => now(),
        ]);

        if ($offer->jobApplication) {
            $nextStage = $validated['status'] === 'accepted' ? 'offer_accepted' : 'hold';
            $this->atsService->moveStageBySlug(
                $offer->jobApplication,
                $nextStage,
                'Employee',
                $employee->id,
                'Candidate '.$validated['status'].' offer letter'
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Offer response recorded.',
            'data' => $offer->fresh(),
        ]);
    }

    public function downloadOfferPdf(Request $request, int $id): Response
    {
        $company = $this->tenantContext->company();
        /** @var Employee $employee */
        $employee = $request->user();

        $offer = OfferLetter::where('company_id', $company->id)
            ->whereHas('jobApplication', fn ($q) => $q->where('employee_id', $employee->id))
            ->with(['jobApplication.jobPosting', 'jobApplication.employee'])
            ->findOrFail($id);

        $bytes = null;
        if ($offer->pdf_path) {
            if (Storage::disk('local')->exists($offer->pdf_path)) {
                $bytes = (string) Storage::disk('local')->get($offer->pdf_path);
            } elseif (Storage::disk('public')->exists($offer->pdf_path)) {
                $bytes = (string) Storage::disk('public')->get($offer->pdf_path);
            }
        }
        if ($bytes === null) {
            $bytes = $this->exportService->buildOfferPdf($offer, $offer->jobApplication);
        }

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="offer-letter-'.$offer->id.'.pdf"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function sharedRequests(Request $request): JsonResponse
    {
        /** @var Employee $employee */
        $employee = $request->user();
        $requests = SharedPoolRequest::query()
            ->where('employee_id', $employee->id)
            ->with(['requestingCompany:id,name', 'requestingEmployer:id,fullname,company_name', 'jobPosting:id,title'])
            ->latest('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $requests,
        ]);
    }

    public function respondSharedRequest(Request $request, int $id, SharedResourcePoolService $poolService): JsonResponse
    {
        /** @var Employee $employee */
        $employee = $request->user();
        $validated = $request->validate([
            'status' => 'required|in:approved,declined',
        ]);

        $updated = $poolService->respondToRequest($employee, $id, $validated['status']);

        return response()->json([
            'success' => true,
            'message' => 'Contact share preference updated.',
            'data' => $updated,
        ]);
    }

    private function activeProfileId(int $companyId, Employee $employee): int
    {
        $tokenPid = $employee->currentAccessToken()?->employee_profile_id;
        if ($tokenPid) {
            return (int) $tokenPid;
        }

        $membership = CompanyEmployee::where('company_id', $companyId)
            ->where('employee_id', $employee->id)
            ->first();

        if ($membership?->employee_profile_id) {
            return (int) $membership->employee_profile_id;
        }

        $profile = $employee->profile ?: EmployeeProfile::create([
            'employee_id' => $employee->id,
            'account_employee_id' => $employee->id,
            'company_id' => $companyId,
            'is_active' => true,
        ]);

        return (int) $profile->id;
    }
}
