<?php

namespace App\Http\Controllers\Api\Employer;

use App\Exceptions\QuotaExceededException;
use App\Http\Controllers\Controller;
use App\Models\ApplicationNote;
use App\Models\Employer;
use App\Models\HiringPipelineStage;
use App\Models\Interview;
use App\Models\JobPosting;
use App\Models\Resume;
use App\Models\ResumeAccessLog;
use App\Services\AtsWorkflowService;
use App\Services\FeatureAuthorizationService;
use App\Services\ResumeDocumentService;
use App\Support\QueryHelper;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AtsController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly FeatureAuthorizationService $authService,
        private readonly AtsWorkflowService $atsService,
    ) {}

    public function pipeline(Request $request): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $this->tenantContext->company() ?? $employer->company;

        if (! $this->authService->actorCan($employer, 'ats_pipeline.view', $company->id)) {
            return response()->json(['success' => false, 'message' => 'ATS access denied.'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $this->atsService->ensureDefaultPipelineForCompany($company->id),
        ]);
    }

    public function updateStages(Request $request): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $this->tenantContext->company() ?? $employer->company;

        if (! $this->authService->actorCan($employer, 'ats_pipeline.manage_stages', $company->id)) {
            return response()->json(['success' => false, 'message' => 'Permission denied to edit pipeline stages.'], 403);
        }

        $validated = $request->validate([
            'stages' => 'required|array|min:1',
            'stages.*.id' => 'required|integer|exists:hiring_pipeline_stages,id',
            'stages.*.name' => 'required|string|max:100',
            'stages.*.color' => 'nullable|string|max:30',
            'stages.*.sort_order' => 'required|integer|min:1',
        ]);

        $pipeline = $this->atsService->ensureDefaultPipelineForCompany($company->id);
        foreach ($validated['stages'] as $st) {
            $pipeline->stages()->where('id', $st['id'])->update([
                'name' => $st['name'],
                'color' => $st['color'] ?? '#4f46e5',
                'sort_order' => $st['sort_order'],
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pipeline stages updated.',
            'data' => $pipeline->fresh('stages'),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $this->tenantContext->company() ?? $employer->company;

        if (! $this->authService->actorCan($employer, 'ats_pipeline.view', $company->id)) {
            return response()->json(['success' => false, 'message' => 'ATS access denied.'], 403);
        }

        $pipeline = $this->atsService->ensureDefaultPipelineForCompany($company->id);
        $like = QueryHelper::likeOperator();

        $query = $this->atsService->scopedApplicationsQuery($company, $employer)
            ->with([
                'employee:id,fullname,email,mobile_number',
                'employeeProfile:id,headline,total_experience_years,resume_file_path,resume_file_name,public_slug',
                'jobPosting:id,title,slug,employer_id',
                'currentStage:id,slug,name,color',
                'resume:id,title,ats_score',
                'interviews' => fn ($q) => $q->latest('scheduled_at'),
                'offerLetters' => fn ($q) => $q->latest(),
            ])
            ->when($request->filled('job_posting_id'), fn ($q) => $q->where('job_posting_id', (int) $request->input('job_posting_id')))
            ->when($request->filled('stage_id'), fn ($q) => $q->where('current_stage_id', (int) $request->input('stage_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('q'), function ($q) use ($request, $like) {
                $term = '%'.trim($request->string('q')->toString()).'%';
                $q->whereHas('employee', fn ($eq) => $eq->where('fullname', $like, $term)->orWhere('email', $like, $term));
            })
            ->orderByDesc('applied_at')
            ->orderByDesc('id');

        $ownedJobs = JobPosting::where('company_id', $company->id)
            ->where('employer_id', $employer->rootEmployerId())
            ->orderByDesc('id')
            ->get(['id', 'title', 'slug']);

        return response()->json([
            'success' => true,
            'data' => $query->paginate((int) $request->input('per_page', 20)),
            'pipeline' => $pipeline,
            'jobs' => $ownedJobs,
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $this->tenantContext->company() ?? $employer->company;

        if (! $this->authService->actorCan($employer, 'ats_pipeline.view', $company->id)) {
            return response()->json(['success' => false, 'message' => 'ATS access denied.'], 403);
        }

        $app = $this->atsService->scopedApplicationsQuery($company, $employer)
            ->with([
                'employee:id,fullname,email,mobile_number',
                'employeeProfile',
                'jobPosting:id,title,slug,employer_id',
                'resume:id,title,template_slug,ats_score',
                'currentStage',
                'notes',
                'stageHistories.fromStage:id,name',
                'stageHistories.toStage:id,name',
                'interviews',
                'offerLetters',
            ])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $app,
            'resume_preview_endpoint' => "/api/employer/ats/applications/{$app->id}/resume-preview",
        ]);
    }

    public function previewResume(Request $request, int $id, ResumeDocumentService $documentService): BinaryFileResponse|JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $this->tenantContext->company() ?? $employer->company;

        if (! $this->authService->actorCan($employer, 'ats_pipeline.view', $company->id)) {
            return response()->json(['success' => false, 'message' => 'ATS access denied.'], 403);
        }

        $app = $this->atsService->scopedApplicationsQuery($company, $employer)->findOrFail($id);

        $resume = $app->resume_id
            ? Resume::query()->withoutGlobalScope('company_tenant')->find($app->resume_id)
            : Resume::query()->withoutGlobalScope('company_tenant')->where('employee_id', $app->employee_id)->where('is_uploaded_resume', true)->orderByDesc('id')->first();

        if (! $resume) {
            return response()->json(['success' => false, 'message' => 'Candidate resume unavailable for this application.'], 404);
        }

        $documentService->generateDerivatives($resume);
        $path = $documentService->resolveAbsoluteFilePath($resume->fresh(), 'preview');
        if (! $path || ! is_file($path)) {
            return response()->json(['success' => false, 'message' => 'Resume preview PDF unavailable.'], 404);
        }

        ResumeAccessLog::query()->create([
            'candidate_id' => $app->employee_id,
            'resume_id' => $resume->id,
            'tenant_id' => $company->id,
            'user_id' => $employer->id,
            'actor_type' => Employer::class,
            'action' => 'ats_resume_previewed',
            'accessed_at' => now(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $safeName = pathinfo($resume->original_filename ?: 'applicant-resume.pdf', PATHINFO_FILENAME).'.pdf';

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$safeName.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function moveStage(Request $request, int $id): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $this->tenantContext->company() ?? $employer->company;

        $app = $this->atsService->scopedApplicationsQuery($company, $employer)->findOrFail($id);

        $validated = $request->validate([
            'stage_id' => 'required|integer|exists:hiring_pipeline_stages,id',
            'remarks' => 'nullable|string|max:500',
        ]);

        $stage = HiringPipelineStage::whereHas('pipeline', fn ($q) => $q->where('company_id', $company->id))
            ->findOrFail($validated['stage_id']);

        $requiredPerm = match ($stage->slug) {
            'shortlisted' => 'ats_pipeline.shortlist',
            'hold' => 'ats_pipeline.hold',
            'rejected' => 'ats_pipeline.reject',
            default => 'ats_pipeline.view',
        };
        if (! $this->authService->actorCan($employer, $requiredPerm, $company->id)) {
            return response()->json(['success' => false, 'message' => 'Permission denied for stage: '.$stage->name], 403);
        }

        $updated = $this->atsService->moveStage($app, $stage, 'Employer', $employer->id, $validated['remarks'] ?? null);

        return response()->json([
            'success' => true,
            'message' => 'Candidate moved to '.$stage->name.'.',
            'data' => $updated,
        ]);
    }

    public function bulkMove(Request $request): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $this->tenantContext->company() ?? $employer->company;

        $validated = $request->validate([
            'application_ids' => 'required|array|min:1',
            'application_ids.*' => 'integer',
            'stage_id' => 'required|integer|exists:hiring_pipeline_stages,id',
            'remarks' => 'nullable|string|max:500',
        ]);

        $stage = HiringPipelineStage::whereHas('pipeline', fn ($q) => $q->where('company_id', $company->id))
            ->findOrFail($validated['stage_id']);

        $apps = $this->atsService->scopedApplicationsQuery($company, $employer)
            ->whereIn('id', $validated['application_ids'])
            ->get();

        foreach ($apps as $app) {
            $this->atsService->moveStage($app, $stage, 'Employer', $employer->id, $validated['remarks'] ?? 'Bulk stage update');
        }

        return response()->json([
            'success' => true,
            'message' => $apps->count().' application(s) moved to '.$stage->name.'.',
        ]);
    }

    public function addNote(Request $request, int $id): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $this->tenantContext->company() ?? $employer->company;

        if (! $this->authService->actorCan($employer, 'ats_pipeline.rate_notes', $company->id)) {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $app = $this->atsService->scopedApplicationsQuery($company, $employer)->findOrFail($id);
        $validated = $request->validate(['note' => 'required|string|max:3000']);

        $note = ApplicationNote::create([
            'job_application_id' => $app->id,
            'author_type' => 'Employer',
            'author_id' => $employer->id,
            'author_name' => $employer->fullname,
            'note' => $validated['note'],
        ]);

        return response()->json(['success' => true, 'data' => $note], 201);
    }

    public function updateRating(Request $request, int $id): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $this->tenantContext->company() ?? $employer->company;

        if (! $this->authService->actorCan($employer, 'ats_pipeline.rate_notes', $company->id)) {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $app = $this->atsService->scopedApplicationsQuery($company, $employer)->findOrFail($id);
        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'tags' => 'nullable|array',
        ]);

        $app->update([
            'rating' => $validated['rating'],
            'tags' => $validated['tags'] ?? $app->tags,
        ]);

        return response()->json(['success' => true, 'data' => $app]);
    }

    public function scheduleInterview(Request $request, int $id): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $this->tenantContext->company() ?? $employer->company;

        if (! $this->authService->actorCan($employer, 'interviews_offers.schedule', $company->id)) {
            return response()->json(['success' => false, 'message' => 'Permission denied to schedule interviews.'], 403);
        }

        $app = $this->atsService->scopedApplicationsQuery($company, $employer)->with('jobPosting')->findOrFail($id);
        $validated = $request->validate([
            'interview_type' => 'required|in:in_person,phone,video,e_hire_test',
            'scheduled_at' => 'required|date',
            'duration_minutes' => 'nullable|integer|min:10|max:480',
            'meeting_url' => 'nullable|url|max:500',
            'location_address' => 'nullable|string|max:500',
        ]);

        try {
            $interview = $this->atsService->scheduleInterview($app, $validated, 'Employer', $employer->id);

            return response()->json([
                'success' => true,
                'message' => 'Interview scheduled successfully.',
                'data' => $interview,
            ], 201);
        } catch (QuotaExceededException $e) {
            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'message' => $e->getMessage(),
            ], $e->statusCode);
        }
    }

    public function cancelInterview(Request $request, int $interviewId): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $this->tenantContext->company() ?? $employer->company;

        $interview = Interview::where('company_id', $company->id)
            ->whereHas('jobApplication.jobPosting', fn ($q) => $q->where('employer_id', $employer->rootEmployerId()))
            ->findOrFail($interviewId);

        $validated = $request->validate(['reason' => 'nullable|string|max:500']);
        $updated = $this->atsService->cancelInterview($interview, 'Employer', $employer->id, $validated['reason'] ?? null);

        return response()->json(['success' => true, 'message' => 'Interview cancelled.', 'data' => $updated]);
    }

    public function rescheduleInterview(Request $request, int $interviewId): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $this->tenantContext->company() ?? $employer->company;

        $interview = Interview::where('company_id', $company->id)
            ->whereHas('jobApplication.jobPosting', fn ($q) => $q->where('employer_id', $employer->rootEmployerId()))
            ->findOrFail($interviewId);

        $validated = $request->validate([
            'scheduled_at' => 'required|date',
            'duration_minutes' => 'nullable|integer|min:10|max:480',
            'meeting_url' => 'nullable|url|max:500',
            'location_address' => 'nullable|string|max:500',
        ]);

        try {
            $updated = $this->atsService->rescheduleInterview($interview, $validated, 'Employer', $employer->id);

            return response()->json(['success' => true, 'message' => 'Interview rescheduled.', 'data' => $updated]);
        } catch (QuotaExceededException $e) {
            return response()->json(['success' => false, 'error_code' => $e->errorCode, 'message' => $e->getMessage()], $e->statusCode);
        }
    }

    public function submitInterviewFeedback(Request $request, int $interviewId): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $this->tenantContext->company() ?? $employer->company;

        if (! $this->authService->actorCan($employer, 'interviews_offers.submit_feedback', $company->id)) {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $interview = Interview::where('company_id', $company->id)
            ->whereHas('jobApplication.jobPosting', fn ($q) => $q->where('employer_id', $employer->rootEmployerId()))
            ->with('jobApplication')
            ->findOrFail($interviewId);

        $validated = $request->validate([
            'feedback_notes' => 'required|string|max:4000',
            'feedback_rating' => 'required|integer|min:1|max:5',
            'status' => 'nullable|in:completed,cancelled,rescheduled',
        ]);

        $interview->update([
            'feedback_notes' => $validated['feedback_notes'],
            'feedback_rating' => $validated['feedback_rating'],
            'status' => $validated['status'] ?? 'completed',
        ]);

        if (($validated['status'] ?? 'completed') === 'completed' && $interview->jobApplication) {
            $this->atsService->moveStageBySlug(
                $interview->jobApplication,
                'interview_completed',
                'Employer',
                $employer->id,
                'Interview completed with feedback ('.$validated['feedback_rating'].'/5)'
            );
        }

        return response()->json(['success' => true, 'data' => $interview->fresh()]);
    }

    public function downloadInterviewIcs(Request $request, int $interviewId): Response
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $this->tenantContext->company() ?? $employer->company;

        $interview = Interview::where('company_id', $company->id)
            ->whereHas('jobApplication.jobPosting', fn ($q) => $q->where('employer_id', $employer->rootEmployerId()))
            ->findOrFail($interviewId);

        return response($this->atsService->buildIcsContent($interview), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="interview-'.$interview->id.'.ics"',
        ]);
    }

    public function createOffer(Request $request, int $id): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $this->tenantContext->company() ?? $employer->company;

        if (! $this->authService->actorCan($employer, 'interviews_offers.send_offer', $company->id)) {
            return response()->json(['success' => false, 'message' => 'Permission denied to send offers.'], 403);
        }

        $app = $this->atsService->scopedApplicationsQuery($company, $employer)->findOrFail($id);
        $validated = $request->validate([
            'offered_ctc' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|max:5',
            'joining_date' => 'nullable|date',
            'expiry_date' => 'nullable|date',
            'letter_content' => 'required|string|max:20000',
            'send_now' => 'sometimes|boolean',
        ]);

        $offer = $this->atsService->createAndSendOffer(
            $app,
            $validated,
            'Employer',
            $employer->id,
            $request->boolean('send_now', true)
        );

        return response()->json([
            'success' => true,
            'message' => 'Offer letter created and issued.',
            'data' => $offer,
        ], 201);
    }
}
