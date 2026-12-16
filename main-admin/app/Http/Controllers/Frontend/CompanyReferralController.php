<?php

namespace App\Http\Controllers\Frontend;

use App\Exceptions\QuotaExceededException;
use App\Http\Controllers\Controller;
use App\Models\JobPosting;
use App\Models\Referral;
use App\Models\ReferralCampaign;
use App\Models\ReferralCommission;
use App\Models\ReferralJobAssignment;
use App\Models\ReferralPackage;
use App\Models\ReferralPartner;
use App\Models\ReferralPayout;
use App\Services\CompanyPortalContext;
use App\Services\ReferralService;
use Illuminate\Http\Request;

class CompanyReferralController extends Controller
{
    public function __construct(
        private readonly ReferralService $referralService,
    ) {}

    public function index()
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $partners = ReferralPartner::where('company_id', $company->id)
            ->withCount('referrals')
            ->orderByDesc('id')
            ->paginate(15);

        return view('company.referrals.index', compact('partners', 'company'));
    }

    public function updatePartnerStatus(Request $request, ReferralPartner $partner)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $partner->company_id !== (int) $company->id, 404);

        $validated = $request->validate([
            'approval_status' => 'nullable|in:pending,approved,blocked',
            'kyc_status' => 'nullable|in:pending,verified,rejected',
        ]);

        $partner->update(array_filter($validated));

        return back()->with('success', 'Referral partner status updated.');
    }

    public function packages()
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $packages = ReferralPackage::where('company_id', $company->id)->latest()->get();
        $assignments = ReferralJobAssignment::where('company_id', $company->id)
            ->with(['package:id,name,commission_model,commission_value,currency', 'jobPosting:id,title', 'partner:id,fullname'])
            ->latest()
            ->get();
        $jobs = JobPosting::where('company_id', $company->id)->active()->orderBy('title')->get(['id', 'title']);
        $partners = ReferralPartner::where('company_id', $company->id)->where('approval_status', 'approved')->get(['id', 'fullname', 'referral_code']);
        $campaigns = ReferralCampaign::where('company_id', $company->id)
            ->with(['jobPosting:id,title', 'budget'])
            ->withCount(['acceptances', 'referrals'])
            ->latest()
            ->get();
        $recentReferrals = Referral::where('company_id', $company->id)
            ->with(['partner:id,fullname,referral_code', 'jobPosting:id,title'])
            ->latest()
            ->limit(25)
            ->get();

        return view('company.referrals.packages', compact(
            'packages',
            'assignments',
            'jobs',
            'partners',
            'campaigns',
            'recentReferrals',
            'company'
        ));
    }

    public function storeCampaign(Request $request)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $validated = $request->validate([
            'job_posting_id' => 'required|exists:job_postings,id',
            'title' => 'nullable|string|max:180',
            'total_budget' => 'required|numeric|min:1',
            'reward_amount' => 'required|numeric|min:1',
            'currency' => 'required|string|max:5',
            'attribution_window_days' => 'nullable|integer|min:1|max:365',
            'early_exit_clawback_days' => 'nullable|integer|min:0|max:365',
            'require_kyc' => 'nullable|boolean',
        ]);

        $job = JobPosting::where('company_id', $company->id)->findOrFail($validated['job_posting_id']);

        try {
            $this->referralService->createFundedCampaign($company, $job, [
                'title' => $validated['title'] ?? null,
                'total_budget' => $validated['total_budget'],
                'reward_amount' => $validated['reward_amount'],
                'currency' => $validated['currency'],
                'attribution_window_days' => $validated['attribution_window_days'] ?? 90,
                'early_exit_clawback_days' => $validated['early_exit_clawback_days'] ?? 30,
                'require_kyc' => $request->boolean('require_kyc', true),
            ]);
        } catch (QuotaExceededException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Funded referral campaign launched.');
    }

    public function withdrawReferral(Request $request, Referral $referral)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $referral->company_id !== (int) $company->id, 404);

        $validated = $request->validate([
            'reason' => 'required|string|max:255',
        ]);

        $this->referralService->withdrawCandidate($referral, $validated['reason'], CompanyPortalContext::user());

        return back()->with('success', 'Referral marked as withdrawn and reserved budget released.');
    }

    public function reassignReferral(Request $request, Referral $referral)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $referral->company_id !== (int) $company->id, 404);

        $validated = $request->validate([
            'new_partner_id' => 'required|integer|exists:referral_partners,id',
            'reason' => 'required|string|max:255',
        ]);

        $newPartner = ReferralPartner::where('company_id', $company->id)->findOrFail($validated['new_partner_id']);
        $this->referralService->reassignAttribution($referral, $newPartner, $validated['reason'], CompanyPortalContext::user());

        return back()->with('success', 'Referral attribution reassigned with audit log.');
    }

    public function storePackage(Request $request)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'commission_model' => 'required|in:fixed_per_hire,salary_percentage,milestone,joining_bonus,tier_based',
            'commission_value' => 'required|numeric|min:0.01',
            'currency' => 'required|string|max:5',
            'payout_trigger_stage' => 'required|in:offer_accepted,joined,probation_completed',
        ]);

        ReferralPackage::create(array_merge($validated, [
            'company_id' => $company->id,
            'currency' => strtoupper($validated['currency']),
            'is_active' => true,
        ]));

        return back()->with('success', 'Referral package created.');
    }

    public function assignJob(Request $request)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $validated = $request->validate([
            'referral_package_id' => 'required|exists:referral_packages,id',
            'job_posting_id' => 'required|exists:job_postings,id',
            'referral_partner_id' => 'nullable|exists:referral_partners,id',
            'custom_commission_value' => 'nullable|numeric|min:0',
        ]);

        ReferralPackage::where('company_id', $company->id)->findOrFail($validated['referral_package_id']);
        JobPosting::where('company_id', $company->id)->findOrFail($validated['job_posting_id']);
        if (! empty($validated['referral_partner_id'])) {
            ReferralPartner::where('company_id', $company->id)->findOrFail($validated['referral_partner_id']);
        }

        ReferralJobAssignment::create([
            'company_id' => $company->id,
            'referral_package_id' => $validated['referral_package_id'],
            'job_posting_id' => $validated['job_posting_id'],
            'referral_partner_id' => $validated['referral_partner_id'] ?? null,
            'custom_commission_value' => $validated['custom_commission_value'] ?? null,
        ]);

        return back()->with('success', 'Job assigned to referral package.');
    }

    public function payouts()
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $commissions = ReferralCommission::where('company_id', $company->id)
            ->with(['partner:id,fullname,email', 'referral.jobPosting:id,title'])
            ->latest()
            ->paginate(20, ['*'], 'commissions_page')
            ->withQueryString();

        $payouts = ReferralPayout::where('company_id', $company->id)
            ->with('partner:id,fullname,email')
            ->latest()
            ->paginate(15, ['*'], 'payouts_page')
            ->withQueryString();

        return view('company.referrals.payouts', compact('commissions', 'payouts', 'company'));
    }

    public function approveCommission(ReferralCommission $commission)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $commission->company_id !== (int) $company->id, 404);

        $commission->update([
            'status' => 'approved',
            'approved_at' => now(),
        ]);

        return back()->with('success', 'Commission approved and ready for payout.');
    }

    public function processPayout(Request $request, ReferralCommission $commission)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $commission->company_id !== (int) $company->id, 404);

        $validated = $request->validate([
            'payout_method' => 'required|in:bank_transfer,upi,manual',
            'payout_reference' => 'required|string|max:120',
        ]);

        try {
            $this->referralService->processCommissionPayout(
                $commission,
                $validated['payout_method'],
                $validated['payout_reference'],
                CompanyPortalContext::user()
            );
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Payout processed and marked paid.');
    }

    public function clawbackCommission(Request $request, ReferralCommission $commission)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $commission->company_id !== (int) $company->id, 404);

        $validated = $request->validate([
            'reason' => 'required|string|max:255',
        ]);

        $this->referralService->clawbackEarlyExit($commission, $validated['reason'], CompanyPortalContext::user());

        return back()->with('success', 'Early-exit clawback recorded cleanly.');
    }
}
