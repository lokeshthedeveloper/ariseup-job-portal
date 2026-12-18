<?php

namespace App\Services;

use App\Models\Company;
use App\Models\PaymentCheckoutSession;
use App\Models\PaymentGatewayConfig;
use App\Models\StripeWebhookEvent;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class StripeBillingService
{
    public function __construct(private readonly BillingAndQuotaService $billingService) {}

    public function verifySignature(string $payload, ?string $signatureHeader, ?string $secret = null): bool
    {
        $signingSecret = $secret ?? $this->resolveWebhookSecret();
        if ($signingSecret === '' || ! $signatureHeader) {
            return false;
        }

        $parts = [];
        foreach (explode(',', $signatureHeader) as $segment) {
            if (str_contains($segment, '=')) {
                [$k, $v] = explode('=', trim($segment), 2);
                $parts[$k][] = $v;
            }
        }

        $timestamp = $parts['t'][0] ?? null;
        $signatures = $parts['v1'] ?? [];
        if (! $timestamp || empty($signatures) || ! is_numeric($timestamp)) {
            return false;
        }

        if (abs(time() - (int) $timestamp) > 300) {
            return false;
        }

        $expected = hash_hmac('sha256', "{$timestamp}.{$payload}", $signingSecret);
        foreach ($signatures as $candidate) {
            if (hash_equals($expected, $candidate)) {
                return true;
            }
        }

        return false;
    }

    public function createCheckoutSession(
        Company $company,
        SubscriptionPlan $plan,
        string $billingInterval,
        string $successUrl,
        string $cancelUrl,
        ?Model $subscriber = null,
        ?string $secretKeyOverride = null,
        ?string $actionType = null,
        ?string $checkoutSessionToken = null,
        ?float $taxAmount = null,
    ): array {
        $secret = $secretKeyOverride ?? $this->resolveSecretKey();
        if ($secret === '') {
            throw new RuntimeException('Stripe secret key is not configured on this environment.');
        }

        $interval = in_array($billingInterval, SubscriptionPlan::INTERVALS, true) ? $billingInterval : 'monthly';
        $amount = $plan->priceForInterval($interval);
        $chargeAmount = round($amount + max(0.0, (float) ($taxAmount ?? 0.0)), 2);
        $currency = strtolower($plan->currency ?: 'INR');
        $stripePriceId = $plan->stripePriceForInterval($interval);
        $isRecurring = in_array($interval, ['monthly', 'quarterly', 'yearly'], true);

        if (! $stripePriceId && $chargeAmount <= 0) {
            throw new RuntimeException("Plan \"{$plan->name}\" has a zero amount for {$interval} billing and cannot be charged via Stripe Checkout.");
        }

        $lineItem = $stripePriceId
            ? [
                'price' => $stripePriceId,
                'quantity' => 1,
            ]
            : [
                'price_data' => array_filter([
                    'currency' => $currency,
                    'unit_amount' => (int) round($chargeAmount * 100),
                    'product_data' => [
                        'name' => $plan->name.' ('.ucfirst($interval).($taxAmount > 0 ? ', incl. tax' : '').')',
                    ],
                    'recurring' => $isRecurring ? [
                        'interval' => $interval === 'yearly' ? 'year' : 'month',
                        'interval_count' => $interval === 'quarterly' ? 3 : 1,
                    ] : null,
                ]),
                'quantity' => 1,
            ];

        $formPayload = [
            'mode' => ($isRecurring && ($stripePriceId || isset($lineItem['price_data']['recurring']))) ? 'subscription' : 'payment',
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'client_reference_id' => (string) $company->id,
            'customer_email' => $company->company_email ?: $company->email,
            'line_items' => [$lineItem],
            'metadata' => array_filter([
                'company_id' => (string) $company->id,
                'plan_id' => (string) $plan->id,
                'billing_interval' => $interval,
                'action_type' => $actionType ?? 'activate',
                'checkout_session_token' => $checkoutSessionToken,
                'subscriber_type' => $subscriber ? $subscriber->getMorphClass() : $company->getMorphClass(),
                'subscriber_id' => (string) ($subscriber ? $subscriber->getKey() : $company->id),
            ], fn ($v) => $v !== null && $v !== ''),
        ];

        $response = Http::withToken($secret)
            ->asForm()
            ->post('https://api.stripe.com/v1/checkout/sessions', $formPayload);

        if (! $response->successful()) {
            $message = $response->json('error.message') ?? 'Unable to initiate Stripe checkout session.';
            throw new RuntimeException($message);
        }

        $data = $response->json();

        return [
            'session_id' => $data['id'] ?? null,
            'checkout_url' => $data['url'] ?? null,
            'raw' => $data,
        ];
    }

    public function retrieveCheckoutSession(string $externalSessionId, ?string $secretKeyOverride = null): array
    {
        $secret = $secretKeyOverride ?? $this->resolveSecretKey();
        if ($secret === '') {
            throw new RuntimeException('Stripe secret key is not configured on this environment.');
        }

        $response = Http::withToken($secret)
            ->get('https://api.stripe.com/v1/checkout/sessions/'.urlencode($externalSessionId));

        if (! $response->successful()) {
            $message = $response->json('error.message') ?? 'Unable to verify Stripe checkout session.';
            throw new RuntimeException($message);
        }

        return (array) $response->json();
    }

    /**
     * Process an incoming Stripe webhook payload with strict idempotency & transaction protection.
     */
    public function handleWebhook(string $rawPayload, ?string $signatureHeader): array
    {
        if (! $this->verifySignature($rawPayload, $signatureHeader)) {
            throw new \InvalidArgumentException('Invalid Stripe webhook signature.');
        }

        $event = json_decode($rawPayload, true);
        if (! is_array($event) || empty($event['id']) || empty($event['type'])) {
            throw new \InvalidArgumentException('Malformed Stripe webhook payload.');
        }

        $eventId = (string) $event['id'];
        $eventType = (string) $event['type'];

        $existing = StripeWebhookEvent::where('event_id', $eventId)->first();
        if ($existing && $existing->status === 'processed') {
            return ['duplicate' => true, 'processed' => false, 'event_type' => $eventType];
        }

        try {
            return DB::transaction(function () use ($event, $eventId, $eventType) {
                $record = StripeWebhookEvent::where('event_id', $eventId)->lockForUpdate()->first();
                if ($record && $record->status === 'processed') {
                    return ['duplicate' => true, 'processed' => false, 'event_type' => $eventType];
                }

                $object = $event['data']['object'] ?? [];
                $metadata = $object['metadata'] ?? [];
                $companyId = isset($metadata['company_id']) ? (int) $metadata['company_id'] : null;

                if (! $record) {
                    $record = StripeWebhookEvent::create([
                        'event_id' => $eventId,
                        'event_type' => $eventType,
                        'company_id' => $companyId ?: null,
                        'status' => 'processing',
                        'payload' => $event,
                    ]);
                }

                $outcome = $this->dispatchEvent($eventType, $object, $metadata);

                $record->update([
                    'company_id' => $outcome['company_id'] ?? $record->company_id,
                    'status' => 'processed',
                    'processed_at' => now(),
                ]);

                return [
                    'duplicate' => false,
                    'processed' => true,
                    'event_type' => $eventType,
                    'outcome' => $outcome,
                ];
            });
        } catch (UniqueConstraintViolationException) {
            return ['duplicate' => true, 'processed' => false, 'event_type' => $eventType];
        }
    }

    private function dispatchEvent(string $eventType, array $object, array $metadata): array
    {
        return match ($eventType) {
            'checkout.session.completed' => $this->handleCheckoutCompleted($object, $metadata),
            'invoice.payment_succeeded', 'invoice.paid' => $this->handleInvoiceSucceeded($object, $metadata),
            'invoice.payment_failed' => $this->handleInvoiceFailed($object),
            'customer.subscription.deleted' => $this->handleSubscriptionDeleted($object),
            'charge.refunded' => $this->handleChargeRefunded($object),
            default => ['ignored' => true],
        };
    }

    private function handleCheckoutCompleted(array $object, array $metadata): array
    {
        $companyId = (int) ($metadata['company_id'] ?? ($object['client_reference_id'] ?? 0));
        $planId = (int) ($metadata['plan_id'] ?? 0);
        $interval = (string) ($metadata['billing_interval'] ?? 'monthly');

        $company = $companyId ? Company::find($companyId) : null;
        $plan = $planId ? SubscriptionPlan::find($planId) : null;
        if (! $company || ! $plan) {
            return ['ignored' => true];
        }

        $txnId = (string) ($object['payment_intent'] ?? $object['subscription'] ?? $object['id'] ?? '');
        $stripeSubId = isset($object['subscription']) ? (string) $object['subscription'] : null;
        $sessionId = isset($object['id']) ? (string) $object['id'] : null;
        $sessionToken = $metadata['checkout_session_token'] ?? null;

        $trackedSession = null;
        if (Schema::hasTable('payment_checkout_sessions') && ($sessionToken || $sessionId)) {
            $trackedSession = PaymentCheckoutSession::where('company_id', $company->id)
                ->when(
                    $sessionToken,
                    fn ($q) => $q->where('session_token', $sessionToken),
                    fn ($q) => $q->where('external_session_id', $sessionId)
                )
                ->lockForUpdate()
                ->first();

            if ($trackedSession && $trackedSession->status === PaymentCheckoutSession::STATUS_COMPLETED) {
                return ['company_id' => $company->id, 'already_completed' => true];
            }
        }

        if ($txnId !== '' && Transaction::where('company_id', $company->id)->where('gateway_txn_id', $txnId)->exists()) {
            $trackedSession?->update([
                'external_session_id' => $sessionId ?: $trackedSession->external_session_id,
                'status' => PaymentCheckoutSession::STATUS_COMPLETED,
                'completed_at' => now(),
            ]);

            return ['company_id' => $company->id, 'already_recorded' => true];
        }

        if (
            ! empty($metadata['subscriber_type'])
            && ! empty($metadata['subscriber_id'])
            && $metadata['subscriber_type'] !== $company->getMorphClass()
        ) {
            $subscriberClass = $metadata['subscriber_type'];
            $subscriber = class_exists($subscriberClass) ? $subscriberClass::find((int) $metadata['subscriber_id']) : null;
            if ($subscriber) {
                $bundle = $this->billingService->activateSubscriberPackage(
                    company: $company,
                    subscriber: $subscriber,
                    plan: $plan,
                    billingCycle: $interval,
                    gateway: 'stripe',
                    gatewayTxnId: $txnId ?: null,
                    taxRate: (float) ($trackedSession?->payload['tax_rate'] ?? 0.18),
                    stripeSubscriptionId: $stripeSubId,
                    stripeCheckoutSessionId: $sessionId,
                );

                $trackedSession?->update([
                    'external_session_id' => $sessionId ?: $trackedSession->external_session_id,
                    'status' => PaymentCheckoutSession::STATUS_COMPLETED,
                    'completed_at' => now(),
                    'payload' => array_merge((array) $trackedSession->payload, [
                        'invoice_number' => $bundle['invoice']->invoice_number,
                        'subscription_id' => $bundle['subscription']->id,
                    ]),
                ]);

                return ['company_id' => $company->id, 'subscription_id' => $bundle['subscription']->id];
            }
        }

        $actionType = (string) ($metadata['action_type'] ?? ($trackedSession?->action_type ?? 'activate'));
        if ($actionType === 'switch') {
            $bundle = $this->billingService->upgradeOrDowngradeCompanyPlan(
                company: $company,
                newPlan: $plan,
                billingCycle: $interval,
                gateway: 'stripe',
                gatewayTxnId: $txnId ?: null,
                stripeSubscriptionId: $stripeSubId,
            );
        } else {
            $bundle = $this->billingService->assignPlanToCompany(
                company: $company,
                plan: $plan,
                billingCycle: $interval,
                gateway: 'stripe',
                gatewayTxnId: $txnId ?: null,
                stripeSubscriptionId: $stripeSubId,
                stripeCheckoutSessionId: $sessionId,
            );
        }

        $trackedSession?->update([
            'external_session_id' => $sessionId ?: $trackedSession->external_session_id,
            'status' => PaymentCheckoutSession::STATUS_COMPLETED,
            'completed_at' => now(),
            'payload' => array_merge((array) $trackedSession->payload, [
                'invoice_number' => $bundle['invoice']->invoice_number,
                'subscription_id' => $bundle['subscription']->id,
            ]),
        ]);

        return ['company_id' => $company->id, 'subscription_id' => $bundle['subscription']->id];
    }

    private function handleInvoiceSucceeded(array $object, array $metadata): array
    {
        $stripeSubId = (string) ($object['subscription'] ?? '');
        if ($stripeSubId === '') {
            return ['ignored' => true];
        }

        $subscription = Subscription::where('stripe_subscription_id', $stripeSubId)->latest('id')->first();
        if (! $subscription) {
            return ['ignored' => true];
        }

        // Skip initial checkout duplicate if initial subscription was created within the same minute for the exact txn id.
        $txnId = (string) ($object['payment_intent'] ?? $object['id'] ?? '');
        if ($txnId !== '' && Transaction::where('gateway_txn_id', $txnId)->exists()) {
            return ['company_id' => $subscription->company_id, 'already_recorded' => true];
        }

        $bundle = $this->billingService->renewSubscription($subscription, 'stripe', $txnId ?: null);

        return ['company_id' => $subscription->company_id, 'subscription_id' => $bundle['subscription']->id];
    }

    private function handleInvoiceFailed(array $object): array
    {
        $stripeSubId = (string) ($object['subscription'] ?? '');
        if ($stripeSubId === '') {
            return ['ignored' => true];
        }

        $subscription = Subscription::where('stripe_subscription_id', $stripeSubId)->latest('id')->first();
        if (! $subscription) {
            return ['ignored' => true];
        }

        $updated = $this->billingService->markSubscriptionPaymentFailed($subscription, 7);

        return ['company_id' => $updated->company_id, 'subscription_id' => $updated->id, 'status' => $updated->status];
    }

    private function handleSubscriptionDeleted(array $object): array
    {
        $stripeSubId = (string) ($object['id'] ?? '');
        if ($stripeSubId === '') {
            return ['ignored' => true];
        }

        $subscription = Subscription::where('stripe_subscription_id', $stripeSubId)->latest('id')->first();
        if (! $subscription) {
            return ['ignored' => true];
        }

        $subscription->update([
            'status' => Subscription::STATUS_EXPIRED,
            'cancelled_at' => $subscription->cancelled_at ?? now(),
            'auto_renew' => false,
        ]);

        if ($subscription->company_id) {
            $company = Company::find($subscription->company_id);
            if ($company && $subscription->subscriber_type === $company->getMorphClass()) {
                $company->forceFill([
                    'subscription_status' => Subscription::STATUS_EXPIRED,
                    'subscription_grace_ends_at' => null,
                ])->save();
            }
        }

        return ['company_id' => $subscription->company_id, 'subscription_id' => $subscription->id, 'status' => Subscription::STATUS_EXPIRED];
    }

    private function handleChargeRefunded(array $object): array
    {
        $txnId = (string) ($object['payment_intent'] ?? $object['id'] ?? '');
        if ($txnId === '') {
            return ['ignored' => true];
        }

        $transaction = Transaction::where('gateway_txn_id', $txnId)->first();
        if (! $transaction) {
            return ['ignored' => true];
        }

        $amountRefunded = isset($object['amount_refunded']) ? round(((float) $object['amount_refunded']) / 100, 2) : (float) $transaction->total_amount;
        $already = (float) $transaction->refunds()->sum('refund_amount');
        $delta = round($amountRefunded - $already, 2);
        if ($delta <= 0) {
            return ['company_id' => $transaction->company_id, 'already_refunded' => true];
        }

        $refund = $this->billingService->processRefund($transaction, min($delta, (float) $transaction->total_amount - $already), 'Stripe charge.refunded webhook');

        return ['company_id' => $transaction->company_id, 'refund_id' => $refund->id];
    }

    private function resolveSecretKey(): string
    {
        if (Schema::hasTable('payment_gateway_configs')) {
            $cfg = PaymentGatewayConfig::where('provider', 'stripe')->first();
            $decrypted = $cfg?->decryptSecretKey();
            if ($decrypted) {
                return $decrypted;
            }
        }

        return (string) config('services.stripe.secret', '');
    }

    private function resolveWebhookSecret(): string
    {
        if (Schema::hasTable('payment_gateway_configs')) {
            $cfg = PaymentGatewayConfig::where('provider', 'stripe')->first();
            $decrypted = $cfg?->decryptWebhookSecret();
            if ($decrypted) {
                return $decrypted;
            }
        }

        return (string) config('services.stripe.webhook_secret', '');
    }
}
