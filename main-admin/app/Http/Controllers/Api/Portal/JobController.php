<?php

namespace App\Http\Controllers\Api\Portal;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Employer;
use App\Models\Industry;
use App\Models\JobPosting;
use App\Services\FeatureAuthorizationService;
use App\Services\JobSearchService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JobController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly JobSearchService $searchService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        $jobs = $this->searchService->searchForPortal($company, $request);

        $jobs->getCollection()->transform(fn (JobPosting $job) => [
            'id' => $job->id,
            'is_shared_network' => (int) $job->company_id !== (int) $company->id,
            'title' => $job->title,
            'slug' => $job->slug,
            'display_company_name' => $job->display_company_name,
            'posting_tier' => $job->posting_tier,
            'employment_type' => $job->employment_type,
            'work_mode' => $job->work_mode,
            'is_featured' => $job->is_featured,
            'is_urgent' => $job->is_urgent,
            'location_text' => $job->location_text,
            'city' => $job->city?->only(['id', 'name']),
            'state' => $job->state?->only(['id', 'name']),
            'country' => $job->country?->only(['id', 'name']),
            'exp_min_years' => $job->exp_min_years,
            'exp_max_years' => $job->exp_max_years,
            'salary_type' => $job->salary_type,
            'salary_min' => $job->hide_salary ? null : $job->salary_min,
            'salary_max' => $job->hide_salary ? null : $job->salary_max,
            'currency' => $job->currency,
            'hide_salary' => $job->hide_salary,
            'vacancies' => $job->vacancies,
            'industry' => $job->industry?->only(['id', 'name']),
            'department' => $job->department?->only(['id', 'name']),
            'skills' => $job->skills->map->only(['id', 'name'])->values(),
            'employer' => $job->employer ? [
                'id' => $job->employer->id,
                'company_name' => $job->employer->company_name ?: $job->employer->fullname,
                'logo_url' => $job->employer->logo_url,
                'is_verified' => $job->employer->is_verified,
            ] : null,
            'published_at' => $job->published_at?->toIso8601String(),
        ]);

        $scopedActiveQuery = JobPosting::query()
            ->withoutGlobalScope('company_tenant')
            ->active()
            ->where(function ($scope) use ($company) {
                $scope->where('company_id', $company->id);
                if ($company->access_shared_jobs && app(FeatureAuthorizationService::class)->isFeatureEnabledForCompany($company->id, 'shared_network_pool')) {
                    $scope->orWhere(function ($shared) {
                        $shared->where('visibility', 'shared_network')
                            ->whereHas('company', fn ($c) => $c->where('share_jobs_pool', true)
                                ->where('approval_status', Company::APPROVAL_APPROVED)
                                ->where('is_active', true));
                    });
                }
            });

        $industryCounts = (clone $scopedActiveQuery)
            ->whereNotNull('industry_id')
            ->select('industry_id', DB::raw('COUNT(*) as aggregate_count'))
            ->groupBy('industry_id')
            ->pluck('aggregate_count', 'industry_id');

        $industriesFacet = Industry::where('status', 1)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Industry $industry) => [
                'id' => $industry->id,
                'name' => $industry->name,
                'active_jobs_count' => (int) ($industryCounts[$industry->id] ?? 0),
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => $jobs,
            'facets' => [
                'industries' => $industriesFacet,
                'employment_types' => JobPosting::EMPLOYMENT_TYPES,
                'work_modes' => JobPosting::WORK_MODES,
            ],
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $company = $this->tenantContext->company();

        $job = JobPosting::query()
            ->withoutGlobalScope('company_tenant')
            ->active()
            ->where(function ($scope) use ($company) {
                $scope->where('company_id', $company->id);
                if ($company->access_shared_jobs && app(FeatureAuthorizationService::class)->isFeatureEnabledForCompany($company->id, 'shared_network_pool')) {
                    $scope->orWhere(function ($shared) {
                        $shared->where('visibility', 'shared_network')
                            ->whereHas('company', fn ($c) => $c->where('share_jobs_pool', true)
                                ->where('approval_status', Company::APPROVAL_APPROVED)
                                ->where('is_active', true));
                    });
                }
            })
            ->where('slug', $slug)
            ->with([
                'employer:id,fullname,company_name,logo,website,description,is_verified',
                'industry:id,name',
                'department:id,name',
                'departmentRole:id,role_name',
                'jobRole:id,name',
                'qualification:id,name',
                'course:id,name',
                'specialization:id,name',
                'country:id,name',
                'state:id,name',
                'district:id,name',
                'city:id,name',
                'skills:id,name',
                'languages:id,name',
                'screeningQuestions' => fn ($q) => $q->where('is_enabled', true)->orderBy('sort_order'),
            ])
            ->first();

        if (! $job) {
            return response()->json([
                'success' => false,
                'message' => 'Job posting not found.',
            ], 404);
        }

        $job->increment('views_count');

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $job->id,
                'is_shared_network' => (int) $job->company_id !== (int) $company->id,
                'title' => $job->title,
                'slug' => $job->slug,
                'display_company_name' => $job->display_company_name,
                'posting_tier' => $job->posting_tier,
                'employment_type' => $job->employment_type,
                'work_mode' => $job->work_mode,
                'is_featured' => $job->is_featured,
                'is_urgent' => $job->is_urgent,
                'location_text' => $job->location_text,
                'country' => $job->country?->only(['id', 'name']),
                'state' => $job->state?->only(['id', 'name']),
                'district' => $job->district?->only(['id', 'name']),
                'city' => $job->city?->only(['id', 'name']),
                'exp_min_years' => $job->exp_min_years,
                'exp_max_years' => $job->exp_max_years,
                'salary_type' => $job->salary_type,
                'salary_min' => $job->hide_salary ? null : $job->salary_min,
                'salary_max' => $job->hide_salary ? null : $job->salary_max,
                'currency' => $job->currency,
                'hide_salary' => $job->hide_salary,
                'benefits' => $job->benefits ?? [],
                'qualification' => $job->qualification?->only(['id', 'name']),
                'course' => $job->course?->only(['id', 'name']),
                'specialization' => $job->specialization?->only(['id', 'name']),
                'gender_preference' => $job->gender_preference,
                'job_role' => $job->jobRole?->only(['id', 'name']),
                'department' => $job->department?->only(['id', 'name']),
                'department_role' => $job->departmentRole ? [
                    'id' => $job->departmentRole->id,
                    'name' => $job->departmentRole->role_name,
                ] : null,
                'industry' => $job->industry?->only(['id', 'name']),
                'skills' => $job->skills->map->only(['id', 'name'])->values(),
                'languages' => $job->languages->map->only(['id', 'name'])->values(),
                'description' => $job->description,
                'responsibilities' => $job->responsibilities,
                'eligibility' => $job->eligibility,
                'tags' => $job->tags ?? [],
                'vacancies' => $job->vacancies,
                'allow_direct_call' => $job->allow_direct_call,
                'direct_call' => $job->allow_direct_call ? [
                    'recruiter_name' => $job->recruiter_name,
                    'recruiter_phone' => $job->recruiter_phone,
                    'call_timing' => $job->call_timing,
                ] : null,
                'screening_questions' => $job->screeningQuestions->map(fn ($q) => [
                    'id' => $q->id,
                    'question_key' => $q->question_key,
                    'question_text' => $q->question_text,
                    'answer_type' => $q->answer_type,
                    'options' => $q->options,
                    'is_required' => $q->is_required,
                ])->values(),
                'employer' => $job->employer ? [
                    'id' => $job->employer->id,
                    'company_name' => $job->employer->company_name ?: $job->employer->fullname,
                    'logo_url' => $job->employer->logo_url,
                    'website' => $job->employer->website,
                    'description' => $job->employer->description,
                    'is_verified' => $job->employer->is_verified,
                ] : null,
                'views_count' => $job->views_count,
                'applications_count' => $job->applications_count,
                'published_at' => $job->published_at?->toIso8601String(),
                'expires_at' => $job->expires_at?->toIso8601String(),
            ],
        ]);
    }

    public function companies(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();

        $perPage = min(50, max(1, (int) $request->input('per_page', 18)));

        $employers = Employer::query()
            ->where('company_id', $company->id)
            ->whereNull('parent_employer_id')
            ->where('is_active', true)
            ->with(['industry:id,name', 'city:id,name', 'state:id,name'])
            ->withCount(['jobPostings as active_jobs_count' => fn ($q) => $q->active()])
            ->orderByDesc('is_verified')
            ->orderByDesc('active_jobs_count')
            ->paginate($perPage);

        $employers->getCollection()->transform(fn (Employer $emp) => [
            'id' => $emp->id,
            'company_name' => $emp->company_name ?: $emp->fullname,
            'company_type' => $emp->company_type,
            'logo_url' => $emp->logo_url,
            'website' => $emp->website,
            'description' => $emp->description,
            'industry' => $emp->industry?->only(['id', 'name']),
            'location' => trim(collect([$emp->city?->name, $emp->state?->name])->filter()->implode(', ')),
            'is_verified' => $emp->is_verified,
            'active_jobs_count' => $emp->active_jobs_count,
        ]);

        return response()->json([
            'success' => true,
            'data' => $employers,
        ]);
    }
}
