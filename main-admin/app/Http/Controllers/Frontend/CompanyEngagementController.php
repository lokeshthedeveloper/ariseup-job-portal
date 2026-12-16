<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CompanyEmployee;
use App\Models\JobEngagement;
use App\Models\JobPosting;
use App\Services\CompanyPortalContext;
use App\Services\JobEngagementService;
use Illuminate\Http\Request;

class CompanyEngagementController extends Controller
{
    public function index(Request $request)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $engagements = JobEngagement::where('company_id', $company->id)
            ->with(['jobPosting:id,title,slug,status,applications_count', 'employer:id,fullname,company_name', 'interviewLimit', 'campaignBudget', 'milestones'])
            ->when($request->filled('model'), fn ($q) => $q->where('engagement_model', $request->string('model')->toString()))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $candidates = CompanyEmployee::where('company_id', $company->id)
            ->approved()
            ->with('employee:id,fullname,email')
            ->limit(100)
            ->get();

        return view('company.engagements.index', compact('company', 'engagements', 'candidates'));
    }

    public function recordPayment(Request $request, JobEngagement $engagement, JobEngagementService $service)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $engagement->company_id !== (int) $company->id, 404);

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_type' => 'required|in:advance,interview_package,hiring_package,success_fee,campaign_advance',
        ]);

        $payment = $service->recordPayment($engagement, (float) $validated['amount'], $validated['payment_type'], 'manual');
        ActivityLog::record('company.engagement.paid', CompanyPortalContext::user(), $payment, $company->id, [], $request);

        return back()->with('success', "Recorded engagement payment {$payment->payment_reference}.");
    }

    public function attachCandidate(Request $request, JobEngagement $engagement, JobEngagementService $service)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $engagement->company_id !== (int) $company->id, 404);

        $validated = $request->validate([
            'company_employee_id' => 'required|exists:company_employee,id',
        ]);

        $job = JobPosting::where('company_id', $company->id)->findOrFail($engagement->job_posting_id);
        $membership = CompanyEmployee::where('company_id', $company->id)->approved()->findOrFail((int) $validated['company_employee_id']);

        $service->attachCandidateToJob($company, $job, $membership, CompanyPortalContext::user());

        return back()->with('success', 'Candidate sourced and attached to recruitment job.');
    }

    public function resolveDispute(Request $request, JobEngagement $engagement, JobEngagementService $service)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $engagement->company_id !== (int) $company->id, 404);

        $validated = $request->validate(['resolution_notes' => 'required|string|max:1000']);
        $service->resolveDispute($engagement, $validated['resolution_notes'], CompanyPortalContext::user());

        return back()->with('success', 'Engagement dispute resolved.');
    }
}
