<?php

namespace App\Http\Controllers\Frontend;

use App\Exceptions\QuotaExceededException;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\SubscriptionPlan;
use App\Services\BillingAndQuotaService;
use App\Services\CompanyPortalContext;
use App\Services\DocumentExportService;
use App\Services\StripeBillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;

class CompanyBillingController extends Controller
{
    public function subscription(BillingAndQuotaService $billingService)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company, 403);

        $usage = $billingService->companyUsageSummary($company);
        $activeSubscription = $billingService->activeCompanySubscription($company);
        $platformPlans = SubscriptionPlan::platform()->active()->orderBy('sort_order')->get();
        $subPackages = SubscriptionPlan::where('owner_company_id', $company->id)->orderBy('sort_order')->orderByDesc('id')->get();
        $invoices = Invoice::where('company_id', $company->id)->latest('id')->paginate(12);
        $stripeConfigured = !empty(config('services.stripe.secret'));

        return view('company.billing.subscription', compact(
            'company',
            'usage',
            'activeSubscription',
            'platformPlans',
            'subPackages',
            'invoices',
            'stripeConfigured'
        ));
    }

    public function subscribePlan(Request $request, BillingAndQuotaService $billingService)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company, 403);

        $validated = $request->validate([
            'plan_id' => 'required|exists:subscription_plans,id',
            'billing_cycle' => 'required|in:' . implode(',', SubscriptionPlan::INTERVALS),
            'gateway' => 'nullable|in:manual,razorpay,stripe',
            'gateway_txn_id' => 'nullable|string|max:140',
        ]);

        $plan = SubscriptionPlan::platform()->active()->findOrFail((int) $validated['plan_id']);
        $bundle = $billingService->assignPlanToCompany(
            $company,
            $plan,
            $validated['billing_cycle'],
            $validated['gateway'] ?? 'manual',
            $validated['gateway_txn_id'] ?? null
        );

        ActivityLog::record('company.subscription.activated', CompanyPortalContext::user(), $bundle['subscription'], $company->id, [
            'plan' => $plan->name,
            'invoice' => $bundle['invoice']->invoice_number,
        ], $request);

        return back()->with('success', "Activated {$plan->name} ({$validated['billing_cycle']}). Invoice {$bundle['invoice']->invoice_number} generated.");
    }

    public function checkoutStripe(Request $request, StripeBillingService $stripeService)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company, 403);

        $validated = $request->validate([
            'plan_id' => 'required|exists:subscription_plans,id',
            'billing_cycle' => 'required|in:' . implode(',', SubscriptionPlan::INTERVALS),
        ]);

        $plan = SubscriptionPlan::platform()->active()->findOrFail((int) $validated['plan_id']);

        try {
            $session = $stripeService->createCheckoutSession(
                $company,
                $plan,
                $validated['billing_cycle'],
                route('company.subscription.index') . '?stripe=success',
                route('company.subscription.index') . '?stripe=cancelled'
            );

            if (!empty($session['checkout_url'])) {
                return redirect()->away($session['checkout_url']);
            }

            return back()->with('error', 'Stripe did not return a checkout URL.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function changePlan(Request $request, BillingAndQuotaService $billingService)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company, 403);

        $validated = $request->validate([
            'plan_id' => 'required|exists:subscription_plans,id',
            'billing_cycle' => 'required|in:' . implode(',', SubscriptionPlan::INTERVALS),
        ]);

        $plan = SubscriptionPlan::platform()->active()->findOrFail((int) $validated['plan_id']);
        $bundle = $billingService->upgradeOrDowngradeCompanyPlan($company, $plan, $validated['billing_cycle'], 'manual');

        ActivityLog::record('company.subscription.changed', CompanyPortalContext::user(), $bundle['subscription'], $company->id, [
            'plan' => $plan->name,
            'cycle' => $validated['billing_cycle'],
        ], $request);

        return back()->with('success', "Switched subscription to {$plan->name} ({$validated['billing_cycle']}).");
    }

    public function cancelSubscription(Request $request, BillingAndQuotaService $billingService)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company, 403);

        $sub = $billingService->cancelCompanySubscription($company, $request->boolean('immediate'));
        if (!$sub) {
            return back()->with('error', 'No active subscription to cancel.');
        }

        ActivityLog::record('company.subscription.cancelled', CompanyPortalContext::user(), $sub, $company->id, [
            'immediate' => $request->boolean('immediate'),
        ], $request);

        return back()->with('success', $request->boolean('immediate')
            ? 'Subscription cancelled immediately.'
            : 'Auto-renewal disabled. Your plan remains active until ' . ($sub->ends_at?->format('d M Y') ?? 'period end') . '.');
    }

    public function storeSubPackage(Request $request, BillingAndQuotaService $billingService)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company, 403);

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'target_role' => 'required|in:employer,recruiter,referral,employee,company_user',
            'tier' => 'required|in:' . implode(',', SubscriptionPlan::TIERS),
            'billing_interval' => 'nullable|in:' . implode(',', SubscriptionPlan::INTERVALS),
            'custom_duration_days' => 'nullable|integer|min:1|max:3650',
            'price_monthly' => 'required|numeric|min:0',
            'price_quarterly' => 'nullable|numeric|min:0',
            'price_yearly' => 'required|numeric|min:0',
            'max_job_posts' => 'nullable|integer|min:0',
            'max_resume_downloads' => 'nullable|integer|min:0',
            'email_credits' => 'nullable|integer|min:0',
            'sms_credits' => 'nullable|integer|min:0',
            'resume_unlock_credits' => 'nullable|integer|min:0',
            'referral_job_limit' => 'nullable|integer|min:0',
            'description' => 'nullable|string|max:600',
        ]);

        $validated['allow_cross_company_search'] = $request->boolean('allow_cross_company_search');
        $validated['allow_gmail_import'] = $request->boolean('allow_gmail_import');
        $validated['allow_csv_import'] = $request->boolean('allow_csv_import', true);
        $validated['allow_csv_export'] = $request->boolean('allow_csv_export');

        try {
            $billingService->validateSubPackageAgainstCompanyEntitlements($company, $validated);
        } catch (QuotaExceededException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $baseSlug = Str::slug("{$company->id}-{$validated['name']}") ?: "pkg-{$company->id}";
        $slug = $baseSlug . '-' . strtolower(Str::random(4));

        $pkg = SubscriptionPlan::create([
            'owner_company_id' => $company->id,
            'name' => $validated['name'],
            'slug' => $slug,
            'tier' => $validated['tier'],
            'target_role' => $validated['target_role'],
            'billing_interval' => $validated['billing_interval'] ?? 'monthly',
            'custom_duration_days' => $validated['custom_duration_days'] ?? null,
            'description' => $validated['description'] ?? null,
            'price_monthly' => $validated['price_monthly'],
            'price_quarterly' => (float) ($validated['price_quarterly'] ?? 0),
            'price_yearly' => $validated['price_yearly'],
            'currency' => 'INR',
            'max_job_posts' => $validated['max_job_posts'] ?? null,
            'max_resume_downloads' => $validated['max_resume_downloads'] ?? null,
            'email_credits' => $validated['email_credits'] ?? null,
            'sms_credits' => $validated['sms_credits'] ?? null,
            'resume_unlock_credits' => $validated['resume_unlock_credits'] ?? null,
            'referral_job_limit' => $validated['referral_job_limit'] ?? null,
            'allow_cross_company_search' => $validated['allow_cross_company_search'],
            'allow_gmail_import' => $validated['allow_gmail_import'],
            'allow_csv_import' => $validated['allow_csv_import'],
            'allow_csv_export' => $validated['allow_csv_export'],
            'is_active' => true,
            'sort_order' => 10,
        ]);

        ActivityLog::record('company.sub_package.created', CompanyPortalContext::user(), $pkg, $company->id, [], $request);

        return back()->with('success', "Tenant sub-package \"{$pkg->name}\" created.");
    }

    public function destroySubPackage(SubscriptionPlan $plan)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company || (int) $plan->owner_company_id !== (int) $company->id, 404);

        $plan->delete();
        return back()->with('success', 'Sub-package removed.');
    }

    public function downloadInvoicePdf(Invoice $invoice, DocumentExportService $exportService)
    {
        $company = CompanyPortalContext::company();
        abort_if(!$company || (int) $invoice->company_id !== (int) $company->id, 404);

        $binary = $exportService->buildInvoicePdf($invoice, $company);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $invoice->invoice_number . '.pdf"',
        ]);
    }
}
