<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ReferralCampaign;
use App\Models\ReferralPartnerPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ReferralPlanController extends Controller
{
    public function index()
    {
        $plans = ReferralPartnerPlan::withCount('partners')->orderBy('price_monthly')->get();
        $campaigns = ReferralCampaign::with(['company:id,name', 'jobPosting:id,title', 'budget'])->latest('id')->paginate(15);

        return view('admin.referral-plans.index', compact('plans', 'campaigns'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:600',
            'price_monthly' => 'required|numeric|min:0',
            'price_yearly' => 'required|numeric|min:0',
            'currency' => 'required|string|max:10',
            'duration_days' => 'required|integer|min:1|max:3650',
            'max_active_referral_jobs' => 'nullable|integer|min:1',
            'max_referral_submissions' => 'nullable|integer|min:1',
            'bonus_commission_pct' => 'nullable|numeric|min:0|max:100',
        ]);

        $plan = ReferralPartnerPlan::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']) . '-' . strtolower(Str::random(4)),
            'description' => $validated['description'] ?? null,
            'price_monthly' => $validated['price_monthly'],
            'price_yearly' => $validated['price_yearly'],
            'currency' => strtoupper($validated['currency']),
            'duration_days' => $validated['duration_days'],
            'max_active_referral_jobs' => $validated['max_active_referral_jobs'] ?? null,
            'max_referral_submissions' => $validated['max_referral_submissions'] ?? null,
            'bonus_commission_pct' => (float) ($validated['bonus_commission_pct'] ?? 0),
            'allow_payout_requests' => $request->boolean('allow_payout_requests', true),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        ActivityLog::record('admin.referral_plan.created', Auth::guard('admin')->user(), $plan, null, [], $request);

        return back()->with('success', "Referral Partner Plan \"{$plan->name}\" created.");
    }

    public function destroy(ReferralPartnerPlan $plan)
    {
        $plan->delete();

        return back()->with('success', 'Referral Partner Plan removed.');
    }
}
