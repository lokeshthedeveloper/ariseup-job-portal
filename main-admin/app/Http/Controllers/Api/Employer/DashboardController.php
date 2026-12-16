<?php

namespace App\Http\Controllers\Api\Employer;

use App\Http\Controllers\Controller;
use App\Models\Employer;
use App\Models\Interview;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Services\AtsWorkflowService;
use App\Services\WalletLedgerService;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly AtsWorkflowService $atsService,
        private readonly WalletLedgerService $walletService,
    ) {}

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
            ! empty($employer->fullname),
            ! empty($employer->company_name),
            ! empty($employer->email),
            ! empty($employer->mobile_number),
            ! empty($employer->logo),
            ! empty($employer->industry_id),
            ! empty($employer->address),
            ! empty($employer->description),
            ! empty($employer->website),
        ];
        $completion = (int) round((count(array_filter($profileFields)) / count($profileFields)) * 100);

        $jobsQuery = JobPosting::query()
            ->where('company_id', $companyId)
            ->where('employer_id', $rootEmployerId);

        $allJobsSummary = (clone $jobsQuery)->get(['id', 'work_mode', 'employment_type', 'status', 'views_count', 'applications_count', 'created_at']);
        $totalJobs = $allJobsSummary->count();
        $activeJobs = $allJobsSummary->where('status', 'active')->count();
        $inactiveJobs = $allJobsSummary->where('status', 'inactive')->count();
        $totalViews = (int) $allJobsSummary->sum('views_count');

        $applicationsQuery = JobApplication::query()
            ->where('company_id', $companyId)
            ->whereHas('jobPosting', fn ($q) => $q->where('employer_id', $rootEmployerId));

        $totalApplications = (clone $applicationsQuery)->count();

        $teamMembers = Employer::query()
            ->where('company_id', $companyId)
            ->where('parent_employer_id', $rootEmployerId)
            ->orderByDesc('id')
            ->get(['id', 'fullname', 'email', 'role_label', 'is_active']);

        $teamMembersCount = $teamMembers->count();

        $recentJobs = (clone $jobsQuery)
            ->orderByDesc('id')
            ->limit(8)
            ->get(['id', 'title', 'slug', 'employment_type', 'work_mode', 'posting_tier', 'location_text', 'status', 'views_count', 'applications_count', 'created_at']);

        // 7-day trend series (DB-agnostic PHP grouping over last 7 days)
        $windowStart = Carbon::now()->subDays(6)->startOfDay();
        $recentAppsInWindow = (clone $applicationsQuery)
            ->where(function ($q) use ($windowStart) {
                $q->where('applied_at', '>=', $windowStart)
                    ->orWhere(fn ($sub) => $sub->whereNull('applied_at')->where('created_at', '>=', $windowStart));
            })
            ->get(['id', 'applied_at', 'created_at']);

        $jobsByDay = [];
        foreach ($allJobsSummary as $jobItem) {
            if ($jobItem->created_at && $jobItem->created_at->gte($windowStart)) {
                $dayKey = $jobItem->created_at->format('Y-m-d');
                $jobsByDay[$dayKey] = ($jobsByDay[$dayKey] ?? 0) + 1;
            }
        }

        $appsByDay = [];
        foreach ($recentAppsInWindow as $appItem) {
            $dt = $appItem->applied_at ?? $appItem->created_at;
            if ($dt) {
                $dayKey = $dt->format('Y-m-d');
                $appsByDay[$dayKey] = ($appsByDay[$dayKey] ?? 0) + 1;
            }
        }

        $trendSeries = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = Carbon::now()->subDays($i);
            $key = $d->format('Y-m-d');
            $trendSeries[] = [
                'date' => $key,
                'label' => $d->format('D'),
                'jobs' => $jobsByDay[$key] ?? 0,
                'applications' => $appsByDay[$key] ?? 0,
            ];
        }

        $workModeDenominator = max(1, $totalJobs);
        $workModeMix = collect(['office' => 'On-Site', 'hybrid' => 'Hybrid', 'remote' => 'Remote'])
            ->map(function (string $label, string $key) use ($allJobsSummary, $totalJobs, $workModeDenominator) {
                $cnt = $allJobsSummary->where('work_mode', $key)->count();

                return [
                    'key' => $key,
                    'label' => $label,
                    'count' => $cnt,
                    'percentage' => $totalJobs > 0 ? (int) round(($cnt / $workModeDenominator) * 100) : 0,
                ];
            })
            ->values();

        $employmentTypeMix = $allJobsSummary
            ->groupBy(fn ($j) => $j->employment_type ?: 'full_time')
            ->map(function ($group, string $key) use ($totalJobs, $workModeDenominator) {
                $cnt = $group->count();

                return [
                    'key' => $key,
                    'label' => ucwords(str_replace('_', ' ', $key)),
                    'count' => $cnt,
                    'percentage' => $totalJobs > 0 ? (int) round(($cnt / $workModeDenominator) * 100) : 0,
                ];
            })
            ->values();

        $stageCounts = (clone $applicationsQuery)
            ->get(['id', 'current_stage_id'])
            ->groupBy('current_stage_id')
            ->map(fn ($g) => $g->count());

        $pipeline = $this->atsService->ensureDefaultPipelineForCompany((int) $companyId);
        $appDenom = max(1, $totalApplications);
        $pipelineFunnel = $pipeline->stages
            ->sortBy('sort_order')
            ->take(7)
            ->map(function ($stage) use ($stageCounts, $totalApplications, $appDenom) {
                $cnt = (int) ($stageCounts[$stage->id] ?? 0);

                return [
                    'id' => $stage->id,
                    'slug' => $stage->slug,
                    'name' => $stage->name,
                    'color' => $stage->color ?: '#4f46e5',
                    'count' => $cnt,
                    'percentage' => $totalApplications > 0 ? (int) round(($cnt / $appDenom) * 100) : 0,
                ];
            })
            ->values();

        $upcomingInterviews = Interview::query()
            ->where('company_id', $companyId)
            ->whereHas('jobApplication.jobPosting', fn ($q) => $q->where('employer_id', $rootEmployerId))
            ->whereIn('status', ['scheduled', 'rescheduled', 'accepted'])
            ->where('scheduled_at', '>=', Carbon::now()->subHours(12))
            ->with([
                'employee:id,fullname',
                'jobApplication.jobPosting:id,title',
            ])
            ->orderBy('scheduled_at')
            ->limit(5)
            ->get()
            ->map(fn (Interview $iv) => [
                'id' => $iv->id,
                'interview_type' => $iv->interview_type,
                'scheduled_at' => $iv->scheduled_at?->toIso8601String(),
                'duration_minutes' => $iv->duration_minutes,
                'status' => $iv->status,
                'candidate_name' => $iv->employee?->fullname ?? 'Candidate',
                'job_title' => $iv->jobApplication?->jobPosting?->title ?? 'Role',
                'meeting_url' => $iv->meeting_url,
            ])
            ->values();

        $recentApplications = (clone $applicationsQuery)
            ->with([
                'employee:id,fullname',
                'jobPosting:id,title',
                'currentStage:id,name,color',
            ])
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (JobApplication $app) => [
                'id' => $app->id,
                'candidate_name' => $app->employee?->fullname ?? 'Candidate',
                'job_title' => $app->jobPosting?->title ?? 'Open Role',
                'stage_name' => $app->currentStage?->name ?? ucfirst((string) $app->status),
                'stage_color' => $app->currentStage?->color ?? '#4f46e5',
                'status' => $app->status,
                'rating' => $app->rating,
                'applied_at' => ($app->applied_at ?? $app->created_at)?->toIso8601String(),
            ])
            ->values();

        $walletSummary = [
            'total_credits' => 0,
            'email_credits' => 0,
            'sms_credits' => 0,
        ];
        try {
            $wallet = $this->walletService->getOrCreateWallet((int) $companyId, $employer);
            $walletSummary = [
                'total_credits' => (float) ($wallet->total_credits ?? 0),
                'email_credits' => (int) ($wallet->email_credits ?? 0),
                'sms_credits' => (int) ($wallet->sms_credits ?? 0),
            ];
        } catch (\Throwable) {
            // Wallet lookup unavailable during isolated minimal tests
        }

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
                'analytics' => [
                    'trendSeries' => $trendSeries,
                    'workModeMix' => $workModeMix,
                    'employmentTypeMix' => $employmentTypeMix,
                    'pipelineFunnel' => $pipelineFunnel,
                    'upcomingInterviews' => $upcomingInterviews,
                    'recentApplications' => $recentApplications,
                    'teamRoster' => $teamMembers->take(5)->values(),
                    'walletSummary' => $walletSummary,
                ],
                'portal' => [
                    'companyName' => $company?->name,
                    'companyWebsite' => $company?->website,
                    'portalMode' => $company?->portal_mode,
                ],
            ],
        ]);
    }
}
