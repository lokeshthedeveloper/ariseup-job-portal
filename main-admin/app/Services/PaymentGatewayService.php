<?php

namespace App\Services;

use App\Models\Company;
use App\Models\PaymentCheckoutSession;
use App\Models\PaymentGatewayConfig;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class PaymentGatewayService
{
    public const PROVIDERS = ['stripe', 'razorpay'];

    public function __construct(
        private readonly BillingAndQuotaService $billingService,
        private readonly StripeBillingService $stripeService,
        private readonly RazorpayBillingService $razorpayService,
    ) {}

    public function getGatewayConfig(string $provider): array
    {
        if (! in_array($provider, self::PROVIDERS, true)) {
            throw new InvalidArgumentException("Unsupported payment gateway [{$provider}].");
        }

        $dbConfig = Schema::hasTable('payment_gateway_configs')
            ? PaymentGatewayConfig::where('provider', $provider)->first()
            : null;

        $envEnabled = (bool) config("services.{$provider}.enabled", true);
        $envPublic = (string) config("services.{$provider}.key", '');
        $envSecret = (string) config("services.{$provider}.secret", '');
        $envWebhook = (string) config("services.{$provider}.webhook_secret", '');

        $publicKey = ($dbConfig && $dbConfig->public_key) ? (string) $dbConfig->public_key : $envPublic;
        $secretKey = ($dbConfig && $dbConfig->decryptSecretKey()) ? (string) $dbConfig->decryptSecretKey() : $envSecret;
        $webhookSecret = ($dbConfig && $dbConfig->decryptWebhookSecret()) ? (string) $dbConfig->decryptWebhookSecret() : $envWebhook;

        $liveConfigured = $provider === 'razorpay'
            ? ($publicKey !== '' && $secretKey !== '')
            : ($secretKey !== '');
        $envLiveConfigured = $provider === 'razorpay'
            ? ($envPublic !== '' && $envSecret !== '')
            : ($envSecret !== '');

        $mode = ($dbConfig && ($dbConfig->mode !== PaymentGatewayConfig::MODE_SANDBOX || $dbConfig->secret_key_encrypted || ! $envLiveConfigured))
            ? $dbConfig->mode
            : ($liveConfigured ? PaymentGatewayConfig::MODE_LIVE : PaymentGatewayConfig::MODE_SANDBOX);
        if ($mode === PaymentGatewayConfig::MODE_LIVE && ! $liveConfigured) {
            $mode = PaymentGatewayConfig::MODE_SANDBOX;
        }

        $dbEnabled = $dbConfig ? (bool) $dbConfig->is_enabled : true;

        return [
            'provider' => $provider,
            'display_name' => $dbConfig?->display_name ?: ($provider === 'razorpay' ? 'Razorpay Payment Gateway' : 'Stripe Payment Gateway'),
            'env_enabled' => $envEnabled,
            'db_enabled' => $dbEnabled,
            'is_enabled' => $envEnabled && $dbEnabled,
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

    public function getStripeConfig(): array
    {
        return $this->getGatewayConfig('stripe');
    }

    public function getRazorpayConfig(): array
    {
        return $this->getGatewayConfig('razorpay');
    }

    public function getPublicGatewaysSummary(): array
    {
        $out = [];
        foreach (self::PROVIDERS as $provider) {
            $cfg = $this->getGatewayConfig($provider);
            $out[$provider] = [
                'provider' => $provider,
                'display_name' => $cfg['display_name'],
                'is_enabled' => $cfg['is_enabled'],
                'env_enabled' => $cfg['env_enabled'],
                'mode' => $cfg['mode'],
                'live_configured' => $cfg['live_configured'],
                'public_key' => $cfg['public_key'],
                'currency' => $cfg['currency'],
                'tax_rate' => $cfg['tax_rate'],
            ];
        }

        return $out;
    }

    public function saveGatewayConfig(string $provider, array $data, ?int $adminId = null): PaymentGatewayConfig
    {
        if (! in_array($provider, self::PROVIDERS, true)) {
            throw new InvalidArgumentException("Unsupported payment gateway [{$provider}].");
        }

        $existing = PaymentGatewayConfig::where('provider', $provider)->first();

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

        $displayName = $provider === 'razorpay' ? 'Razorpay Payment Gateway' : 'Stripe Payment Gateway';

        return PaymentGatewayConfig::updateOrCreate(
            ['provider' => $provider],
            [
                'display_name' => $displayName,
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

    public function saveStripeConfig(array $data, ?int $adminId = null): PaymentGatewayConfig
    {
        return $this->saveGatewayConfig('stripe', $data, $adminId);
    }

    public function saveRazorpayConfig(array $data, ?int $adminId = null): PaymentGatewayConfig
    {
        return $this->saveGatewayConfig('razorpay', $data, $adminId);
    }

    /**
     * Initiate a company or employee subscription checkout via Stripe or Razorpay.
     */
    public function initiateSubscriptionCheckout(
        Company $company,
        SubscriptionPlan $plan,
        string $billingCycle = 'monthly',
        string $actionType = 'activate',
        ?string $successUrl = null,
        ?string $cancelUrl = null,
        string $gateway = 'stripe',
        ?Model $subscriber = null,
    ): array {
        if (! in_array($gateway, self::PROVIDERS, true)) {
            throw new InvalidArgumentException("Unsupported payment gateway [{$gateway}].");
        }

        $config = $this->getGatewayConfig($gateway);
        if (! $config['is_enabled']) {
            $reason = ! $config['env_enabled']
                ? 'disabled in environment configuration ('.strtoupper($gateway).'_ENABLED=false).'
                : 'currently disabled by platform administration.';

            throw new RuntimeException(ucfirst($gateway).' payment gateway is '.$reason);
        }

        $effectiveSubscriber = $subscriber ?: $company;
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
            'subscriber_type' => $effectiveSubscriber->getMorphClass(),
            'subscriber_id' => $effectiveSubscriber->getKey(),
            'subscription_plan_id' => $plan->id,
            'billing_cycle' => $cycle,
            'action_type' => $action,
            'gateway' => $gateway,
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

        if ($gateway === 'razorpay') {
            $orderId = null;
            if ($config['mode'] === PaymentGatewayConfig::MODE_LIVE && $config['live_configured']) {
                $rzpOrder = $this->razorpayService->createOrder(
                    company: $company,
                    plan: $plan,
                    billingInterval: $cycle,
                    subscriber: $effectiveSubscriber,
                    keyIdOverride: $config['public_key'],
                    secretKeyOverride: $config['secret_key'],
                    actionType: $action,
                    checkoutSessionToken: $sessionToken,
                    taxAmount: $taxAmount,
                    currencyOverride: $currency,
                );
                $orderId = $rzpOrder['order_id'] ?? null;
                if (! $orderId) {
                    throw new RuntimeException('Razorpay did not return a valid order ID.');
                }
            } else {
                $orderId = 'order_test_'.Str::random(14);
            }

            $checkoutSession->update([
                'external_session_id' => $orderId,
                'razorpay_order_id' => $orderId,
            ]);

            return [
                'gateway' => 'razorpay',
                'mode' => $config['mode'],
                'redirect_url' => route('company.subscription.gateway', $sessionToken),
                'checkout_session' => $checkoutSession->fresh(),
                'razorpay_payload' => [
                    'key_id' => $config['mode'] === PaymentGatewayConfig::MODE_LIVE ? $config['public_key'] : null,
                    'order_id' => $orderId,
                    'amount_paise' => (int) round($totalAmount * 100),
                    'amount' => $subtotal,
                    'tax_amount' => $taxAmount,
                    'total_amount' => $totalAmount,
                    'currency' => $currency,
                    'name' => $company->name,
                    'description' => "{$plan->name} (".ucfirst($cycle).')',
                ],
            ];
        }

        if ($config['mode'] === PaymentGatewayConfig::MODE_LIVE && ! empty($config['secret_key'])) {
            $resolvedSuccessUrl = $successUrl
                ? str_replace('{SESSION_TOKEN}', $sessionToken, $successUrl)
                : (route('company.subscription.gateway.verify', $sessionToken).'?stripe_session_id={CHECKOUT_SESSION_ID}');
            $resolvedCancelUrl = $cancelUrl
                ? str_replace('{SESSION_TOKEN}', $sessionToken, $cancelUrl)
                : (route('company.subscription.index').'?stripe=cancelled');

            $stripeSession = $this->stripeService->createCheckoutSession(
                company: $company,
                plan: $plan,
                billingInterval: $cycle,
                successUrl: $resolvedSuccessUrl,
                cancelUrl: $resolvedCancelUrl,
                subscriber: $effectiveSubscriber,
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
                'gateway' => 'stripe',
                'mode' => PaymentGatewayConfig::MODE_LIVE,
                'redirect_url' => $stripeSession['checkout_url'],
                'checkout_session' => $checkoutSession->fresh(),
            ];
        }

        return [
            'gateway' => 'stripe',
            'mode' => PaymentGatewayConfig::MODE_SANDBOX,
            'redirect_url' => route('company.subscription.gateway', $sessionToken),
            'checkout_session' => $checkoutSession->fresh(),
        ];
    }

    /**
     * Complete or fail a sandbox Stripe or Razorpay checkout session idempotently.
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
                ->with(['company', 'plan', 'subscriber'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === PaymentCheckoutSession::STATUS_COMPLETED) {
                return [
                    'status' => 'completed',
                    'already_completed' => true,
                    'checkout_session' => $locked,
                ];
            }

            $gateway = $locked->gateway ?: 'stripe';

            if ($outcome !== 'paid') {
                $locked->update([
                    'status' => $outcome === 'failed'
                        ? PaymentCheckoutSession::STATUS_FAILED
                        : PaymentCheckoutSession::STATUS_CANCELLED,
                    'completed_at' => now(),
                ]);

                if ($outcome === 'failed') {
                    $payer = $locked->subscriber ?: $locked->company;
                    Transaction::create([
                        'company_id' => $locked->company_id,
                        'payer_type' => $payer?->getMorphClass() ?? Company::class,
                        'payer_id' => $payer?->getKey() ?? $locked->company_id,
                        'gateway' => $gateway,
                        'gateway_txn_id' => ($gateway === 'razorpay' ? 'pay_fail_' : 'cs_fail_').Str::random(14),
                        'order_reference' => 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(8)),
                        'amount' => (float) $locked->amount,
                        'tax_amount' => (float) $locked->tax_amount,
                        'total_amount' => (float) $locked->total_amount,
                        'currency' => $locked->currency ?: 'INR',
                        'status' => Transaction::STATUS_FAILED,
                        'purpose' => $locked->action_type === 'switch' ? 'subscription_plan_change' : 'company_subscription',
                        'payload' => ['mode' => 'sandbox', 'gateway' => $gateway, 'plan_name' => $locked->plan?->name, 'reason' => 'Simulated payment failure'],
                    ]);
                }

                return [
                    'status' => $locked->status,
                    'already_completed' => false,
                    'checkout_session' => $locked->fresh(),
                ];
            }

            if ($gateway === 'razorpay') {
                $externalOrderId = $locked->razorpay_order_id ?: ('order_test_'.Str::random(14));
                $txnId = 'pay_test_'.Str::random(16);

                return $this->fulfillCheckoutSession($locked, 'razorpay', $txnId, [
                    'external_session_id' => $externalOrderId,
                    'razorpay_order_id' => $externalOrderId,
                    'razorpay_payment_id' => $txnId,
                    'extra_metadata' => [
                        'checkout_mode' => 'sandbox',
                        'payment_method' => $cardLast4 ?: 'upi_test',
                    ],
                ]);
            }

            $externalSessionId = $locked->external_session_id ?: ('cs_test_'.Str::random(20));
            $stripeSubId = 'sub_test_'.Str::random(16);
            $txnId = 'pi_test_'.Str::random(18);

            return $this->fulfillCheckoutSession($locked, 'stripe', $txnId, [
                'external_session_id' => $externalSessionId,
                'stripe_subscription_id' => $stripeSubId,
                'extra_metadata' => [
                    'checkout_mode' => 'sandbox',
                    'card_last4' => $cardLast4 ?: '4242',
                ],
            ]);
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

        $session->loadMissing(['company', 'plan', 'subscriber']);
        if (! $session->company || ! $session->plan) {
            throw new RuntimeException('Checkout session references a missing company or subscription plan.');
        }

        $stripeSession = $this->stripeService->createCheckoutSession(
            company: $session->company,
            plan: $session->plan,
            billingInterval: $session->billing_cycle,
            successUrl: route('company.subscription.gateway.verify', $session->session_token).'?stripe_session_id={CHECKOUT_SESSION_ID}',
            cancelUrl: route('company.subscription.index').'?stripe=cancelled',
            subscriber: $session->subscriber ?: $session->company,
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
     * Verify a company/employee returning from checkout.stripe.com and idempotently activate/switch subscription.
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
                ->with(['company', 'plan', 'subscriber'])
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

            return $this->fulfillCheckoutSession($locked, 'stripe', $txnId, [
                'external_session_id' => $externalId,
                'stripe_subscription_id' => $stripeSubId,
                'extra_metadata' => [
                    'checkout_mode' => 'live_return',
                ],
            ]);
        });
    }

    /**
     * Verify a Razorpay Checkout response and idempotently activate/switch subscription.
     */
    public function completeRazorpayPayment(
        PaymentCheckoutSession $session,
        string $razorpayOrderId,
        string $razorpayPaymentId,
        string $razorpaySignature,
    ): array {
        $config = $this->getRazorpayConfig();
        if (! $config['is_enabled']) {
            throw new RuntimeException('Razorpay payment gateway is currently disabled by platform administration.');
        }

        if ($session->mode === PaymentGatewayConfig::MODE_LIVE) {
            if ($session->razorpay_order_id && ! hash_equals((string) $session->razorpay_order_id, $razorpayOrderId)) {
                throw new RuntimeException('Razorpay order ID mismatch.');
            }

            $valid = $this->razorpayService->verifyPaymentSignature(
                $razorpayOrderId,
                $razorpayPaymentId,
                $razorpaySignature,
                $config['secret_key'],
            );
            if (! $valid) {
                throw new RuntimeException('Invalid Razorpay payment signature.');
            }
        }

        return DB::transaction(function () use ($session, $razorpayOrderId, $razorpayPaymentId) {
            /** @var PaymentCheckoutSession $locked */
            $locked = PaymentCheckoutSession::whereKey($session->id)
                ->with(['company', 'plan', 'subscriber'])
                ->lockForUpdate()
                ->firstOrFail();

            return $this->fulfillCheckoutSession($locked, 'razorpay', $razorpayPaymentId, [
                'external_session_id' => $razorpayOrderId,
                'razorpay_order_id' => $razorpayOrderId,
                'razorpay_payment_id' => $razorpayPaymentId,
                'extra_metadata' => [
                    'checkout_mode' => $locked->mode === PaymentGatewayConfig::MODE_LIVE ? 'live_verified' : 'sandbox',
                ],
            ]);
        });
    }

    private function fulfillCheckoutSession(
        PaymentCheckoutSession $locked,
        string $gateway,
        string $txnId,
        array $gatewayIds = [],
    ): array {
        if ($locked->status === PaymentCheckoutSession::STATUS_COMPLETED) {
            return [
                'status' => 'completed',
                'already_completed' => true,
                'checkout_session' => $locked,
            ];
        }

        $externalSessionId = $gatewayIds['external_session_id'] ?? $locked->external_session_id;
        $razorpayOrderId = $gatewayIds['razorpay_order_id'] ?? $locked->razorpay_order_id;
        $razorpayPaymentId = $gatewayIds['razorpay_payment_id'] ?? $locked->razorpay_payment_id;
        $stripeSubId = $gatewayIds['stripe_subscription_id'] ?? null;
        $extraMetadata = (array) ($gatewayIds['extra_metadata'] ?? []);

        if ($txnId !== '' && Transaction::where('company_id', $locked->company_id)->where('gateway_txn_id', $txnId)->exists()) {
            $locked->update([
                'external_session_id' => $externalSessionId,
                'razorpay_order_id' => $razorpayOrderId,
                'razorpay_payment_id' => $razorpayPaymentId,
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
        $subscriber = $locked->subscriber;

        if ($subscriber && ! ($subscriber instanceof Company)) {
            $bundle = $this->billingService->activateSubscriberPackage(
                company: $company,
                subscriber: $subscriber,
                plan: $plan,
                billingCycle: $locked->billing_cycle,
                gateway: $gateway,
                gatewayTxnId: $txnId,
                taxRate: $taxRate,
                stripeSubscriptionId: $stripeSubId,
                stripeCheckoutSessionId: $gateway === 'stripe' ? $externalSessionId : null,
                razorpayOrderId: $razorpayOrderId,
                razorpayPaymentId: $razorpayPaymentId,
                extraMetadata: $extraMetadata,
            );
        } elseif ($locked->action_type === 'switch') {
            $bundle = $this->billingService->upgradeOrDowngradeCompanyPlan(
                company: $company,
                newPlan: $plan,
                billingCycle: $locked->billing_cycle,
                gateway: $gateway,
                gatewayTxnId: $txnId,
                stripeSubscriptionId: $stripeSubId,
                razorpayOrderId: $razorpayOrderId,
                razorpayPaymentId: $razorpayPaymentId,
            );
        } else {
            $bundle = $this->billingService->assignPlanToCompany(
                company: $company,
                plan: $plan,
                billingCycle: $locked->billing_cycle,
                gateway: $gateway,
                gatewayTxnId: $txnId,
                taxRate: $taxRate,
                stripeSubscriptionId: $stripeSubId,
                stripeCheckoutSessionId: $gateway === 'stripe' ? $externalSessionId : null,
                extraMetadata: $extraMetadata,
                razorpayOrderId: $razorpayOrderId,
                razorpayPaymentId: $razorpayPaymentId,
            );
        }

        $locked->update([
            'external_session_id' => $externalSessionId,
            'razorpay_order_id' => $razorpayOrderId,
            'razorpay_payment_id' => $razorpayPaymentId,
            'status' => PaymentCheckoutSession::STATUS_COMPLETED,
            'completed_at' => now(),
            'payload' => array_merge((array) $locked->payload, $extraMetadata, [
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
    }
}
