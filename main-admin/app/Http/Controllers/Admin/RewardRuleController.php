<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\CrossCompanyReward;
use App\Models\RewardRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RewardRuleController extends Controller
{
    public function index()
    {
        $rules = RewardRule::with(['company:id,name', 'employee:id,fullname,email'])
            ->orderByRaw('CASE WHEN company_id IS NULL AND employee_id IS NULL THEN 0 WHEN employee_id IS NULL THEN 1 ELSE 2 END')
            ->latest('id')
            ->get();

        $rewards = CrossCompanyReward::with(['company:id,name', 'unlockingCompany:id,name', 'employee:id,fullname'])
            ->latest('id')
            ->paginate(20);

        $totals = [
            'credited_total' => (float) CrossCompanyReward::where('status', CrossCompanyReward::STATUS_CREDITED)->sum('source_reward_credits'),
            'platform_share_total' => (float) CrossCompanyReward::sum('platform_share_credits'),
            'consumer_charged_total' => (float) CrossCompanyReward::sum('credits_charged_consumer'),
        ];

        $companies = Company::orderBy('name')->get(['id', 'name']);

        return view('admin.rewards.index', compact('rules', 'rewards', 'totals', 'companies'));
    }

    public function storeRule(Request $request)
    {
        $validated = $request->validate([
            'action_key' => 'required|in:cross_company_unlock,resume_download,view_contact',
            'company_id' => 'nullable|exists:companies,id',
            'employee_id' => 'nullable|exists:employees,id',
            'charge_credits' => 'required|numeric|min:0',
            'source_reward_credits' => 'required|numeric|min:0',
            'platform_share_credits' => 'nullable|numeric|min:0',
            'monthly_reward_cap' => 'nullable|numeric|min:0',
            'reward_expiry_days' => 'nullable|integer|min:1|max:3650',
        ]);

        $platformShare = $validated['platform_share_credits'] !== null
            ? (float) $validated['platform_share_credits']
            : max(0.0, round((float) $validated['charge_credits'] - (float) $validated['source_reward_credits'], 2));

        $rule = RewardRule::updateOrCreate(
            [
                'action_key' => $validated['action_key'],
                'company_id' => $validated['company_id'] ?: null,
                'employee_id' => $validated['employee_id'] ?: null,
            ],
            [
                'charge_credits' => $validated['charge_credits'],
                'source_reward_credits' => $validated['source_reward_credits'],
                'platform_share_credits' => $platformShare,
                'monthly_reward_cap' => $validated['monthly_reward_cap'] ?? null,
                'reward_expiry_days' => $validated['reward_expiry_days'] ?? null,
                'is_active' => $request->boolean('is_active', true),
            ]
        );

        ActivityLog::record('admin.reward_rule.saved', Auth::guard('admin')->user(), $rule, $rule->company_id, [], $request);

        return back()->with('success', 'Cross-company reward rule saved.');
    }

    public function destroyRule(RewardRule $rule)
    {
        $rule->delete();

        return back()->with('success', 'Reward rule deleted.');
    }
}
