<?php

namespace App\Http\Controllers\Api\Employer;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Country;
use App\Models\Department;
use App\Models\DepartmentRole;
use App\Models\Education;
use App\Models\Employer;
use App\Models\Industry;
use App\Models\JobEngagement;
use App\Models\JobPosting;
use App\Models\JobRole;
use App\Models\JobTitle;
use App\Models\Language;
use App\Models\Skill;
use App\Services\BillingAndQuotaService;
use App\Services\FeatureAuthorizationService;
use App\Services\JobPostingService;
use App\Support\QueryHelper;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JobPostingController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly FeatureAuthorizationService $authService,
        private readonly JobPostingService $jobService,
    ) {}

    public function meta(Request $request): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();

        return response()->json([
            'success' => true,
            'data' => [
                'default_company_name' => $employer->company_name ?: $employer->fullname,
                'posting_tiers' => JobPosting::POSTING_TIERS,
                'engagement_models' => JobEngagement::MODELS,
                'employment_types' => JobPosting::EMPLOYMENT_TYPES,
                'work_modes' => JobPosting::WORK_MODES,
                'salary_types' => JobPosting::SALARY_TYPES,
                'benefits_options' => JobPosting::STANDARD_BENEFITS,
                'standard_screening_questions' => JobPosting::standardScreeningTemplates(),
                'industries' => Industry::where('status', 1)->orderBy('name')->get(['id', 'name']),
                'departments' => Department::where('status', 1)->orderBy('name')->get(['id', 'name']),
                'department_roles' => DepartmentRole::where('status', 1)->orderBy('role_name')->get(['id', 'department_id', 'role_name as name']),
                'job_titles' => JobTitle::where('status', 1)->orderBy('name')->get(['id', 'industry_id', 'name']),
                'job_roles' => JobRole::where('status', 1)->orderBy('name')->get(['id', 'name']),
                'educations' => Education::where('status', 1)->orderBy('name')->get(['id', 'name']),
                'skills' => Skill::where('status', 1)->orderBy('name')->get(['id', 'name']),
                'languages' => Language::where('status', 1)->orderBy('name')->get(['id', 'name', 'code']),
                'countries' => Country::where('status', 1)->orderBy('name')->get(['id', 'name']),
            ],
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $companyId = $this->tenantContext->id() ?? $employer->company_id;

        if (! $this->authService->actorCan($employer, 'job_posting.view', $companyId)) {
            return response()->json(['success' => false, 'message' => 'Permission denied to view job postings.'], 403);
        }

        $rootEmployerId = $employer->rootEmployerId();
        $like = QueryHelper::likeOperator();

        $query = JobPosting::query()
            ->where('company_id', $companyId)
            ->where('employer_id', $rootEmployerId)
            ->with(['industry:id,name', 'department:id,name', 'city:id,name', 'state:id,name'])
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('employment_type')) {
            $query->where('employment_type', $request->string('employment_type')->toString());
        }

        if ($request->filled('q')) {
            $term = '%'.trim($request->string('q')->toString()).'%';
            $query->where(function ($sub) use ($like, $term) {
                $sub->where('title', $like, $term)
                    ->orWhere('location_text', $like, $term);
            });
        }

        return response()->json([
            'success' => true,
            'data' => $query->paginate((int) $request->input('per_page', 15)),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $this->tenantContext->company() ?? $employer->company;

        if (! $this->authService->actorCan($employer, 'job_posting.create', $company->id)) {
            return response()->json(['success' => false, 'message' => 'Permission denied to create job postings.'], 403);
        }

        $validated = $request->validate($this->jobService->validationRules());
        $isPremium = in_array($validated['posting_tier'] ?? 'free', ['paid', 'advance', 'e_hire', 'urgent'], true);
        $quota = app(BillingAndQuotaService::class)->canPostJob($company, $isPremium);
        if (! $quota['allowed']) {
            return response()->json([
                'success' => false,
                'error_code' => 'SUBSCRIPTION_QUOTA_EXCEEDED',
                'message' => $quota['reason'],
            ], 422);
        }

        $ownerEmployer = $employer->parentEmployer ?? $employer;

        $job = $this->jobService->save($validated, $company, $ownerEmployer, 'Employer', $employer->id);
        ActivityLog::record('job_posting.created', $employer, $job, $company->id, ['title' => $job->title], $request);

        return response()->json([
            'success' => true,
            'message' => 'Job posting published successfully.',
            'data' => $job,
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $companyId = $this->tenantContext->id() ?? $employer->company_id;

        if (! $this->authService->actorCan($employer, 'job_posting.view', $companyId)) {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $job = $this->findOwnedJob($companyId, $employer->rootEmployerId(), $id);

        return response()->json([
            'success' => true,
            'data' => $job,
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $this->tenantContext->company() ?? $employer->company;

        if (! $this->authService->actorCan($employer, 'job_posting.edit', $company->id)) {
            return response()->json(['success' => false, 'message' => 'Permission denied to edit job postings.'], 403);
        }

        $job = $this->findOwnedJob($company->id, $employer->rootEmployerId(), $id);
        $validated = $request->validate($this->jobService->validationRules());
        $ownerEmployer = $employer->parentEmployer ?? $employer;

        $updated = $this->jobService->save($validated, $company, $ownerEmployer, 'Employer', $employer->id, $job);
        ActivityLog::record('job_posting.updated', $employer, $updated, $company->id, ['title' => $updated->title], $request);

        return response()->json([
            'success' => true,
            'message' => 'Job posting updated successfully.',
            'data' => $updated,
        ]);
    }

    public function toggleStatus(Request $request, int $id): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $companyId = $this->tenantContext->id() ?? $employer->company_id;

        if (! $this->authService->actorCan($employer, 'job_posting.edit', $companyId)) {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $job = $this->findOwnedJob($companyId, $employer->rootEmployerId(), $id);
        $nextStatus = $request->input('status');
        if (! in_array($nextStatus, JobPosting::STATUSES, true)) {
            $nextStatus = $job->status === 'active' ? 'inactive' : 'active';
        }

        $job->update([
            'status' => $nextStatus,
            'published_at' => $nextStatus === 'active' && ! $job->published_at ? now() : $job->published_at,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Job status updated.',
            'data' => $job,
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $companyId = $this->tenantContext->id() ?? $employer->company_id;

        if (! $this->authService->actorCan($employer, 'job_posting.delete', $companyId)) {
            return response()->json(['success' => false, 'message' => 'Permission denied to delete job postings.'], 403);
        }

        $job = $this->findOwnedJob($companyId, $employer->rootEmployerId(), $id);
        $job->delete();

        return response()->json([
            'success' => true,
            'message' => 'Job posting deleted.',
        ]);
    }

    private function findOwnedJob(int $companyId, int $rootEmployerId, int $jobId): JobPosting
    {
        return JobPosting::query()
            ->where('company_id', $companyId)
            ->where('employer_id', $rootEmployerId)
            ->with(['skills:id,name', 'languages:id,name', 'screeningQuestions', 'industry:id,name', 'department:id,name'])
            ->findOrFail($jobId);
    }
}
