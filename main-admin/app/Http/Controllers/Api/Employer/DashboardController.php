<?php

namespace App\Http\Controllers\Api\Employer;

use App\Http\Controllers\Controller;
use App\Models\Employer;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext)
    {
    }

    /**
     * Get employer dashboard stats and details scoped to the active tenant.
     */
    public function __invoke(Request $request): JsonResponse
    {
        /** @var Employer $employer */
        $employer = $request->user();
        $company = $this->tenantContext->company() ?? $employer->company;
        $companyId = $company?->id ?? $employer->company_id;
        $rootEmployerId = $employer->rootEmployerId();

        $profileFields = [
            !empty($employer->fullname),
            !empty($employer->company_name),
            !empty($employer->email),
            !empty($employer->mobile_number),
            !empty($employer->logo),
            !empty($employer->industry_id),
            !empty($employer->address),
            !empty($employer->description),
            !empty($employer->website),
        ];
        $completion = (int) round((count(array_filter($profileFields)) / count($profileFields)) * 100);

        $jobsQuery = JobPosting::query()
            ->where('company_id', $companyId)
            ->where('employer_id', $rootEmployerId);

        $totalJobs = (clone $jobsQuery)->count();
        $activeJobs = (clone $jobsQuery)->where('status', 'active')->count();
        $inactiveJobs = (clone $jobsQuery)->where('status', 'inactive')->count();
        $totalViews = (int) (clone $jobsQuery)->sum('views_count');
        $totalApplications = JobApplication::where('company_id', $companyId)
            ->whereHas('jobPosting', fn ($q) => $q->where('employer_id', $rootEmployerId))
            ->count();

        $teamMembersCount = Employer::query()
            ->where('company_id', $companyId)
            ->where('parent_employer_id', $rootEmployerId)
            ->count();

        $recentJobs = (clone $jobsQuery)
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'title', 'slug', 'employment_type', 'work_mode', 'status', 'views_count', 'applications_count', 'created_at']);

        return response()->json([
            'success' => true,
            'data' => [
                'employer' => $employer->load('company'),
                'stats' => [
                    'profileCompletion' => $completion,
                    'totalJobs' => $totalJobs,
                    'activeJobs' => $activeJobs,
                    'inactiveJobs' => $inactiveJobs,
                    'totalViews' => $totalViews,
                    'applications' => $totalApplications,
                    'teamMembersCount' => $teamMembersCount,
                ],
                'recentJobs' => $recentJobs,
                'portal' => [
                    'companyName' => $company?->name,
                    'companyWebsite' => $company?->website,
                    'portalMode' => $company?->portal_mode,
                ],
            ],
        ]);
    }
}
