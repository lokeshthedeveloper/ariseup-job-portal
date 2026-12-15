<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Controller;
use App\Models\CompanyEmployee;
use App\Models\Employee;
use App\Models\Interview;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\Resume;
use App\Models\SavedJob;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext)
    {
    }

    /**
     * Get candidate (employee) dashboard stats and details scoped strictly to the active tenant.
     */
    public function __invoke(Request $request): JsonResponse
    {
        /** @var Employee $employee */
        $employee = $request->user();
        $company = $this->tenantContext->company();
        $token = $employee->currentAccessToken();

        $membership = CompanyEmployee::with('employeeProfile')
            ->where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->when($token?->employee_profile_id, fn ($q, $pid) => $q->where('employee_profile_id', $pid))
            ->where('status', CompanyEmployee::STATUS_ACTIVE)
            ->first();

        $profile = $membership?->employeeProfile ?? $employee->profile;
        $completion = $profile ? $profile->calculateCompletionScore() : 10;

        $profilesList = CompanyEmployee::query()
            ->with('employeeProfile:id,headline,public_slug,profile_completion_score')
            ->where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->where('status', CompanyEmployee::STATUS_ACTIVE)
            ->get()
            ->map(fn (CompanyEmployee $m) => [
                'employee_profile_id' => $m->employee_profile_id,
                'employee_code' => $m->employee_code,
                'headline' => $m->employeeProfile?->headline ?? 'Candidate Profile',
                'public_slug' => $m->public_slug ?? $m->employeeProfile?->public_slug,
            ]);

        $recommendedQuery = JobPosting::query()
            ->active()
            ->where('company_id', $company->id);

        if ($profile?->industry_id || $profile?->city_id) {
            $recommendedQuery->orderByRaw(
                'CASE WHEN industry_id = ? THEN 0 ELSE 1 END, CASE WHEN city_id = ? THEN 0 ELSE 1 END',
                [(int) ($profile->industry_id ?? 0), (int) ($profile->city_id ?? 0)]
            );
        }

        $recommendedJobs = (clone $recommendedQuery)
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->limit(5)
            ->get(['id', 'title', 'slug', 'display_company_name', 'employment_type', 'work_mode', 'location_text', 'salary_min', 'salary_max', 'currency', 'hide_salary']);

        $totalActiveJobsCount = JobPosting::query()->active()->where('company_id', $company->id)->count();

        $savedCount = SavedJob::where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->when($profile?->id, fn ($q) => $q->where(fn ($s) => $s->where('employee_profile_id', $profile->id)->orWhereNull('employee_profile_id')))
            ->count();

        $resumesCount = Resume::where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->count();

        $applicationsBase = JobApplication::where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->when($profile?->id, fn ($q) => $q->where('employee_profile_id', $profile->id));

        $applicationsCount = (clone $applicationsBase)->count();

        // Real analytics slices for candidate dashboard charts & schedule views
        $windowStart = Carbon::now()->subDays(6)->startOfDay();
        $recentApps = (clone $applicationsBase)
            ->with('currentStage:id,name,color')
            ->get(['id', 'current_stage_id', 'status', 'applied_at', 'created_at']);

        $recentSaved = SavedJob::where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->when($profile?->id, fn ($q) => $q->where(fn ($s) => $s->where('employee_profile_id', $profile->id)->orWhereNull('employee_profile_id')))
            ->where('created_at', '>=', $windowStart)
            ->get(['id', 'created_at']);

        $appsByDay = [];
        foreach ($recentApps as $appItem) {
            $dt = $appItem->applied_at ?? $appItem->created_at;
            if ($dt && $dt->gte($windowStart)) {
                $k = $dt->format('Y-m-d');
                $appsByDay[$k] = ($appsByDay[$k] ?? 0) + 1;
            }
        }
        $savedByDay = [];
        foreach ($recentSaved as $sv) {
            if ($sv->created_at) {
                $k = $sv->created_at->format('Y-m-d');
                $savedByDay[$k] = ($savedByDay[$k] ?? 0) + 1;
            }
        }

        $activityTrend = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = Carbon::now()->subDays($i);
            $k = $d->format('Y-m-d');
            $activityTrend[] = [
                'date' => $k,
                'label' => $d->format('D'),
                'applications' => $appsByDay[$k] ?? 0,
                'saved' => $savedByDay[$k] ?? 0,
            ];
        }

        $appDenom = max(1, $applicationsCount);
        $stageBreakdown = $recentApps
            ->groupBy(fn ($a) => $a->currentStage?->name ?? ucfirst((string) ($a->status ?: 'Applied')))
            ->map(function ($group, string $label) use ($applicationsCount, $appDenom) {
                $first = $group->first();
                $cnt = $group->count();

                return [
                    'label' => $label,
                    'color' => $first?->currentStage?->color ?: '#4f46e5',
                    'count' => $cnt,
                    'percentage' => $applicationsCount > 0 ? (int) round(($cnt / $appDenom) * 100) : 0,
                ];
            })
            ->values();

        $activePortalJobs = JobPosting::query()
            ->active()
            ->where('company_id', $company->id)
            ->get(['id', 'work_mode']);
        $portalJobCount = max(1, $activePortalJobs->count());
        $workModeDemand = collect(['office' => 'On-Site', 'hybrid' => 'Hybrid', 'remote' => 'Remote'])
            ->map(function (string $label, string $key) use ($activePortalJobs, $portalJobCount) {
                $cnt = $activePortalJobs->where('work_mode', $key)->count();

                return [
                    'key' => $key,
                    'label' => $label,
                    'count' => $cnt,
                    'percentage' => $activePortalJobs->count() > 0 ? (int) round(($cnt / $portalJobCount) * 100) : 0,
                ];
            })
            ->values();

        $upcomingInterviews = Interview::query()
            ->where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->whereIn('status', ['scheduled', 'rescheduled', 'accepted'])
            ->where('scheduled_at', '>=', Carbon::now()->subHours(12))
            ->with(['jobApplication.jobPosting:id,title,display_company_name'])
            ->orderBy('scheduled_at')
            ->limit(5)
            ->get()
            ->map(fn (Interview $iv) => [
                'id' => $iv->id,
                'interview_type' => $iv->interview_type,
                'scheduled_at' => $iv->scheduled_at?->toIso8601String(),
                'duration_minutes' => $iv->duration_minutes,
                'status' => $iv->status,
                'job_title' => $iv->jobApplication?->jobPosting?->title ?? 'Role',
                'company_name' => $iv->jobApplication?->jobPosting?->display_company_name ?? $company->name,
                'meeting_url' => $iv->meeting_url,
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'employee' => [
                    'id' => $employee->id,
                    'company_id' => $company->id,
                    'employee_profile_id' => $profile?->id,
                    'fullname' => $employee->fullname,
                    'email' => $employee->email,
                    'mobile_number' => $employee->mobile_number,
                    'headline' => $profile?->headline,
                    'public_slug' => $profile?->public_slug ?? $membership?->public_slug,
                    'is_public_profile' => (bool) $profile?->is_public_profile,
                    'resume_file_name' => $profile?->resume_file_name,
                    'membership' => $membership ? [
                        'id' => $membership->id,
                        'employee_code' => $membership->employee_code,
                        'approval_status' => $membership->approval_status ?? CompanyEmployee::APPROVAL_APPROVED,
                        'status' => $membership->status,
                        'joined_at' => $membership->joined_at?->toIso8601String(),
                    ] : null,
                    'company' => [
                        'id' => $company->id,
                        'name' => $company->name,
                        'logo_url' => $company->logo_url,
                        'website' => $company->website,
                        'subdomain' => $company->subdomain,
                    ],
                ],
                'stats' => [
                    'profileCompletion' => $completion,
                    'recommendedJobs' => $totalActiveJobsCount,
                    'savedJobs' => $savedCount,
                    'resumesCount' => $resumesCount,
                    'applications' => $applicationsCount,
                    'activeProfilesOnPortal' => $profilesList->count(),
                ],
                'analytics' => [
                    'activityTrend' => $activityTrend,
                    'stageBreakdown' => $stageBreakdown,
                    'upcomingInterviews' => $upcomingInterviews,
                    'workModeDemand' => $workModeDemand,
                ],
                'recommendedJobsList' => $recommendedJobs,
                'availableProfiles' => $profilesList,
                'allowMultipleProfiles' => (bool) $company->allow_multiple_profiles_per_contact,
                'portal' => [
                    'companyName' => $company->name,
                    'companyWebsite' => $company->website,
                    'portalMode' => $company->portal_mode,
                ],
            ],
        ]);
    }
}
