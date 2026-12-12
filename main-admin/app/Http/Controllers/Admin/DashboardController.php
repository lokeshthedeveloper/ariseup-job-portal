<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Employer;
use App\Models\JobApplication;
use App\Models\JobEngagement;
use App\Models\JobPosting;
use App\Models\Referral;
use App\Models\ReferralCampaign;
use App\Models\ReferralPartner;
use App\Models\ResumeUnlock;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $now = now();
        $monthStart = $now->copy()->startOfMonth();

        $range = (string) $request->query('range', '30d');
        if (! in_array($range, ['7d', '30d', '90d', 'all', 'custom'], true)) {
            $range = '30d';
        }

        $periodStart = null;
        $periodEnd = $now->copy()->endOfDay();
        $prevStart = null;
        $prevEnd = null;

        if ($range === 'custom' && $request->filled('start_date') && $request->filled('end_date')) {
            $periodStart = Carbon::parse((string) $request->query('start_date'))->startOfDay();
            $periodEnd = Carbon::parse((string) $request->query('end_date'))->endOfDay();
            if ($periodStart->gt($periodEnd)) {
                [$periodStart, $periodEnd] = [$periodEnd->copy()->startOfDay(), $periodStart->copy()->endOfDay()];
            }
            $days = max(1, $periodStart->diffInDays($periodEnd) + 1);
            $prevEnd = $periodStart->copy()->subSecond();
            $prevStart = $prevEnd->copy()->subDays($days - 1)->startOfDay();
        } elseif ($range !== 'all') {
            $days = match ($range) {
                '7d' => 7,
                '90d' => 90,
                default => 30,
            };
            $periodStart = $now->copy()->subDays($days - 1)->startOfDay();
            $prevEnd = $periodStart->copy()->subSecond();
            $prevStart = $prevEnd->copy()->subDays($days - 1)->startOfDay();
        }

        $computeDelta = static function (float|int $current, float|int $previous): ?float {
            if ((float) $previous <= 0.0) {
                return null;
            }

            return round((((float) $current - (float) $previous) / (float) $previous) * 100, 1);
        };

        $companiesInPeriod = Company::when($periodStart, fn ($q) => $q->whereBetween('created_at', [$periodStart, $periodEnd]))->count();
        $companiesPrev = $prevStart ? Company::whereBetween('created_at', [$prevStart, $prevEnd])->count() : 0;

        $revenueInPeriod = (float) Transaction::where('status', Transaction::STATUS_PAID)
            ->when($periodStart, fn ($q) => $q->whereBetween('paid_at', [$periodStart, $periodEnd]))
            ->sum('total_amount');
        $revenuePrev = $prevStart
            ? (float) Transaction::where('status', Transaction::STATUS_PAID)->whereBetween('paid_at', [$prevStart, $prevEnd])->sum('total_amount')
            : 0.0;

        $appsInPeriod = JobApplication::when($periodStart, fn ($q) => $q->whereBetween('created_at', [$periodStart, $periodEnd]))->count();
        $appsPrev = $prevStart ? JobApplication::whereBetween('created_at', [$prevStart, $prevEnd])->count() : 0;

        $metrics = [
            'total_companies' => Company::count(),
            'approved_companies' => Company::where('approval_status', Company::APPROVAL_APPROVED)->count(),
            'pending_companies' => Company::where('approval_status', Company::APPROVAL_PENDING)->count(),
            'suspended_companies' => Company::where('approval_status', Company::APPROVAL_SUSPENDED)->count(),
            'rejected_companies' => Company::where('approval_status', Company::APPROVAL_REJECTED)->count(),
            'total_employers' => Employer::count(),
            'total_employees' => Employee::count(),
            'total_jobs' => JobPosting::count(),
            'active_jobs' => JobPosting::where('status', 'active')->count(),
            'total_applications' => JobApplication::count(),
            'total_referrals' => Referral::count(),
            'total_partners' => ReferralPartner::count(),
            'revenue_mtd' => (float) Transaction::where('status', Transaction::STATUS_PAID)
                ->where('paid_at', '>=', $monthStart)
                ->sum('total_amount'),
            'revenue_total' => (float) Transaction::where('status', Transaction::STATUS_PAID)
                ->sum('total_amount'),
            'revenue_period' => $revenueInPeriod,
            'companies_period' => $companiesInPeriod,
            'applications_period' => $appsInPeriod,
            'companies_delta_pct' => $prevStart ? $computeDelta($companiesInPeriod, $companiesPrev) : null,
            'revenue_delta_pct' => $prevStart ? $computeDelta($revenueInPeriod, $revenuePrev) : null,
            'applications_delta_pct' => $prevStart ? $computeDelta($appsInPeriod, $appsPrev) : null,
            'wallet_resume_credits' => (float) Wallet::sum('total_credits'),
            'resume_unlocks_total' => ResumeUnlock::count(),
            'active_engagements' => JobEngagement::where('status', 'active')->count(),
            'active_referral_campaigns' => ReferralCampaign::where('status', 'active')->count(),
        ];

        $chartData = $this->buildChartData($range, $now);

        $recentCompanies = Company::with('subscriptionPlan:id,name')
            ->latest('id')
            ->take(8)
            ->get();

        $pendingCompaniesList = Company::where('approval_status', Company::APPROVAL_PENDING)
            ->latest('id')
            ->take(5)
            ->get();

        $recentTransactions = Transaction::with('company:id,name')
            ->latest('id')
            ->take(6)
            ->get();

        $recentLogs = ActivityLog::with('company:id,name')
            ->latest('id')
            ->take(8)
            ->get();

        return view('admin.dashboard', compact(
            'metrics',
            'chartData',
            'range',
            'periodStart',
            'periodEnd',
            'recentCompanies',
            'pendingCompaniesList',
            'recentTransactions',
            'recentLogs'
        ));
    }

    /**
     * Build genuine database-backed time-series data for dashboard charts.
     *
     * @return array<string, mixed>
     */
    private function buildChartData(string $range, Carbon $now): array
    {
        $labels = [];
        $revenueSeries = [];
        $companiesSeries = [];
        $applicationsSeries = [];

        if ($range === '7d') {
            for ($i = 6; $i >= 0; $i--) {
                $dayStart = $now->copy()->subDays($i)->startOfDay();
                $dayEnd = $dayStart->copy()->endOfDay();
                $labels[] = $dayStart->format('d M');
                $revenueSeries[] = round((float) Transaction::where('status', Transaction::STATUS_PAID)
                    ->whereBetween('paid_at', [$dayStart, $dayEnd])
                    ->sum('total_amount'), 2);
                $companiesSeries[] = Company::whereBetween('created_at', [$dayStart, $dayEnd])->count();
                $applicationsSeries[] = JobApplication::whereBetween('created_at', [$dayStart, $dayEnd])->count();
            }
        } else {
            $months = $range === '90d' ? 3 : 6;
            for ($i = $months - 1; $i >= 0; $i--) {
                $mStart = $now->copy()->subMonths($i)->startOfMonth();
                $mEnd = $mStart->copy()->endOfMonth();
                $labels[] = $mStart->format('M Y');
                $revenueSeries[] = round((float) Transaction::where('status', Transaction::STATUS_PAID)
                    ->whereBetween('paid_at', [$mStart, $mEnd])
                    ->sum('total_amount'), 2);
                $companiesSeries[] = Company::whereBetween('created_at', [$mStart, $mEnd])->count();
                $applicationsSeries[] = JobApplication::whereBetween('created_at', [$mStart, $mEnd])->count();
            }
        }

        return [
            'labels' => $labels,
            'revenue' => $revenueSeries,
            'companies' => $companiesSeries,
            'applications' => $applicationsSeries,
        ];
    }

    public function exportCsv()
    {
        $filename = 'platform-summary-'.now()->format('Y-m-d').'.csv';
        $companies = Company::with('subscriptionPlan:id,name')
            ->withCount(['employers', 'jobPostings', 'employeeMemberships'])
            ->orderByDesc('id')
            ->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = static function () use ($companies) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Company ID', 'Company Name', 'Subdomain', 'Status', 'Plan', 'Employers', 'Jobs', 'Candidates', 'Created At']);
            foreach ($companies as $company) {
                fputcsv($out, [
                    $company->id,
                    $company->name,
                    $company->subdomain ?: 'N/A',
                    $company->approval_status,
                    $company->subscriptionPlan?->name ?: 'Unassigned',
                    $company->employers_count,
                    $company->job_postings_count,
                    $company->employee_memberships_count,
                    $company->created_at?->toDateTimeString(),
                ]);
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }
}
