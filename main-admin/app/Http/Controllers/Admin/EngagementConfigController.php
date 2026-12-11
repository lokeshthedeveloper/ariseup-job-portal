<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\EngagementModelConfig;
use App\Models\JobEngagement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EngagementConfigController extends Controller
{
    public function index()
    {
        $configs = EngagementModelConfig::with('company:id,name')
            ->orderByRaw('CASE WHEN company_id IS NULL THEN 0 ELSE 1 END')
            ->orderBy('model_key')
            ->get();

        $engagements = JobEngagement::with(['company:id,name', 'jobPosting:id,title', 'interviewLimit', 'campaignBudget'])
            ->latest('id')
            ->paginate(15);

        $companies = Company::orderBy('name')->get(['id', 'name']);

        return view('admin.engagements.index', compact('configs', 'engagements', 'companies'));
    }

    public function save(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'nullable|exists:companies,id',
            'model_key' => 'required|in:' . implode(',', JobEngagement::MODELS),
            'display_name' => 'required|string|max:120',
            'default_max_interviews' => 'nullable|integer|min:1|max:500',
            'cancelled_count_rule' => 'required|in:refund_slot,count_anyway',
            'rescheduled_count_rule' => 'required|in:count_once,count_each',
            'default_fixed_fee' => 'required|numeric|min:0',
            'default_success_fee_pct' => 'required|numeric|min:0|max:100',
            'replacement_guarantee_days' => 'required|integer|min:0|max:365',
        ]);

        $config = EngagementModelConfig::updateOrCreate(
            [
                'company_id' => $validated['company_id'] ?: null,
                'model_key' => $validated['model_key'],
            ],
            [
                'display_name' => $validated['display_name'],
                'default_max_interviews' => $validated['default_max_interviews'] ?? null,
                'cancelled_count_rule' => $validated['cancelled_count_rule'],
                'rescheduled_count_rule' => $validated['rescheduled_count_rule'],
                'default_fixed_fee' => $validated['default_fixed_fee'],
                'default_success_fee_pct' => $validated['default_success_fee_pct'],
                'replacement_guarantee_days' => $validated['replacement_guarantee_days'],
                'is_active' => $request->boolean('is_active', true),
            ]
        );

        ActivityLog::record('admin.engagement_config.saved', Auth::guard('admin')->user(), $config, $config->company_id, [], $request);

        return back()->with('success', "Engagement configuration for {$config->display_name} saved.");
    }
}
