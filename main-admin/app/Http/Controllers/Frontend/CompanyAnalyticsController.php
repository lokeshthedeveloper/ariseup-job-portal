<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\CompanyEmployee;
use App\Models\Employer;
use App\Models\HiringPipelineStage;
use App\Models\Interview;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\OfferLetter;
use App\Models\ReferralCommission;
use App\Models\ResumeServiceOrder;
use App\Models\Transaction;
use App\Services\CompanyPortalContext;

class CompanyAnalyticsController extends Controller
{
    public function index()
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company, 403);

        $companyId = $company->id;

        $summary = [
            'jobs_total' => JobPosting::where('company_id', $companyId)->count(),
            'jobs_active' => JobPosting::where('company_id', $companyId)->where('status', 'active')->count(),
            'applications_total' => JobApplication::where('company_id', $companyId)->count(),
            'interviews_total' => Interview::where('company_id', $companyId)->count(),
            'offers_accepted' => OfferLetter::where('company_id', $companyId)->where('status', 'accepted')->count(),
            'employers_total' => Employer::where('company_id', $companyId)->count(),
            'candidates_total' => CompanyEmployee::where('company_id', $companyId)->where('status', CompanyEmployee::STATUS_ACTIVE)->count(),
            'subscription_spend' => (float) Transaction::where('company_id', $companyId)->where('status', Transaction::STATUS_PAID)->sum('total_amount'),
            'resume_service_revenue' => (float) ResumeServiceOrder::where('company_id', $companyId)->where('status', 'completed')->sum('amount'),
            'referral_commissions_total' => (float) ReferralCommission::where('company_id', $companyId)->sum('net_amount'),
        ];

        $funnelStages = HiringPipelineStage::whereHas('pipeline', fn ($q) => $q->where('company_id', $companyId))
            ->orderBy('sort_order')
            ->withCount(['applications' => fn ($q) => $q->where('company_id', $companyId)])
            ->get();

        $topJobs = JobPosting::where('company_id', $companyId)
            ->withCount('applications as live_applications_count')
            ->orderByDesc('live_applications_count')
            ->limit(10)
            ->get(['id', 'title', 'display_company_name', 'views_count', 'status']);

        $topEmployers = Employer::where('company_id', $companyId)
            ->whereNull('parent_employer_id')
            ->withCount('jobPostings')
            ->orderByDesc('job_postings_count')
            ->limit(10)
            ->get(['id', 'fullname', 'company_name', 'email']);

        return view('company.analytics.index', compact('company', 'summary', 'funnelStages', 'topJobs', 'topEmployers'));
    }

    public function exportCsv()
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company, 403);

        $jobs = JobPosting::where('company_id', $company->id)
            ->withCount('applications as live_applications_count')
            ->orderByDesc('id')
            ->get();

        $filename = "company-analytics-{$company->id}-" . now()->format('Y-m-d') . '.csv';

        return response()->stream(function () use ($jobs) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Job ID', 'Title', 'Display Company', 'Views', 'Applications', 'Status', 'Created At']);
            foreach ($jobs as $job) {
                fputcsv($out, [
                    $job->id,
                    $job->title,
                    $job->display_company_name,
                    $job->views_count,
                    $job->live_applications_count,
                    $job->status,
                    $job->created_at?->toDateTimeString(),
                ]);
            }
            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
