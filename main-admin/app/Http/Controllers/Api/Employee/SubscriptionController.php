<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\PaymentCheckoutSession;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use App\Services\BillingAndQuotaService;
use App\Services\DocumentExportService;
use App\Services\PaymentGatewayService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class SubscriptionController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly BillingAndQuotaService $billingService,
        private readonly PaymentGatewayService $paymentGateway,
        private readonly DocumentExportService $exportService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        /** @var Company $company */
        $company = $this->tenantContext->company();
        /** @var Employee $employee */
        $employee = $request->user();

        $plans = SubscriptionPlan::query()
            ->where('target_role', 'employee')
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('owner_company_id')->orWhere('owner_company_id', $company->id))
            ->orderByRaw('CASE WHEN owner_company_id IS NOT NULL THEN 0 ELSE 1 END ASC, sort_order ASC, price_monthly ASC')
            ->get([
                'id',
                'owner_company_id',
                'name',
                'slug',
                'tier',
                'description',
                'billing_interval',
                'custom_duration_days',
                'price_monthly',
                'price_quarterly',
                'price_yearly',
                'currency',
                'max_resume_downloads',
                'allow_ai_features',
                'support_level',
            ]);

        $activeSub = $this->billingService->activeSubscriberSubscription($company, $employee);

        $transactions = Transaction::query()
            ->with('invoice:id,transaction_id,invoice_number,subtotal,tax_amount,total_amount,currency,status,issued_at')
            ->where('company_id', $company->id)
            ->where('payer_type', $employee->getMorphClass())
            ->where('payer_id', $employee->id)
            ->latest('id')
            ->limit(25)
            ->get()
            ->map(fn (Transaction $txn) => [
                'id' => $txn->id,
                'order_reference' => $txn->order_reference,
                'gateway' => $txn->gateway,
                'gateway_txn_id' => $txn->gateway_txn_id,
                'amount' => (float) $txn->amount,
                'tax_amount' => (float) $txn->tax_amount,
                'total_amount' => (float) $txn->total_amount,
                'currency' => $txn->currency,
                'status' => $txn->status,
                'purpose' => $txn->purpose,
                'plan_name' => $txn->payload['plan_name'] ?? null,
                'billing_cycle' => $txn->payload['billing_cycle'] ?? null,
                'paid_at' => $txn->paid_at?->toIso8601String(),
                'invoice' => $txn->invoice ? [
                    'id' => $txn->invoice->id,
                    'invoice_number' => $txn->invoice->invoice_number,
                    'status' => $txn->invoice->status,
                    'issued_at' => $txn->invoice->issued_at?->toIso8601String(),
                    'pdf_url' => '/api/employee/subscription/invoices/'.$txn->invoice->id.'/pdf',
                ] : null,
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'is_premium' => (bool) $employee->is_premium,
                'plans' => $plans,
                'active_subscription' => $activeSub ? [
                    'id' => $activeSub->id,
                    'plan_id' => $activeSub->plan_id,
                    'plan_name' => $activeSub->plan?->name,
                    'tier' => $activeSub->plan?->tier,
                    'billing_cycle' => $activeSub->billing_cycle,
                    'gateway' => $activeSub->gateway,
                    'status' => $activeSub->status,
                    'auto_renew' => (bool) $activeSub->auto_renew,
                    'starts_at' => $activeSub->starts_at?->toIso8601String(),
                    'ends_at' => $activeSub->ends_at?->toIso8601String(),
                    'cancelled_at' => $activeSub->cancelled_at?->toIso8601String(),
                    'entitlement_snapshot' => $activeSub->entitlement_snapshot,
                ] : null,
                'transactions' => $transactions,
                'payment_gateways' => $this->paymentGateway->getPublicGatewaysSummary(),
            ],
        ]);
    }

    public function checkout(Request $request): JsonResponse
    {
        /** @var Company $company */
        $company = $this->tenantContext->company();
        /** @var Employee $employee */
        $employee = $request->user();

        $validated = $request->validate([
            'plan_id' => 'required|integer|exists:subscription_plans,id',
            'billing_cycle' => 'required|in:'.implode(',', SubscriptionPlan::INTERVALS),
            'gateway' => 'required|in:stripe,razorpay',
            'return_base_url' => 'nullable|string|max:300',
        ]);

        $plan = SubscriptionPlan::query()
            ->where('target_role', 'employee')
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('owner_company_id')->orWhere('owner_company_id', $company->id))
            ->findOrFail((int) $validated['plan_id']);

        $activeSub = $this->billingService->activeSubscriberSubscription($company, $employee);
        $actionType = ($activeSub && (int) $activeSub->plan_id !== (int) $plan->id) ? 'switch' : 'activate';
        $gateway = $validated['gateway'];

        $returnBase = $this->resolveTenantReturnUrl($request, $company, $validated['return_base_url'] ?? '/employee/subscription');

        try {
            $result = $this->paymentGateway->initiateSubscriptionCheckout(
                company: $company,
                plan: $plan,
                billingCycle: $validated['billing_cycle'],
                actionType: $actionType,
                successUrl: $returnBase.'?session_token={SESSION_TOKEN}&gateway=stripe&stripe_session_id={CHECKOUT_SESSION_ID}',
                cancelUrl: $returnBase.'?stripe=cancelled',
                gateway: $gateway,
                subscriber: $employee,
            );
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        /** @var PaymentCheckoutSession $session */
        $session = $result['checkout_session'];

        return response()->json([
            'success' => true,
            'message' => ucfirst($gateway).' checkout session created.',
            'data' => [
                'session_token' => $session->session_token,
                'gateway' => $gateway,
                'mode' => $result['mode'],
                'checkout_url' => $gateway === 'stripe' && $result['mode'] === 'live' ? $result['redirect_url'] : null,
                'amount' => (float) $session->amount,
                'tax_amount' => (float) $session->tax_amount,
                'total_amount' => (float) $session->total_amount,
                'currency' => $session->currency,
                'plan' => [
                    'id' => $plan->id,
                    'name' => $plan->name,
                    'billing_cycle' => $session->billing_cycle,
                ],
                'razorpay' => $result['razorpay_payload'] ?? null,
                'prefill' => [
                    'name' => $employee->fullname,
                    'email' => $employee->email,
                    'contact' => $employee->mobile_number,
                ],
            ],
        ], 201);
    }

    public function verify(Request $request): JsonResponse
    {
        /** @var Company $company */
        $company = $this->tenantContext->company();
        /** @var Employee $employee */
        $employee = $request->user();

        $validated = $request->validate([
            'session_token' => 'required|string|max:64',
            'outcome' => 'nullable|in:paid,failed,cancelled',
            'payment_method' => 'nullable|string|max:40',
            'stripe_session_id' => 'nullable|string|max:160',
            'razorpay_order_id' => 'nullable|string|max:140',
            'razorpay_payment_id' => 'nullable|string|max:140',
            'razorpay_signature' => 'nullable|string|max:255',
        ]);

        $session = PaymentCheckoutSession::query()
            ->where('session_token', $validated['session_token'])
            ->where('company_id', $company->id)
            ->where('subscriber_type', $employee->getMorphClass())
            ->where('subscriber_id', $employee->id)
            ->with('plan')
            ->firstOrFail();

        try {
            if ($session->gateway === 'razorpay' && $session->mode === 'live') {
                if (empty($validated['razorpay_order_id']) || empty($validated['razorpay_payment_id']) || empty($validated['razorpay_signature'])) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Missing Razorpay payment signature fields.',
                    ], 422);
                }

                $result = $this->paymentGateway->completeRazorpayPayment(
                    $session,
                    $validated['razorpay_order_id'],
                    $validated['razorpay_payment_id'],
                    $validated['razorpay_signature'],
                );
            } elseif ($session->gateway === 'stripe' && $session->mode === 'live') {
                $result = $this->paymentGateway->completeStripeReturnSession(
                    $session,
                    $validated['stripe_session_id'] ?? null,
                );
            } else {
                $result = $this->paymentGateway->processSandboxOutcome(
                    $session,
                    $validated['outcome'] ?? 'paid',
                    $validated['payment_method'] ?? ($session->gateway === 'razorpay' ? 'upi_test' : '4242'),
                );
            }
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        if (($result['status'] ?? null) !== 'completed') {
            return response()->json([
                'success' => false,
                'status' => $result['status'] ?? 'pending',
                'message' => ($result['status'] ?? '') === 'failed'
                    ? 'Payment failed. Your subscription has not changed.'
                    : 'Checkout was not completed.',
            ], ($result['status'] ?? '') === 'failed' ? 422 : 200);
        }

        $activeSub = $this->billingService->activeSubscriberSubscription($company, $employee->fresh());

        return response()->json([
            'success' => true,
            'message' => 'Subscription activated via '.ucfirst($session->gateway).'.',
            'data' => [
                'already_completed' => (bool) ($result['already_completed'] ?? false),
                'subscription' => $activeSub ? [
                    'id' => $activeSub->id,
                    'plan_id' => $activeSub->plan_id,
                    'plan_name' => $activeSub->plan?->name,
                    'billing_cycle' => $activeSub->billing_cycle,
                    'gateway' => $activeSub->gateway,
                    'status' => $activeSub->status,
                    'ends_at' => $activeSub->ends_at?->toIso8601String(),
                ] : null,
                'invoice_number' => $result['invoice']->invoice_number ?? ($result['checkout_session']->payload['invoice_number'] ?? null),
            ],
        ]);
    }

    public function cancel(Request $request): JsonResponse
    {
        /** @var Company $company */
        $company = $this->tenantContext->company();
        /** @var Employee $employee */
        $employee = $request->user();

        $sub = $this->billingService->cancelSubscriberSubscription($company, $employee, $request->boolean('immediate'));
        if (! $sub) {
            return response()->json([
                'success' => false,
                'message' => 'No active candidate subscription found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => $request->boolean('immediate')
                ? 'Candidate subscription cancelled immediately.'
                : 'Auto-renewal disabled cleanly. Your access continues until '.($sub->ends_at?->format('d M Y') ?? 'period end').'.',
            'data' => [
                'id' => $sub->id,
                'status' => $sub->status,
                'auto_renew' => (bool) $sub->auto_renew,
                'ends_at' => $sub->ends_at?->toIso8601String(),
            ],
        ]);
    }

    public function downloadInvoicePdf(Request $request, int $invoiceId)
    {
        /** @var Company $company */
        $company = $this->tenantContext->company();
        /** @var Employee $employee */
        $employee = $request->user();

        $invoice = Invoice::query()
            ->with(['transaction', 'subscription'])
            ->where('company_id', $company->id)
            ->findOrFail($invoiceId);

        $ownsTransaction = $invoice->transaction
            && $invoice->transaction->payer_type === $employee->getMorphClass()
            && (int) $invoice->transaction->payer_id === (int) $employee->id;
        $ownsSubscription = $invoice->subscription
            && $invoice->subscription->subscriber_type === $employee->getMorphClass()
            && (int) $invoice->subscription->subscriber_id === (int) $employee->id;

        if (! $ownsTransaction && ! $ownsSubscription) {
            return response()->json([
                'success' => false,
                'message' => 'Invoice not found.',
            ], 404);
        }

        $binary = $this->exportService->buildInvoicePdf($invoice, $company);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$invoice->invoice_number.'.pdf"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function resolveTenantReturnUrl(Request $request, Company $company, string $rawPath): string
    {
        $path = '/employee/subscription';
        $trimmed = trim($rawPath);
        if (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//')) {
            $path = explode('?', $trimmed, 2)[0] ?: '/employee/subscription';
        }

        $scheme = $request->getScheme() ?: 'https';
        $host = $company->subdomain ?: $request->getHost();

        return "{$scheme}://{$host}{$path}";
    }
}
