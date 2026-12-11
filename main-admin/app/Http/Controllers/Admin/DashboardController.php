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

class DashboardController extends Controller
{
    public function index()
    {
        $now = now();
        $monthStart = $now->copy()->startOfMonth();

        $metrics = [
            'total_companies' => Company::count(),
            'approved_companies' => Company::where('approval_status', Company::APPROVAL_APPROVED)->count(),
            'pending_companies' => Company::where('approval_status', Company::APPROVAL_PENDING)->count(),
            'suspended_companies' => Company::where('approval_status', Company::APPROVAL_SUSPENDED)->count(),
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
            'wallet_resume_credits' => (float) Wallet::sum('total_credits'),
            'resume_unlocks_total' => ResumeUnlock::count(),
            'active_engagements' => JobEngagement::where('status', 'active')->count(),
            'active_referral_campaigns' => ReferralCampaign::where('status', 'active')->count(),
        ];

        $recentCompanies = Company::with('subscriptionPlan:id,name')
            ->latest('id')
            ->take(8)
            ->get();

        $recentTransactions = Transaction::with('company:id,name')
            ->latest('id')
            ->take(6)
            ->get();

        $recentLogs = ActivityLog::with('company:id,name')
            ->latest('id')
            ->take(8)
            ->get();

        return view('admin.dashboard', compact('metrics', 'recentCompanies', 'recentTransactions', 'recentLogs'));
    }

    public function exportCsv()
    {
        $filename = 'platform-summary-' . now()->format('Y-m-d') . '.csv';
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
