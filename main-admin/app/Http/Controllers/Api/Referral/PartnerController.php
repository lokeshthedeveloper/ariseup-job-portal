<?php

namespace App\Http\Controllers\Api\Referral;

use App\Exceptions\QuotaExceededException;
use App\Http\Controllers\Controller;
use App\Models\JobPosting;
use App\Models\Referral;
use App\Models\ReferralCampaign;
use App\Models\ReferralCampaignAcceptance;
use App\Models\ReferralCommission;
use App\Models\ReferralJobAssignment;
use App\Models\ReferralPackage;
use App\Models\ReferralPartner;
use App\Models\ReferralPartnerPlan;
use App\Models\ReferralPayout;
use App\Services\FeatureAuthorizationService;
use App\Services\ReferralService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PartnerController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly FeatureAuthorizationService $authService,
        private readonly ReferralService $referralService,
    ) {
    }

    public function dashboard(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        /** @var ReferralPartner $partner */
        $partner = $request->user();

        if (!$this->authService->isFeatureEnabledForCompany($company->id, 'referral_system')) {
            return response()->json(['success' => false, 'message' => 'Referral module disabled.'], 403);
        }

        $totalReferrals = Referral::where('company_id', $company->id)->where('referral_partner_id', $partner->id)->count();
        $appliedCount = Referral::where('company_id', $company->id)->where('referral_partner_id', $partner->id)->whereNotIn('journey_stage', ['referred', 'duplicate_rejected'])->count();
        $joinedCount = Referral::where('company_id', $company->id)->where('referral_partner_id', $partner->id)->whereIn('journey_stage', ['joined', 'approved', 'commission_earned', 'commission_paid'])->count();

        $totalEarned = (float) ReferralCommission::where('company_id', $company->id)
            ->where('referral_partner_id', $partner->id)
            ->where('status', '!=', 'cancelled')
            ->sum('net_amount');

        $paidAmount = (float) ReferralPayout::where('company_id', $company->id)
            ->where('referral_partner_id', $partner->id)
            ->where('status', 'paid')
            ->sum('amount');

        $recentReferrals = Referral::where('company_id', $company->id)
            ->where('referral_partner_id', $partner->id)
            ->with('jobPosting:id,title,slug,display_company_name')
            ->latest()
            ->limit(10)
            ->get();

        $partner->loadMissing('plan');

        $activeCampaignsCount = ReferralCampaign::where('company_id', $company->id)
            ->where('status', 'active')
            ->count();

        return response()->json([
            'success' => true,
            'data' => [
                'partner' => $partner,
                'subscription' => [
                    'plan' => $partner->plan,
                    'status' => $partner->subscription_status,
                    'ends_at' => $partner->subscription_ends_at?->toIso8601String(),
                    'is_expired' => $partner->hasExpiredSubscription(),
                ],
                'stats' => [
                    'totalReferrals' => $totalReferrals,
                    'appliedCount' => $appliedCount,
                    'joinedCount' => $joinedCount,
                    'totalEarned' => $totalEarned,
                    'paidAmount' => $paidAmount,
                    'pendingAmount' => max(0, $totalEarned - $paidAmount),
                    'activeCampaigns' => $activeCampaignsCount,
                ],
                'recentReferrals' => $recentReferrals,
            ],
        ]);
    }

    public function plans(): JsonResponse
    {
        $plans = ReferralPartnerPlan::where('is_active', true)
            ->orderBy('price_monthly')
            ->get();

        return response()->json(['success' => true, 'data' => $plans]);
    }

    public function subscribePlan(Request $request): JsonResponse
    {
        /** @var ReferralPartner $partner */
        $partner = $request->user();

        $validated = $request->validate([
            'referral_partner_plan_id' => 'required|integer|exists:referral_partner_plans,id',
            'billing_cycle' => 'required|in:monthly,yearly',
        ]);

        $plan = ReferralPartnerPlan::where('is_active', true)->findOrFail($validated['referral_partner_plan_id']);
        $updated = $this->referralService->subscribePartnerToPlan($partner, $plan, $validated['billing_cycle']);

        return response()->json([
            'success' => true,
            'message' => "Subscribed to \"{$plan->name}\" ({$validated['billing_cycle']}).",
            'data' => $updated,
        ]);
    }

    public function campaigns(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        /** @var ReferralPartner $partner */
        $partner = $request->user();

        $campaigns = ReferralCampaign::where('company_id', $company->id)
            ->where('status', 'active')
            ->with(['jobPosting:id,title,slug,location_text,display_company_name', 'budget:id,total_budget,remaining_balance,reserved_amount,spent_amount,currency,status'])
            ->latest()
            ->get();

        $acceptedIds = ReferralCampaignAcceptance::where('referral_partner_id', $partner->id)
            ->where('status', 'accepted')
            ->pluck('referral_campaign_id')
            ->all();

        $payload = $campaigns->map(function (ReferralCampaign $c) use ($acceptedIds) {
            return [
                'id' => $c->id,
                'title' => $c->title,
                'job_posting_id' => $c->job_posting_id,
                'job' => $c->jobPosting,
                'reward_amount' => (float) $c->reward_amount,
                'currency' => $c->currency,
                'attribution_window_days' => $c->attribution_window_days,
                'early_exit_clawback_days' => $c->early_exit_clawback_days,
                'require_kyc' => (bool) $c->require_kyc,
                'remaining_balance' => (float) ($c->budget?->remaining_balance ?? 0),
                'accepted' => in_array($c->id, $acceptedIds, true),
            ];
        });

        return response()->json(['success' => true, 'data' => $payload]);
    }

    public function acceptCampaign(Request $request, ReferralCampaign $campaign): JsonResponse
    {
        $company = $this->tenantContext->company();
        /** @var ReferralPartner $partner */
        $partner = $request->user();

        if ((int) $campaign->company_id !== (int) $company->id) {
            return response()->json(['success' => false, 'message' => 'Campaign not found in this portal.'], 404);
        }

        try {
            $acceptance = $this->referralService->acceptCampaign($partner, $campaign);
        } catch (QuotaExceededException $e) {
            return response()->json([
                'success' => false,
                'code' => $e->errorCode,
                'message' => $e->getMessage(),
            ], $e->statusCode);
        }

        return response()->json([
            'success' => true,
            'message' => 'Campaign accepted! You can now submit candidates for this opening.',
            'data' => $acceptance,
        ], 201);
    }

    public function links(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        /** @var ReferralPartner $partner */
        $partner = $request->user();

        $jobs = JobPosting::active()
            ->where('company_id', $company->id)
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->get(['id', 'title', 'slug', 'display_company_name', 'location_text', 'salary_min', 'salary_max', 'currency']);

        $assignments = ReferralJobAssignment::where('company_id', $company->id)
            ->with('package')
            ->where(fn ($q) => $q->where('referral_partner_id', $partner->id)->orWhereNull('referral_partner_id'))
            ->get()
            ->keyBy('job_posting_id');

        $defaultPackage = ReferralPackage::where('company_id', $company->id)->where('is_active', true)->first();

        $referrableJobs = $jobs->map(function (JobPosting $job) use ($assignments, $defaultPackage, $partner) {
            $assign = $assignments->get($job->id);
            $pkg = $assign?->package ?? $defaultPackage;

            return [
                'id' => $job->id,
                'title' => $job->title,
                'slug' => $job->slug,
                'display_company_name' => $job->display_company_name,
                'location_text' => $job->location_text,
                'commission_label' => $pkg
                    ? ($pkg->commission_model === 'salary_percentage'
                        ? ($assign?->custom_commission_value ?? $pkg->commission_value) . '% CTC'
                        : $pkg->currency . ' ' . ($assign?->custom_commission_value ?? $pkg->commission_value) . ' (' . $pkg->commission_model . ')')
                    : 'Standard Company Rate',
                'share_url_path' => '/jobs/' . $job->slug . '?ref=' . $partner->referral_code,
            ];
        });

        $referrals = Referral::where('company_id', $company->id)
            ->where('referral_partner_id', $partner->id)
            ->with('jobPosting:id,title,slug,display_company_name')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'partner_referral_code' => $partner->referral_code,
                'jobs' => $referrableJobs,
                'referrals' => $referrals,
            ],
        ]);
    }

    public function storeReferral(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        /** @var ReferralPartner $partner */
        $partner = $request->user();

        if ($partner->approval_status !== 'approved') {
            return response()->json([
                'success' => false,
                'message' => 'Your referral partner account must be approved by the company before referring candidates.',
            ], 403);
        }

        $validated = $request->validate([
            'job_posting_id' => 'required|integer|exists:job_postings,id',
            'candidate_name' => 'required|string|max:180',
            'candidate_email' => 'required|email|max:190',
            'candidate_phone' => 'required|string|max:25',
            'notes' => 'nullable|string|max:2000',
        ]);

        $job = JobPosting::active()->where('company_id', $company->id)->findOrFail($validated['job_posting_id']);
        try {
            $referral = $this->referralService->submitReferral($partner, $company, $job, $validated);
        } catch (QuotaExceededException $e) {
            return response()->json([
                'success' => false,
                'code' => $e->errorCode,
                'message' => $e->getMessage(),
            ], $e->statusCode);
        }

        return response()->json([
            'success' => true,
            'message' => 'Candidate referred and unique tracking link generated.',
            'data' => $referral->load('jobPosting:id,title,slug,display_company_name'),
        ], 201);
    }

    public function earnings(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        /** @var ReferralPartner $partner */
        $partner = $request->user();

        $commissions = ReferralCommission::where('company_id', $company->id)
            ->where('referral_partner_id', $partner->id)
            ->with('referral.jobPosting:id,title,display_company_name')
            ->latest()
            ->get();

        $payouts = ReferralPayout::where('company_id', $company->id)
            ->where('referral_partner_id', $partner->id)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'commissions' => $commissions,
                'payouts' => $payouts,
            ],
        ]);
    }
}
