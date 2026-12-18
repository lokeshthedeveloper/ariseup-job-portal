<?php

namespace App\Services;

use App\Models\Company;
use App\Models\PaymentCheckoutSession;
use App\Models\PaymentGatewayConfig;
use App\Models\RazorpayWebhookEvent;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class RazorpayBillingService
{
    public function __construct(private readonly BillingAndQuotaService $billingService) {}

    public function verifyPaymentSignature(
        string $orderId,
        string $paymentId,
        string $signature,
        ?string $secretKeyOverride = null,
    ): bool {
        $secret = $secretKeyOverride ?? $this->resolveSecretKey();
        if ($secret === '' || $orderId === '' || $paymentId === '' || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', "{$orderId}|{$paymentId}", $secret);

        return hash_equals($expected, $signature);
    }

    public function verifyWebhookSignature(
        string $rawPayload,
        ?string $signatureHeader,
        ?string $webhookSecretOverride = null,
    ): bool {
        $signingSecret = $webhookSecretOverride ?? $this->resolveWebhookSecret();
        if ($signingSecret === '' || ! $signatureHeader) {
            return false;
        }

        $expected = hash_hmac('sha256', $rawPayload, $signingSecret);

        return hash_equals($expected, trim($signatureHeader));
    }

    public function createOrder(
        Company $company,
        SubscriptionPlan $plan,
        string $billingInterval,
        ?Model $subscriber = null,
        ?string $keyIdOverride = null,
        ?string $secretKeyOverride = null,
        ?string $actionType = null,
        ?string $checkoutSessionToken = null,
        ?float $taxAmount = null,
        ?string $currencyOverride = null,
    ): array {
        $keyId = $keyIdOverride ?? $this->resolveKeyId();
        $secret = $secretKeyOverride ?? $this->resolveSecretKey();
        if ($keyId === '' || $secret === '') {
            throw new RuntimeException('Razorpay API credentials (RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET) are not configured.');
        }

        $interval = in_array($billingInterval, SubscriptionPlan::INTERVALS, true) ? $billingInterval : 'monthly';
        $amount = $plan->priceForInterval($interval);
        $chargeAmount = round($amount + max(0.0, (float) ($taxAmount ?? 0.0)), 2);
        $currency = strtoupper($currencyOverride ?: $plan->currency ?: 'INR');

        if ($chargeAmount <= 0) {
            throw new RuntimeException("Plan \"{$plan->name}\" has a zero amount for {$interval} billing and cannot be charged via Razorpay.");
        }

        $receipt = substr($checkoutSessionToken ?: ('rcp_'.Str::random(24)), 0, 40);
        $notes = array_filter([
            'company_id' => (string) $company->id,
            'plan_id' => (string) $plan->id,
            'billing_interval' => $interval,
            'action_type' => $actionType ?? 'activate',
            'checkout_session_token' => $checkoutSessionToken,
            'subscriber_type' => $subscriber ? $subscriber->getMorphClass() : $company->getMorphClass(),
            'subscriber_id' => (string) ($subscriber ? $subscriber->getKey() : $company->id),
        ], fn ($v) => $v !== null && $v !== '');

        $response = Http::withBasicAuth($keyId, $secret)
            ->post('https://api.razorpay.com/v1/orders', [
                'amount' => (int) round($chargeAmount * 100),
                'currency' => $currency,
                'receipt' => $receipt,
                'notes' => $notes,
            ]);

        if (! $response->successful()) {
            $message = $response->json('error.description') ?? 'Unable to create Razorpay order.';
            throw new RuntimeException($message);
        }

        $data = (array) $response->json();

        return [
            'order_id' => $data['id'] ?? null,
            'amount' => $data['amount'] ?? null,
            'currency' => $data['currency'] ?? $currency,
            'raw' => $data,
        ];
    }

    public function retrievePayment(
        string $paymentId,
        ?string $keyIdOverride = null,
        ?string $secretKeyOverride = null,
    ): array {
        $keyId = $keyIdOverride ?? $this->resolveKeyId();
        $secret = $secretKeyOverride ?? $this->resolveSecretKey();
        if ($keyId === '' || $secret === '') {
            throw new RuntimeException('Razorpay API credentials are not configured on this environment.');
        }

        $response = Http::withBasicAuth($keyId, $secret)
            ->get('https://api.razorpay.com/v1/payments/'.urlencode($paymentId));

        if (! $response->successful()) {
            $message = $response->json('error.description') ?? 'Unable to verify Razorpay payment.';
            throw new RuntimeException($message);
        }

        return (array) $response->json();
    }

    public function handleWebhook(
        string $rawPayload,
        ?string $signatureHeader,
        ?string $eventIdHeader = null,
    ): array {
        if (! $this->verifyWebhookSignature($rawPayload, $signatureHeader)) {
            throw new InvalidArgumentException('Invalid Razorpay webhook signature.');
        }

        $event = json_decode($rawPayload, true);
        if (! is_array($event) || empty($event['event']) || ! isset($event['payload']) || ! is_array($event['payload'])) {
            throw new InvalidArgumentException('Malformed Razorpay webhook payload.');
        }

        $eventType = (string) $event['event'];
        $payload = $event['payload'];
        $eventId = $this->resolveWebhookEventId($event, $eventType, $rawPayload, $eventIdHeader);

        $existing = RazorpayWebhookEvent::where('event_id', $eventId)->first();
        if ($existing && $existing->status === 'processed') {
            return ['duplicate' => true, 'processed' => false, 'event_type' => $eventType];
        }

        try {
            return DB::transaction(function () use ($event, $eventId, $eventType, $payload) {
                $record = RazorpayWebhookEvent::where('event_id', $eventId)->lockForUpdate()->first();
                if ($record && $record->status === 'processed') {
                    return ['duplicate' => true, 'processed' => false, 'event_type' => $eventType];
                }

                $notes = $this->extractNotes($payload);
                $companyId = isset($notes['company_id']) ? (int) $notes['company_id'] : null;

                if (! $record) {
                    $record = RazorpayWebhookEvent::create([
                        'event_id' => $eventId,
                        'event_type' => $eventType,
                        'company_id' => $companyId ?: null,
                        'status' => 'processing',
                        'payload' => $event,
                    ]);
                }

                $outcome = $this->dispatchEvent($eventType, $payload, $notes);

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

    private function dispatchEvent(string $eventType, array $payload, array $notes): array
    {
        return match ($eventType) {
            'payment.captured', 'order.paid' => $this->handlePaymentCaptured($payload, $notes),
            'subscription.charged' => $this->handleSubscriptionCharged($payload),
            'payment.failed', 'subscription.halted' => $this->handlePaymentFailed($payload, $notes),
            'refund.processed', 'refund.created' => $this->handleRefund($payload),
            default => ['ignored' => true],
        };
    }

    private function handlePaymentCaptured(array $payload, array $notes): array
    {
        $paymentEntity = $payload['payment']['entity'] ?? [];
        $orderEntity = $payload['order']['entity'] ?? [];

        $paymentId = (string) ($paymentEntity['id'] ?? '');
        $orderId = (string) ($paymentEntity['order_id'] ?? ($orderEntity['id'] ?? ''));
        $sessionToken = $notes['checkout_session_token'] ?? null;

        $trackedSession = null;
        if (Schema::hasTable('payment_checkout_sessions') && ($sessionToken || $orderId !== '')) {
            $trackedSession = PaymentCheckoutSession::query()
                ->when(
                    $sessionToken,
                    fn ($q) => $q->where('session_token', $sessionToken),
                    fn ($q) => $q->where('razorpay_order_id', $orderId)
                )
                ->lockForUpdate()
                ->first();

            if ($trackedSession && $trackedSession->status === PaymentCheckoutSession::STATUS_COMPLETED) {
                return ['company_id' => $trackedSession->company_id, 'already_completed' => true];
            }
        }

        $companyId = (int) ($notes['company_id'] ?? ($trackedSession?->company_id ?? 0));
        $planId = (int) ($notes['plan_id'] ?? ($trackedSession?->subscription_plan_id ?? 0));
        $interval = (string) ($notes['billing_interval'] ?? ($trackedSession?->billing_cycle ?? 'monthly'));

        $company = $companyId ? Company::find($companyId) : null;
        $plan = $planId ? SubscriptionPlan::find($planId) : null;
        if (! $company || ! $plan) {
            return ['ignored' => true];
        }

        $txnId = $paymentId !== '' ? $paymentId : ($orderId !== '' ? $orderId : 'rzp_'.Str::random(14));

        if (Transaction::where('company_id', $company->id)->where('gateway_txn_id', $txnId)->exists()) {
            $trackedSession?->update([
                'razorpay_order_id' => $orderId !== '' ? $orderId : $trackedSession->razorpay_order_id,
                'razorpay_payment_id' => $paymentId !== '' ? $paymentId : $trackedSession->razorpay_payment_id,
                'status' => PaymentCheckoutSession::STATUS_COMPLETED,
                'completed_at' => now(),
            ]);

            return ['company_id' => $company->id, 'already_recorded' => true];
        }

        $subscriberType = (string) ($notes['subscriber_type'] ?? ($trackedSession?->subscriber_type ?? ''));
        $subscriberId = (int) ($notes['subscriber_id'] ?? ($trackedSession?->subscriber_id ?? 0));
        $taxRate = (float) ($trackedSession?->payload['tax_rate'] ?? 0.18);

        if ($subscriberType !== '' && $subscriberId > 0 && $subscriberType !== $company->getMorphClass()) {
            $subscriber = class_exists($subscriberType) ? $subscriberType::find($subscriberId) : null;
            if ($subscriber) {
                $bundle = $this->billingService->activateSubscriberPackage(
                    company: $company,
                    subscriber: $subscriber,
                    plan: $plan,
                    billingCycle: $interval,
                    gateway: 'razorpay',
                    gatewayTxnId: $txnId,
                    taxRate: $taxRate,
                    razorpayOrderId: $orderId !== '' ? $orderId : null,
                    razorpayPaymentId: $paymentId !== '' ? $paymentId : null,
                );

                $trackedSession?->update([
                    'external_session_id' => $orderId !== '' ? $orderId : $trackedSession->external_session_id,
                    'razorpay_order_id' => $orderId !== '' ? $orderId : $trackedSession->razorpay_order_id,
                    'razorpay_payment_id' => $paymentId !== '' ? $paymentId : $trackedSession->razorpay_payment_id,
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

        $actionType = (string) ($notes['action_type'] ?? ($trackedSession?->action_type ?? 'activate'));
        if ($actionType === 'switch') {
            $bundle = $this->billingService->upgradeOrDowngradeCompanyPlan(
                company: $company,
                newPlan: $plan,
                billingCycle: $interval,
                gateway: 'razorpay',
                gatewayTxnId: $txnId,
                razorpayOrderId: $orderId !== '' ? $orderId : null,
                razorpayPaymentId: $paymentId !== '' ? $paymentId : null,
            );
        } else {
            $bundle = $this->billingService->assignPlanToCompany(
                company: $company,
                plan: $plan,
                billingCycle: $interval,
                gateway: 'razorpay',
                gatewayTxnId: $txnId,
                taxRate: $taxRate,
                razorpayOrderId: $orderId !== '' ? $orderId : null,
                razorpayPaymentId: $paymentId !== '' ? $paymentId : null,
            );
        }

        $trackedSession?->update([
            'external_session_id' => $orderId !== '' ? $orderId : $trackedSession->external_session_id,
            'razorpay_order_id' => $orderId !== '' ? $orderId : $trackedSession->razorpay_order_id,
            'razorpay_payment_id' => $paymentId !== '' ? $paymentId : $trackedSession->razorpay_payment_id,
            'status' => PaymentCheckoutSession::STATUS_COMPLETED,
            'completed_at' => now(),
            'payload' => array_merge((array) $trackedSession->payload, [
                'invoice_number' => $bundle['invoice']->invoice_number,
                'subscription_id' => $bundle['subscription']->id,
            ]),
        ]);

        return ['company_id' => $company->id, 'subscription_id' => $bundle['subscription']->id];
    }

    private function handleSubscriptionCharged(array $payload): array
    {
        $subEntity = $payload['subscription']['entity'] ?? [];
        $paymentEntity = $payload['payment']['entity'] ?? [];
        $rzpSubId = (string) ($subEntity['id'] ?? '');
        if ($rzpSubId === '') {
            return ['ignored' => true];
        }

        $subscription = Subscription::where('razorpay_subscription_id', $rzpSubId)->latest('id')->first();
        if (! $subscription) {
            return ['ignored' => true];
        }

        $txnId = (string) ($paymentEntity['id'] ?? '');
        if ($txnId !== '' && Transaction::where('gateway_txn_id', $txnId)->exists()) {
            return ['company_id' => $subscription->company_id, 'already_recorded' => true];
        }

        $bundle = $this->billingService->renewSubscription($subscription, 'razorpay', $txnId ?: null);

        return ['company_id' => $subscription->company_id, 'subscription_id' => $bundle['subscription']->id];
    }

    private function handlePaymentFailed(array $payload, array $notes): array
    {
        $subEntity = $payload['subscription']['entity'] ?? [];
        $rzpSubId = (string) ($subEntity['id'] ?? '');

        if ($rzpSubId !== '') {
            $subscription = Subscription::where('razorpay_subscription_id', $rzpSubId)->latest('id')->first();
            if ($subscription) {
                $updated = $this->billingService->markSubscriptionPaymentFailed($subscription, 7);

                return ['company_id' => $updated->company_id, 'subscription_id' => $updated->id, 'status' => $updated->status];
            }
        }

        $sessionToken = $notes['checkout_session_token'] ?? null;
        if ($sessionToken && Schema::hasTable('payment_checkout_sessions')) {
            $session = PaymentCheckoutSession::where('session_token', $sessionToken)->lockForUpdate()->first();
            if ($session && $session->status === PaymentCheckoutSession::STATUS_PENDING) {
                $session->update([
                    'status' => PaymentCheckoutSession::STATUS_FAILED,
                    'completed_at' => now(),
                ]);

                return ['company_id' => $session->company_id, 'status' => PaymentCheckoutSession::STATUS_FAILED];
            }
        }

        return ['ignored' => true];
    }

    private function handleRefund(array $payload): array
    {
        $refundEntity = $payload['refund']['entity'] ?? [];
        $paymentId = (string) ($refundEntity['payment_id'] ?? '');
        if ($paymentId === '') {
            return ['ignored' => true];
        }

        $transaction = Transaction::where('gateway_txn_id', $paymentId)->first();
        if (! $transaction) {
            return ['ignored' => true];
        }

        $amountRefunded = isset($refundEntity['amount']) ? round(((float) $refundEntity['amount']) / 100, 2) : (float) $transaction->total_amount;
        $already = (float) $transaction->refunds()->sum('refund_amount');
        $remaining = round((float) $transaction->total_amount - $already, 2);
        $delta = min($amountRefunded, $remaining);
        if ($delta <= 0) {
            return ['company_id' => $transaction->company_id, 'already_refunded' => true];
        }

        $refund = $this->billingService->processRefund($transaction, $delta, 'Razorpay refund webhook');

        return ['company_id' => $transaction->company_id, 'refund_id' => $refund->id];
    }

    private function extractNotes(array $payload): array
    {
        $orderNotes = $payload['order']['entity']['notes'] ?? [];
        $paymentNotes = $payload['payment']['entity']['notes'] ?? [];
        $subNotes = $payload['subscription']['entity']['notes'] ?? [];

        return array_merge(
            is_array($subNotes) ? $subNotes : [],
            is_array($orderNotes) ? $orderNotes : [],
            is_array($paymentNotes) ? $paymentNotes : []
        );
    }

    private function resolveWebhookEventId(array $event, string $eventType, string $rawPayload, ?string $eventIdHeader): string
    {
        $headerId = trim((string) $eventIdHeader);
        if ($headerId !== '') {
            return $headerId;
        }

        if (! empty($event['id'])) {
            return (string) $event['id'];
        }

        $paymentId = $event['payload']['payment']['entity']['id'] ?? null;
        $refundId = $event['payload']['refund']['entity']['id'] ?? null;
        $orderId = $event['payload']['order']['entity']['id'] ?? null;
        $entityId = $refundId ?: ($paymentId ?: ($orderId ?: hash('sha256', $rawPayload)));

        return "rzp_{$eventType}_{$entityId}";
    }

    private function resolveKeyId(): string
    {
        if (Schema::hasTable('payment_gateway_configs')) {
            $cfg = PaymentGatewayConfig::where('provider', 'razorpay')->first();
            if ($cfg && $cfg->public_key) {
                return (string) $cfg->public_key;
            }
        }

        return (string) config('services.razorpay.key', '');
    }

    private function resolveSecretKey(): string
    {
        if (Schema::hasTable('payment_gateway_configs')) {
            $cfg = PaymentGatewayConfig::where('provider', 'razorpay')->first();
            $decrypted = $cfg?->decryptSecretKey();
            if ($decrypted) {
                return $decrypted;
            }
        }

        return (string) config('services.razorpay.secret', '');
    }

    private function resolveWebhookSecret(): string
    {
        if (Schema::hasTable('payment_gateway_configs')) {
            $cfg = PaymentGatewayConfig::where('provider', 'razorpay')->first();
            $decrypted = $cfg?->decryptWebhookSecret();
            if ($decrypted) {
                return $decrypted;
            }
        }

        return (string) config('services.razorpay.webhook_secret', '');
    }
}
