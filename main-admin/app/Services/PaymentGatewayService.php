<?php

namespace App\Services;

use App\Models\Company;
use App\Models\PaymentCheckoutSession;
use App\Models\PaymentGatewayConfig;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class PaymentGatewayService
{
    public function __construct(
        private readonly BillingAndQuotaService $billingService,
        private readonly StripeBillingService $stripeService,
    ) {}

    public function getStripeConfig(): array
    {
        $dbConfig = Schema::hasTable('payment_gateway_configs')
            ? PaymentGatewayConfig::where('provider', 'stripe')->first()
            : null;

        $envPublic = (string) config('services.stripe.key', '');
        $envSecret = (string) config('services.stripe.secret', '');
        $envWebhook = (string) config('services.stripe.webhook_secret', '');

        $publicKey = ($dbConfig && $dbConfig->public_key) ? (string) $dbConfig->public_key : $envPublic;
        $secretKey = ($dbConfig && $dbConfig->decryptSecretKey()) ? (string) $dbConfig->decryptSecretKey() : $envSecret;
        $webhookSecret = ($dbConfig && $dbConfig->decryptWebhookSecret()) ? (string) $dbConfig->decryptWebhookSecret() : $envWebhook;

        $liveConfigured = $secretKey !== '';
        $mode = ($dbConfig && ($dbConfig->mode !== PaymentGatewayConfig::MODE_SANDBOX || $dbConfig->secret_key_encrypted || $envSecret === ''))
            ? $dbConfig->mode
            : ($liveConfigured ? PaymentGatewayConfig::MODE_LIVE : PaymentGatewayConfig::MODE_SANDBOX);
        if ($mode === PaymentGatewayConfig::MODE_LIVE && ! $liveConfigured) {
            $mode = PaymentGatewayConfig::MODE_SANDBOX;
        }

        return [
            'provider' => 'stripe',
            'display_name' => $dbConfig?->display_name ?: 'Stripe Payment Gateway',
            'is_enabled' => $dbConfig ? (bool) $dbConfig->is_enabled : true,
            'mode' => $mode,
            'live_configured' => $liveConfigured,
            'public_key' => $publicKey !== '' ? $publicKey : null,
            'secret_key' => $secretKey !== '' ? $secretKey : null,
            'webhook_secret' => $webhookSecret !== '' ? $webhookSecret : null,
            'has_saved_secret' => $dbConfig ? (bool) $dbConfig->secret_key_encrypted : ($envSecret !== ''),
            'has_saved_webhook_secret' => $dbConfig ? (bool) $dbConfig->webhook_secret_encrypted : ($envWebhook !== ''),
            'tax_rate' => $dbConfig ? (float) $dbConfig->tax_rate : 0.18,
            'currency' => $dbConfig?->currency ?: 'INR',
        ];
    }

    public function saveStripeConfig(array $data, ?int $adminId = null): PaymentGatewayConfig
    {
        $existing = PaymentGatewayConfig::where('provider', 'stripe')->first();

        $mode = in_array($data['mode'] ?? 'sandbox', [PaymentGatewayConfig::MODE_SANDBOX, PaymentGatewayConfig::MODE_LIVE], true)
            ? (string) $data['mode']
            : PaymentGatewayConfig::MODE_SANDBOX;

        $secretEncrypted = $existing?->secret_key_encrypted;
        if (! empty($data['clear_keys'])) {
            $secretEncrypted = null;
        } elseif (! empty($data['secret_key'])) {
            $secretEncrypted = Crypt::encryptString(trim((string) $data['secret_key']));
        }

        $webhookEncrypted = $existing?->webhook_secret_encrypted;
        if (! empty($data['clear_keys'])) {
            $webhookEncrypted = null;
        } elseif (! empty($data['webhook_secret'])) {
            $webhookEncrypted = Crypt::encryptString(trim((string) $data['webhook_secret']));
        }

        return PaymentGatewayConfig::updateOrCreate(
            ['provider' => 'stripe'],
            [
                'display_name' => 'Stripe Payment Gateway',
                'mode' => $mode,
                'is_enabled' => (bool) ($data['is_enabled'] ?? true),
                'public_key' => ! empty($data['clear_keys'])
                    ? null
                    : ($data['public_key'] ?? $existing?->public_key),
                'secret_key_encrypted' => $secretEncrypted,
                'webhook_secret_encrypted' => $webhookEncrypted,
                'currency' => strtoupper((string) ($data['currency'] ?? $existing?->currency ?? 'INR')),
                'tax_rate' => isset($data['tax_rate']) ? (float) $data['tax_rate'] : (float) ($existing?->tax_rate ?? 0.18),
                'updated_by' => $adminId,
            ]
        );
    }

    /**
     * Initiate a company subscription activation or plan switch via Stripe Live API or the built-in Stripe Sandbox Gateway.
     */
    public function initiateSubscriptionCheckout(
        Company $company,
        SubscriptionPlan $plan,
        string $billingCycle = 'monthly',
        string $actionType = 'activate',
        ?string $successUrl = null,
        ?string $cancelUrl = null,
    ): array {
        $config = $this->getStripeConfig();
        if (! $config['is_enabled']) {
            throw new RuntimeException('Stripe payment gateway is currently disabled by platform administration.');
        }

        $cycle = in_array($billingCycle, SubscriptionPlan::INTERVALS, true) ? $billingCycle : 'monthly';
        $action = $actionType === 'switch' ? 'switch' : 'activate';
        $taxRate = (float) $config['tax_rate'];
        $subtotal = $plan->priceForInterval($cycle);
        $taxAmount = round($subtotal * $taxRate, 2);
        $totalAmount = round($subtotal + $taxAmount, 2);
        $currency = strtoupper($plan->currency ?: $config['currency'] ?: 'INR');

        $sessionToken = 'pay_'.Str::random(32);

        $checkoutSession = PaymentCheckoutSession::create([
            'session_token' => $sessionToken,
            'company_id' => $company->id,
            'subscription_plan_id' => $plan->id,
            'billing_cycle' => $cycle,
            'action_type' => $action,
            'gateway' => 'stripe',
            'mode' => $config['mode'],
            'amount' => $subtotal,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
            'currency' => $currency,
            'status' => PaymentCheckoutSession::STATUS_PENDING,
            'payload' => [
                'plan_name' => $plan->name,
                'action_type' => $action,
                'tax_rate' => $taxRate,
            ],
        ]);

        if ($config['mode'] === PaymentGatewayConfig::MODE_LIVE && ! empty($config['secret_key'])) {
            $resolvedSuccessUrl = $successUrl ?: (route('company.subscription.gateway.verify', $sessionToken).'?stripe_session_id={CHECKOUT_SESSION_ID}');
            $resolvedCancelUrl = $cancelUrl ?: (route('company.subscription.index').'?stripe=cancelled');

            $stripeSession = $this->stripeService->createCheckoutSession(
                company: $company,
                plan: $plan,
                billingInterval: $cycle,
                successUrl: $resolvedSuccessUrl,
                cancelUrl: $resolvedCancelUrl,
                secretKeyOverride: $config['secret_key'],
                actionType: $action,
                checkoutSessionToken: $sessionToken,
                taxAmount: $taxAmount,
            );

            $checkoutSession->update([
                'external_session_id' => $stripeSession['session_id'] ?? null,
            ]);

            if (empty($stripeSession['checkout_url'])) {
                throw new RuntimeException('Stripe did not return a hosted checkout URL.');
            }

            return [
                'mode' => PaymentGatewayConfig::MODE_LIVE,
                'redirect_url' => $stripeSession['checkout_url'],
                'checkout_session' => $checkoutSession->fresh(),
            ];
        }

        return [
            'mode' => PaymentGatewayConfig::MODE_SANDBOX,
            'redirect_url' => route('company.subscription.gateway', $sessionToken),
            'checkout_session' => $checkoutSession->fresh(),
        ];
    }

    /**
     * Complete or fail a sandbox Stripe checkout session idempotently and activate/switch the company subscription.
     */
    public function processSandboxOutcome(
        PaymentCheckoutSession $session,
        string $outcome = 'paid',
        ?string $cardLast4 = '4242',
    ): array {
        if (! in_array($outcome, ['paid', 'failed', 'cancelled'], true)) {
            throw new InvalidArgumentException('Unsupported payment outcome.');
        }

        return DB::transaction(function () use ($session, $outcome, $cardLast4) {
            /** @var PaymentCheckoutSession $locked */
            $locked = PaymentCheckoutSession::whereKey($session->id)
                ->with(['company', 'plan'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === PaymentCheckoutSession::STATUS_COMPLETED) {
                return [
                    'status' => 'completed',
                    'already_completed' => true,
                    'checkout_session' => $locked,
                ];
            }

            if ($outcome !== 'paid') {
                $locked->update([
                    'status' => $outcome === 'failed'
                        ? PaymentCheckoutSession::STATUS_FAILED
                        : PaymentCheckoutSession::STATUS_CANCELLED,
                    'completed_at' => now(),
                ]);

                if ($outcome === 'failed') {
                    Transaction::create([
                        'company_id' => $locked->company_id,
                        'payer_type' => Company::class,
                        'payer_id' => $locked->company_id,
                        'gateway' => 'stripe',
                        'gateway_txn_id' => 'cs_fail_'.Str::random(14),
                        'order_reference' => 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(8)),
                        'amount' => (float) $locked->amount,
                        'tax_amount' => (float) $locked->tax_amount,
                        'total_amount' => (float) $locked->total_amount,
                        'currency' => $locked->currency ?: 'INR',
                        'status' => Transaction::STATUS_FAILED,
                        'purpose' => $locked->action_type === 'switch' ? 'subscription_plan_change' : 'company_subscription',
                        'payload' => ['mode' => 'sandbox', 'plan_name' => $locked->plan?->name, 'reason' => 'Simulated card decline'],
                    ]);
                }

                return [
                    'status' => $locked->status,
                    'already_completed' => false,
                    'checkout_session' => $locked->fresh(),
                ];
            }

            $company = $locked->company;
            $plan = $locked->plan;
            if (! $company || ! $plan) {
                throw new RuntimeException('Checkout session references a missing company or subscription plan.');
            }

            $externalSessionId = $locked->external_session_id ?: ('cs_test_'.Str::random(20));
            $stripeSubId = 'sub_test_'.Str::random(16);
            $txnId = 'pi_test_'.Str::random(18);
            $taxRate = (float) ($locked->payload['tax_rate'] ?? 0.18);

            if ($locked->action_type === 'switch') {
                $bundle = $this->billingService->upgradeOrDowngradeCompanyPlan(
                    company: $company,
                    newPlan: $plan,
                    billingCycle: $locked->billing_cycle,
                    gateway: 'stripe',
                    gatewayTxnId: $txnId,
                    stripeSubscriptionId: $stripeSubId,
                );
            } else {
                $bundle = $this->billingService->assignPlanToCompany(
                    company: $company,
                    plan: $plan,
                    billingCycle: $locked->billing_cycle,
                    gateway: 'stripe',
                    gatewayTxnId: $txnId,
                    taxRate: $taxRate,
                    stripeSubscriptionId: $stripeSubId,
                    stripeCheckoutSessionId: $externalSessionId,
                    extraMetadata: [
                        'checkout_mode' => 'sandbox',
                        'card_last4' => $cardLast4 ?: '4242',
                    ],
                );
            }

            $locked->update([
                'external_session_id' => $externalSessionId,
                'status' => PaymentCheckoutSession::STATUS_COMPLETED,
                'completed_at' => now(),
                'payload' => array_merge((array) $locked->payload, [
                    'card_last4' => $cardLast4 ?: '4242',
                    'invoice_number' => $bundle['invoice']->invoice_number,
                    'subscription_id' => $bundle['subscription']->id,
                ]),
            ]);

            return [
                'status' => 'completed',
                'already_completed' => false,
                'checkout_session' => $locked->fresh(),
                'subscription' => $bundle['subscription'],
                'transaction' => $bundle['transaction'],
                'invoice' => $bundle['invoice'],
            ];
        });
    }

    /**
     * Create a live Stripe Checkout Session for an existing pending gateway session and return checkout.stripe.com URL.
     */
    public function redirectSessionToStripe(PaymentCheckoutSession $session): string
    {
        $config = $this->getStripeConfig();
        if (! $config['is_enabled']) {
            throw new RuntimeException('Stripe payment gateway is currently disabled by platform administration.');
        }

        if (empty($config['secret_key'])) {
            throw new RuntimeException('Stripe Secret Key is not set yet. Configure STRIPE_SECRET in main-admin/.env or in Super Admin -> Billing so payments redirect to checkout.stripe.com.');
        }

        $session->loadMissing(['company', 'plan']);
        if (! $session->company || ! $session->plan) {
            throw new RuntimeException('Checkout session references a missing company or subscription plan.');
        }

        $stripeSession = $this->stripeService->createCheckoutSession(
            company: $session->company,
            plan: $session->plan,
            billingInterval: $session->billing_cycle,
            successUrl: route('company.subscription.gateway.verify', $session->session_token).'?stripe_session_id={CHECKOUT_SESSION_ID}',
            cancelUrl: route('company.subscription.index').'?stripe=cancelled',
            secretKeyOverride: $config['secret_key'],
            actionType: $session->action_type,
            checkoutSessionToken: $session->session_token,
            taxAmount: (float) $session->tax_amount,
        );

        if (empty($stripeSession['checkout_url'])) {
            throw new RuntimeException('Stripe did not return a hosted checkout URL.');
        }

        $session->update([
            'mode' => PaymentGatewayConfig::MODE_LIVE,
            'external_session_id' => $stripeSession['session_id'] ?? $session->external_session_id,
        ]);

        return (string) $stripeSession['checkout_url'];
    }

    /**
     * Verify a company returning from checkout.stripe.com and idempotently activate/switch its subscription.
     */
    public function completeStripeReturnSession(PaymentCheckoutSession $session, ?string $stripeSessionId = null): array
    {
        $config = $this->getStripeConfig();
        $secretKey = (string) ($config['secret_key'] ?? '');
        $externalId = trim((string) ($stripeSessionId ?: $session->external_session_id));

        if ($externalId === '' || $secretKey === '') {
            return [
                'status' => $session->status,
                'already_completed' => $session->status === PaymentCheckoutSession::STATUS_COMPLETED,
                'checkout_session' => $session,
            ];
        }

        $stripeObj = $this->stripeService->retrieveCheckoutSession($externalId, $secretKey);
        $paymentStatus = (string) ($stripeObj['payment_status'] ?? '');
        $checkoutStatus = (string) ($stripeObj['status'] ?? '');

        if (! in_array($paymentStatus, ['paid', 'no_payment_required'], true) && $checkoutStatus !== 'complete') {
            return [
                'status' => 'pending',
                'already_completed' => false,
                'checkout_session' => $session,
            ];
        }

        return DB::transaction(function () use ($session, $stripeObj, $externalId) {
            /** @var PaymentCheckoutSession $locked */
            $locked = PaymentCheckoutSession::whereKey($session->id)
                ->with(['company', 'plan'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === PaymentCheckoutSession::STATUS_COMPLETED) {
                return [
                    'status' => 'completed',
                    'already_completed' => true,
                    'checkout_session' => $locked,
                ];
            }

            $txnId = (string) ($stripeObj['payment_intent'] ?? $stripeObj['subscription'] ?? $externalId);
            $stripeSubId = isset($stripeObj['subscription']) ? (string) $stripeObj['subscription'] : null;

            if ($txnId !== '' && Transaction::where('company_id', $locked->company_id)->where('gateway_txn_id', $txnId)->exists()) {
                $locked->update([
                    'external_session_id' => $externalId,
                    'status' => PaymentCheckoutSession::STATUS_COMPLETED,
                    'completed_at' => now(),
                ]);

                return [
                    'status' => 'completed',
                    'already_completed' => true,
                    'checkout_session' => $locked->fresh(),
                ];
            }

            $company = $locked->company;
            $plan = $locked->plan;
            if (! $company || ! $plan) {
                throw new RuntimeException('Checkout session references a missing company or subscription plan.');
            }

            $taxRate = (float) ($locked->payload['tax_rate'] ?? 0.18);
            if ($locked->action_type === 'switch') {
                $bundle = $this->billingService->upgradeOrDowngradeCompanyPlan(
                    company: $company,
                    newPlan: $plan,
                    billingCycle: $locked->billing_cycle,
                    gateway: 'stripe',
                    gatewayTxnId: $txnId,
                    stripeSubscriptionId: $stripeSubId,
                );
            } else {
                $bundle = $this->billingService->assignPlanToCompany(
                    company: $company,
                    plan: $plan,
                    billingCycle: $locked->billing_cycle,
                    gateway: 'stripe',
                    gatewayTxnId: $txnId,
                    taxRate: $taxRate,
                    stripeSubscriptionId: $stripeSubId,
                    stripeCheckoutSessionId: $externalId,
                    extraMetadata: [
                        'checkout_mode' => 'live_return',
                    ],
                );
            }

            $locked->update([
                'external_session_id' => $externalId,
                'status' => PaymentCheckoutSession::STATUS_COMPLETED,
                'completed_at' => now(),
                'payload' => array_merge((array) $locked->payload, [
                    'invoice_number' => $bundle['invoice']->invoice_number,
                    'subscription_id' => $bundle['subscription']->id,
                ]),
            ]);

            return [
                'status' => 'completed',
                'already_completed' => false,
                'checkout_session' => $locked->fresh(),
                'subscription' => $bundle['subscription'],
                'transaction' => $bundle['transaction'],
                'invoice' => $bundle['invoice'],
            ];
        });
    }
}
