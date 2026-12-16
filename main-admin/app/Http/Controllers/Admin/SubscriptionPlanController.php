<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\Feature;
use App\Models\SubscriptionPlan;
use App\Services\BillingAndQuotaService;
use App\Support\CompanyResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class SubscriptionPlanController extends Controller
{
    public function index()
    {
        $plans = SubscriptionPlan::platform()
            ->withCount(['companies', 'subscriptions'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $companies = Company::with('subscriptionPlan:id,name')
            ->orderBy('name')
            ->get(['id', 'name', 'approval_status', 'subscription_plan_id', 'subscription_status', 'subscription_ends_at']);

        return view('admin.plans.index', compact('plans', 'companies'));
    }

    public function create()
    {
        $features = Feature::active()->forCompany()->orderBy('sort_order')->get();

        return view('admin.plans.form', ['plan' => null, 'features' => $features]);
    }

    public function store(Request $request)
    {
        $validated = $this->validatePlan($request);
        $validated['owner_company_id'] = null;
        $validated['slug'] = $this->uniqueSlug($validated['name']);

        $plan = SubscriptionPlan::create($validated);
        ActivityLog::record('admin.plan.created', Auth::guard('admin')->user(), $plan, null, ['name' => $plan->name], $request);

        return redirect()->route('admin.plans.index')->with('success', "Subscription plan \"{$plan->name}\" created.");
    }

    public function edit(SubscriptionPlan $plan)
    {
        abort_if($plan->owner_company_id !== null, 404);
        $features = Feature::active()->forCompany()->orderBy('sort_order')->get();

        return view('admin.plans.form', compact('plan', 'features'));
    }

    public function update(Request $request, SubscriptionPlan $plan)
    {
        abort_if($plan->owner_company_id !== null, 404);
        $validated = $this->validatePlan($request);
        $plan->update($validated);
        $this->clearCacheForPlanSubscribers($plan);

        ActivityLog::record('admin.plan.updated', Auth::guard('admin')->user(), $plan, null, ['name' => $plan->name], $request);

        return redirect()->route('admin.plans.index')->with('success', "Subscription plan \"{$plan->name}\" updated.");
    }

    public function updateDomainFlags(Request $request, SubscriptionPlan $plan)
    {
        abort_if($plan->owner_company_id !== null, 404);

        $plan->update([
            'allow_company_subdomain' => $request->has('allow_company_subdomain')
                ? $request->boolean('allow_company_subdomain', true)
                : (bool) $plan->allow_company_subdomain,
            'allow_custom_domain' => $request->has('allow_custom_domain')
                ? $request->boolean('allow_custom_domain', true)
                : (bool) $plan->allow_custom_domain,
        ]);

        $this->clearCacheForPlanSubscribers($plan);

        ActivityLog::record('admin.plan.domain_flags_updated', Auth::guard('admin')->user(), $plan, null, [
            'allow_company_subdomain' => $plan->allow_company_subdomain,
            'allow_custom_domain' => $plan->allow_custom_domain,
        ], $request);

        return back()->with('success', "Domain access settings updated for plan \"{$plan->name}\".");
    }

    public function destroy(Request $request, SubscriptionPlan $plan)
    {
        abort_if($plan->owner_company_id !== null, 404);
        if ($plan->companies()->exists()) {
            return back()->with('error', 'Cannot delete a plan currently assigned to active companies.');
        }

        $plan->delete();
        ActivityLog::record('admin.plan.deleted', Auth::guard('admin')->user(), $plan, null, ['name' => $plan->name], $request);

        return redirect()->route('admin.plans.index')->with('success', 'Subscription plan deleted.');
    }

    public function assignToCompany(Request $request, Company $company, BillingAndQuotaService $billingService)
    {
        $validated = $request->validate([
            'plan_id' => 'required|exists:subscription_plans,id',
            'billing_cycle' => 'required|in:monthly,quarterly,yearly,custom',
        ]);

        $plan = SubscriptionPlan::platform()->findOrFail((int) $validated['plan_id']);
        $bundle = $billingService->assignPlanToCompany($company, $plan, $validated['billing_cycle'], 'admin_assigned');
        app(CompanyResolver::class)->clearCacheForCompany($company);

        ActivityLog::record('admin.plan.assigned', Auth::guard('admin')->user(), $company, $company->id, [
            'plan' => $plan->name,
            'cycle' => $validated['billing_cycle'],
            'invoice' => $bundle['invoice']->invoice_number,
        ], $request);

        return back()->with('success', "Assigned \"{$plan->name}\" to {$company->name} (Invoice {$bundle['invoice']->invoice_number}).");
    }

    private function validatePlan(Request $request): array
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'tier' => 'required|in:'.implode(',', SubscriptionPlan::TIERS),
            'target_role' => 'required|in:'.implode(',', SubscriptionPlan::TARGET_ROLES),
            'description' => 'nullable|string|max:1000',
            'billing_interval' => 'nullable|in:'.implode(',', SubscriptionPlan::INTERVALS),
            'custom_duration_days' => 'nullable|integer|min:1|max:3650',
            'price_monthly' => 'required|numeric|min:0',
            'price_quarterly' => 'nullable|numeric|min:0',
            'price_yearly' => 'required|numeric|min:0',
            'currency' => 'required|string|max:10',
            'stripe_product_id' => 'nullable|string|max:120',
            'stripe_price_monthly_id' => 'nullable|string|max:120',
            'stripe_price_quarterly_id' => 'nullable|string|max:120',
            'stripe_price_yearly_id' => 'nullable|string|max:120',
            'max_job_posts' => 'nullable|integer|min:0',
            'max_employers' => 'nullable|integer|min:0',
            'max_sub_recruiters' => 'nullable|integer|min:0',
            'max_staff_accounts' => 'nullable|integer|min:0',
            'max_premium_jobs' => 'nullable|integer|min:0',
            'max_resume_downloads' => 'nullable|integer|min:0',
            'max_candidate_views' => 'nullable|integer|min:0',
            'max_approved_candidates' => 'nullable|integer|min:0',
            'email_credits' => 'nullable|integer|min:0',
            'sms_credits' => 'nullable|integer|min:0',
            'resume_unlock_credits' => 'nullable|integer|min:0',
            'referral_job_limit' => 'nullable|integer|min:0',
            'referral_partner_limit' => 'nullable|integer|min:0',
            'credit_expiry_days' => 'nullable|integer|min:1|max:3650',
            'max_rollover_credits' => 'nullable|integer|min:0',
            'included_features' => 'nullable|array',
            'included_features.*' => 'string|max:100',
            'support_level' => 'required|string|max:40',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $validated['billing_interval'] = $validated['billing_interval'] ?? 'monthly';
        $validated['price_quarterly'] = (float) ($validated['price_quarterly'] ?? 0);
        $validated['allow_custom_domain'] = $request->boolean('allow_custom_domain', true);
        $validated['allow_shared_pool'] = $request->boolean('allow_shared_pool');
        $validated['allow_ai_features'] = $request->boolean('allow_ai_features');
        $validated['allow_gmail_import'] = $request->boolean('allow_gmail_import');
        $validated['allow_csv_import'] = $request->boolean('allow_csv_import', true);
        $validated['allow_csv_export'] = $request->boolean('allow_csv_export', true);
        $validated['allow_internal_search'] = $request->boolean('allow_internal_search', true);
        $validated['allow_cross_company_search'] = $request->boolean('allow_cross_company_search');
        $validated['allow_company_subdomain'] = $request->boolean('allow_company_subdomain', true);
        $validated['allow_company_admin_portal'] = $request->boolean('allow_company_admin_portal', true);
        $validated['allow_credit_rollover'] = $request->boolean('allow_credit_rollover');
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);
        $validated['included_features'] = array_values(array_unique($validated['included_features'] ?? []));

        return $validated;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'plan';
        $slug = $base;
        $idx = 2;
        while (SubscriptionPlan::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$idx}";
            $idx++;
        }

        return $slug;
    }

    private function clearCacheForPlanSubscribers(SubscriptionPlan $plan): void
    {
        $resolver = app(CompanyResolver::class);
        Company::where('subscription_plan_id', $plan->id)
            ->each(fn (Company $company) => $resolver->clearCacheForCompany($company));
    }
}
