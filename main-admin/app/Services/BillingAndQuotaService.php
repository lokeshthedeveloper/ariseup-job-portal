<?php

namespace App\Services;

use App\Exceptions\QuotaExceededException;
use App\Models\Company;
use App\Models\CompanyEmployee;
use App\Models\Employee;
use App\Models\Employer;
use App\Models\Invoice;
use App\Models\JobPosting;
use App\Models\PaymentGatewayConfig;
use App\Models\Refund;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use App\Support\CompanyResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;

class BillingAndQuotaService
{
    public function __construct(private readonly CompanyResolver $companyResolver) {}

    public function activeCompanySubscription(Company $company): ?Subscription
    {
        return Subscription::query()
            ->where('subscriber_type', $company->getMorphClass())
            ->where('subscriber_id', $company->id)
            ->whereIn('status', [Subscription::STATUS_ACTIVE, Subscription::STATUS_GRACE])
            ->with('plan')
            ->latest('id')
            ->first();
    }

    public function effectivePlanForCompany(Company $company): ?SubscriptionPlan
    {
        if ($company->subscription_plan_id) {
            return $company->relationLoaded('subscriptionPlan')
                ? $company->subscriptionPlan
                : SubscriptionPlan::find($company->subscription_plan_id);
        }

        return $this->activeCompanySubscription($company)?->plan;
    }

    public function companyUsageSummary(Company $company): array
    {
        $plan = $this->effectivePlanForCompany($company);
        $jobsUsed = JobPosting::where('company_id', $company->id)->count();
        $premiumJobsUsed = JobPosting::where('company_id', $company->id)
            ->whereIn('posting_tier', ['paid', 'advance', 'e_hire', 'urgent'])
            ->count();
        $employersUsed = Employer::where('company_id', $company->id)->whereNull('parent_employer_id')->count();
        $subRecruitersUsed = Employer::where('company_id', $company->id)->whereNotNull('parent_employer_id')->count();
        $approvedCandidatesUsed = CompanyEmployee::where('company_id', $company->id)
            ->where('approval_status', CompanyEmployee::APPROVAL_APPROVED)
            ->count();

        return [
            'plan' => $plan,
            'jobs_used' => $jobsUsed,
            'jobs_limit' => $plan?->max_job_posts,
            'premium_jobs_used' => $premiumJobsUsed,
            'premium_jobs_limit' => $plan?->max_premium_jobs,
            'employers_used' => $employersUsed,
            'employers_limit' => $plan?->max_employers,
            'sub_recruiters_used' => $subRecruitersUsed,
            'sub_recruiters_limit' => $plan?->max_sub_recruiters,
            'approved_candidates_used' => $approvedCandidatesUsed,
            'approved_candidates_limit' => $plan?->max_approved_candidates,
        ];
    }

    public function canPostJob(Company $company, bool $isPremium = false): array
    {
        $plan = $this->effectivePlanForCompany($company);
        if (! $plan) {
            return ['allowed' => true, 'reason' => null];
        }

        if ($plan->max_job_posts !== null) {
            $used = JobPosting::where('company_id', $company->id)->count();
            if ($used >= $plan->max_job_posts) {
                return [
                    'allowed' => false,
                    'reason' => "Subscription job posting quota ({$plan->max_job_posts}) reached for plan \"{$plan->name}\". Upgrade your plan to post more jobs.",
                ];
            }
        }

        if ($isPremium && $plan->max_premium_jobs !== null) {
            $premiumUsed = JobPosting::where('company_id', $company->id)
                ->whereIn('posting_tier', ['paid', 'advance', 'e_hire', 'urgent'])
                ->count();
            if ($premiumUsed >= $plan->max_premium_jobs) {
                return [
                    'allowed' => false,
                    'reason' => "Premium job quota ({$plan->max_premium_jobs}) reached for plan \"{$plan->name}\".",
                ];
            }
        }

        return ['allowed' => true, 'reason' => null];
    }

    public function canAddEmployer(Company $company): array
    {
        $plan = $this->effectivePlanForCompany($company);
        if (! $plan || $plan->max_employers === null) {
            return ['allowed' => true, 'reason' => null];
        }

        $used = Employer::where('company_id', $company->id)->whereNull('parent_employer_id')->count();
        if ($used >= $plan->max_employers) {
            return [
                'allowed' => false,
                'reason' => "Employer limit ({$plan->max_employers}) reached for plan \"{$plan->name}\".",
            ];
        }

        return ['allowed' => true, 'reason' => null];
    }

    public function canAddSubRecruiter(Company $company): array
    {
        $plan = $this->effectivePlanForCompany($company);
        if (! $plan || $plan->max_sub_recruiters === null) {
            return ['allowed' => true, 'reason' => null];
        }

        $used = Employer::where('company_id', $company->id)->whereNotNull('parent_employer_id')->count();
        if ($used >= $plan->max_sub_recruiters) {
            return [
                'allowed' => false,
                'reason' => "Sub-recruiter team limit ({$plan->max_sub_recruiters}) reached for plan \"{$plan->name}\".",
            ];
        }

        return ['allowed' => true, 'reason' => null];
    }

    public function assignPlanToCompany(
        Company $company,
        SubscriptionPlan $plan,
        string $billingCycle = 'monthly',
        string $gateway = 'manual',
        ?string $gatewayTxnId = null,
        float $taxRate = 0.18,
        ?string $stripeSubscriptionId = null,
        ?string $stripeCheckoutSessionId = null,
        array $extraMetadata = [],
        ?string $razorpayOrderId = null,
        ?string $razorpayPaymentId = null,
        ?string $razorpaySubscriptionId = null,
    ): array {
        $result = DB::transaction(function () use (
            $company,
            $plan,
            $billingCycle,
            $gateway,
            $gatewayTxnId,
            $taxRate,
            $stripeSubscriptionId,
            $stripeCheckoutSessionId,
            $extraMetadata,
            $razorpayOrderId,
            $razorpayPaymentId,
            $razorpaySubscriptionId
        ) {
            Subscription::query()
                ->where('subscriber_type', $company->getMorphClass())
                ->where('subscriber_id', $company->id)
                ->whereIn('status', [Subscription::STATUS_ACTIVE, Subscription::STATUS_GRACE, Subscription::STATUS_PAST_DUE])
                ->update([
                    'status' => Subscription::STATUS_CANCELLED,
                    'cancelled_at' => now(),
                ]);

            $cycle = in_array($billingCycle, SubscriptionPlan::INTERVALS, true) ? $billingCycle : 'monthly';
            $startsAt = now();
            $endsAt = $plan->durationEndsAt($startsAt, $cycle);

            $subscription = Subscription::create([
                'company_id' => $company->id,
                'subscriber_type' => $company->getMorphClass(),
                'subscriber_id' => $company->id,
                'plan_id' => $plan->id,
                'billing_cycle' => $cycle,
                'gateway' => $gateway,
                'stripe_subscription_id' => $stripeSubscriptionId,
                'stripe_checkout_session_id' => $stripeCheckoutSessionId,
                'razorpay_order_id' => $razorpayOrderId,
                'razorpay_payment_id' => $razorpayPaymentId,
                'razorpay_subscription_id' => $razorpaySubscriptionId,
                'status' => Subscription::STATUS_ACTIVE,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'auto_renew' => true,
                'usage_counters' => ['jobs_posted' => 0, 'resumes_downloaded' => 0],
                'metadata' => array_merge(['plan_slug' => $plan->slug, 'tier' => $plan->tier], $extraMetadata),
                'entitlement_snapshot' => $plan->entitlementSnapshot(),
            ]);

            $company->forceFill([
                'subscription_plan_id' => $plan->id,
                'subscription_status' => Subscription::STATUS_ACTIVE,
                'subscription_ends_at' => $endsAt,
                'subscription_grace_ends_at' => null,
            ])->save();

            $subtotal = $plan->priceForInterval($cycle);
            $taxAmount = round($subtotal * $taxRate, 2);
            $totalAmount = round($subtotal + $taxAmount, 2);

            $transaction = Transaction::create([
                'company_id' => $company->id,
                'subscription_id' => $subscription->id,
                'payer_type' => $company->getMorphClass(),
                'payer_id' => $company->id,
                'gateway' => $gateway,
                'gateway_txn_id' => $gatewayTxnId ?: ('TXN-'.strtoupper(Str::random(12))),
                'order_reference' => 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(8)),
                'amount' => $subtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'currency' => $plan->currency ?: 'INR',
                'status' => Transaction::STATUS_PAID,
                'purpose' => $extraMetadata['purpose'] ?? 'company_subscription',
                'payload' => array_merge(['plan_name' => $plan->name, 'billing_cycle' => $cycle], $extraMetadata),
                'paid_at' => now(),
            ]);

            $invoice = Invoice::create([
                'company_id' => $company->id,
                'transaction_id' => $transaction->id,
                'subscription_id' => $subscription->id,
                'invoice_number' => 'INV-'.now()->format('Ym').'-'.str_pad((string) $transaction->id, 5, '0', STR_PAD_LEFT).'-'.strtoupper(Str::random(3)),
                'billed_to_name' => $company->name,
                'billed_to_email' => $company->company_email ?: $company->email,
                'line_items' => [[
                    'description' => "{$plan->name} (".ucfirst($cycle).' Plan)',
                    'qty' => 1,
                    'unit_price' => $subtotal,
                    'total' => $subtotal,
                ]],
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'currency' => $plan->currency ?: 'INR',
                'status' => 'paid',
                'issued_at' => now(),
            ]);

            return [
                'subscription' => $subscription,
                'transaction' => $transaction,
                'invoice' => $invoice,
            ];
        });

        app(FeatureAuthorizationService::class)->cloneDefaultRolesToCompany($company->fresh(), false);
        app(WalletLedgerService::class)->grantPlanCreditsForSubscription($company->fresh(), $result['subscription']);
        $this->companyResolver->clearCacheForCompany($company);

        return $result;
    }

    public function upgradeOrDowngradeCompanyPlan(
        Company $company,
        SubscriptionPlan $newPlan,
        string $billingCycle = 'monthly',
        string $gateway = 'stripe',
        ?string $gatewayTxnId = null,
        ?string $stripeSubscriptionId = null,
        ?string $razorpayOrderId = null,
        ?string $razorpayPaymentId = null,
        ?string $razorpaySubscriptionId = null,
    ): array {
        $previousPlanId = $company->subscription_plan_id;

        return $this->assignPlanToCompany(
            company: $company,
            plan: $newPlan,
            billingCycle: $billingCycle,
            gateway: $gateway,
            gatewayTxnId: $gatewayTxnId,
            stripeSubscriptionId: $stripeSubscriptionId,
            extraMetadata: [
                'purpose' => 'subscription_plan_change',
                'previous_plan_id' => $previousPlanId,
            ],
            razorpayOrderId: $razorpayOrderId,
            razorpayPaymentId: $razorpayPaymentId,
            razorpaySubscriptionId: $razorpaySubscriptionId,
        );
    }

    public function renewSubscription(
        Subscription $subscription,
        string $gateway = 'stripe',
        ?string $gatewayTxnId = null,
        float $taxRate = 0.18,
    ): array {
        $result = DB::transaction(function () use ($subscription, $gateway, $gatewayTxnId, $taxRate) {
            /** @var Subscription $locked */
            $locked = Subscription::whereKey($subscription->id)->with('plan')->lockForUpdate()->firstOrFail();
            $plan = $locked->plan;
            $baseStart = ($locked->ends_at && $locked->ends_at->isFuture()) ? $locked->ends_at : now();
            $nextEnd = $plan ? $plan->durationEndsAt($baseStart, $locked->billing_cycle) : $baseStart->copy()->addMonth();

            $locked->update([
                'status' => Subscription::STATUS_ACTIVE,
                'ends_at' => $nextEnd,
                'grace_period_ends_at' => null,
                'failure_count' => 0,
                'last_payment_failed_at' => null,
            ]);

            $company = $locked->company_id ? Company::whereKey($locked->company_id)->lockForUpdate()->first() : null;
            if ($company && $locked->subscriber_type === $company->getMorphClass()) {
                $company->forceFill([
                    'subscription_status' => Subscription::STATUS_ACTIVE,
                    'subscription_ends_at' => $nextEnd,
                    'subscription_grace_ends_at' => null,
                ])->save();
            }

            $subtotal = $plan ? $plan->priceForInterval($locked->billing_cycle) : 0.0;
            $taxAmount = round($subtotal * $taxRate, 2);
            $totalAmount = round($subtotal + $taxAmount, 2);

            $transaction = Transaction::create([
                'company_id' => $locked->company_id,
                'subscription_id' => $locked->id,
                'payer_type' => $locked->subscriber_type,
                'payer_id' => $locked->subscriber_id,
                'gateway' => $gateway,
                'gateway_txn_id' => $gatewayTxnId ?: ('RNW-'.strtoupper(Str::random(12))),
                'order_reference' => 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(8)),
                'amount' => $subtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'currency' => $plan?->currency ?: 'INR',
                'status' => Transaction::STATUS_PAID,
                'purpose' => 'subscription_renewal',
                'payload' => ['plan_name' => $plan?->name, 'billing_cycle' => $locked->billing_cycle],
                'paid_at' => now(),
            ]);

            $invoice = Invoice::create([
                'company_id' => $locked->company_id,
                'transaction_id' => $transaction->id,
                'subscription_id' => $locked->id,
                'invoice_number' => 'INV-'.now()->format('Ym').'-'.str_pad((string) $transaction->id, 5, '0', STR_PAD_LEFT).'-'.strtoupper(Str::random(3)),
                'billed_to_name' => $company?->name ?: 'Subscriber',
                'billed_to_email' => $company ? ($company->company_email ?: $company->email) : null,
                'line_items' => [[
                    'description' => ($plan?->name ?? 'Plan').' Renewal ('.ucfirst($locked->billing_cycle).')',
                    'qty' => 1,
                    'unit_price' => $subtotal,
                    'total' => $subtotal,
                ]],
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'currency' => $plan?->currency ?: 'INR',
                'status' => 'paid',
                'issued_at' => now(),
            ]);

            return ['subscription' => $locked->fresh(), 'transaction' => $transaction, 'invoice' => $invoice];
        });

        if ($result['subscription']->company_id) {
            $company = Company::find($result['subscription']->company_id);
            if ($company) {
                if ($result['subscription']->subscriber_type === $company->getMorphClass()) {
                    app(WalletLedgerService::class)->grantPlanCreditsForSubscription($company, $result['subscription']);
                }
                $this->companyResolver->clearCacheForCompany($company);
            }
        }

        return $result;
    }

    public function cancelCompanySubscription(Company $company, bool $immediate = false): ?Subscription
    {
        $subscription = DB::transaction(function () use ($company, $immediate) {
            $active = $this->activeCompanySubscription($company);
            if (! $active) {
                return null;
            }

            $active->update([
                'cancelled_at' => now(),
                'auto_renew' => false,
                'status' => $immediate ? Subscription::STATUS_CANCELLED : $active->status,
            ]);

            if ($immediate) {
                $company->forceFill([
                    'subscription_status' => Subscription::STATUS_CANCELLED,
                    'subscription_grace_ends_at' => null,
                ])->save();
            }

            return $active->fresh();
        });

        $this->companyResolver->clearCacheForCompany($company);

        return $subscription;
    }

    public function markSubscriptionPaymentFailed(Subscription $subscription, int $graceDays = 7): Subscription
    {
        return DB::transaction(function () use ($subscription, $graceDays) {
            /** @var Subscription $locked */
            $locked = Subscription::whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            $graceEnds = now()->addDays(max(1, $graceDays));

            $locked->update([
                'status' => Subscription::STATUS_GRACE,
                'grace_period_ends_at' => $graceEnds,
                'last_payment_failed_at' => now(),
                'failure_count' => (int) $locked->failure_count + 1,
            ]);

            if ($locked->company_id) {
                $company = Company::whereKey($locked->company_id)->lockForUpdate()->first();
                if ($company && $locked->subscriber_type === $company->getMorphClass()) {
                    $company->forceFill([
                        'subscription_status' => Subscription::STATUS_GRACE,
                        'subscription_grace_ends_at' => $graceEnds,
                    ])->save();
                    $this->companyResolver->clearCacheForCompany($company);
                }
            }

            return $locked->fresh();
        });
    }

    public function expireOverdueSubscriptions(int $graceDays = 7): array
    {
        $movedToGrace = 0;
        $expiredCount = 0;

        DB::transaction(function () use ($graceDays, &$movedToGrace, &$expiredCount) {
            $now = now();

            $activeOverdue = Subscription::query()
                ->where('status', Subscription::STATUS_ACTIVE)
                ->whereNotNull('ends_at')
                ->where('ends_at', '<', $now)
                ->get();

            foreach ($activeOverdue as $sub) {
                if ($sub->auto_renew && $graceDays > 0) {
                    $graceEnd = $sub->ends_at->copy()->addDays($graceDays);
                    if ($graceEnd->isFuture()) {
                        $sub->update([
                            'status' => Subscription::STATUS_GRACE,
                            'grace_period_ends_at' => $graceEnd,
                        ]);
                        $this->syncCompanyStatus($sub, Subscription::STATUS_GRACE, $graceEnd);
                        $movedToGrace++;

                        continue;
                    }
                }

                $sub->update(['status' => Subscription::STATUS_EXPIRED]);
                $this->syncCompanyStatus($sub, Subscription::STATUS_EXPIRED, null);
                app(WalletLedgerService::class)->expireSubscriptionCredits($sub);
                $expiredCount++;
            }

            $graceExpired = Subscription::query()
                ->whereIn('status', [Subscription::STATUS_GRACE, Subscription::STATUS_PAST_DUE])
                ->where(function ($q) use ($now) {
                    $q->where('grace_period_ends_at', '<', $now)
                        ->orWhere(function ($q2) use ($now) {
                            $q2->whereNull('grace_period_ends_at')->where('ends_at', '<', $now);
                        });
                })
                ->get();

            foreach ($graceExpired as $sub) {
                $sub->update(['status' => Subscription::STATUS_EXPIRED]);
                $this->syncCompanyStatus($sub, Subscription::STATUS_EXPIRED, null);
                app(WalletLedgerService::class)->expireSubscriptionCredits($sub);
                $expiredCount++;
            }
        });

        return ['moved_to_grace' => $movedToGrace, 'expired' => $expiredCount];
    }

    /**
     * Validate that a company-created employee/recruiter sub-package never exceeds Super Admin entitlements.
     *
     * @throws QuotaExceededException
     */
    public function validateSubPackageAgainstCompanyEntitlements(Company $company, array $packageData): void
    {
        if ($company->subscription_status === Subscription::STATUS_EXPIRED || $company->subscription_status === Subscription::STATUS_CANCELLED) {
            throw new QuotaExceededException(
                'An active company subscription is required to create or modify employee/recruiter packages.',
                'SUBSCRIPTION_INACTIVE',
                422
            );
        }

        $companyPlan = $this->effectivePlanForCompany($company);
        if (! $companyPlan) {
            return;
        }

        $numericCaps = [
            'max_job_posts' => 'Max Job Posts',
            'max_employers' => 'Max Employers',
            'max_sub_recruiters' => 'Max Sub-Recruiters',
            'max_resume_downloads' => 'Resume Download Limit',
            'max_approved_candidates' => 'Approved Candidates',
            'email_credits' => 'Email Credits',
            'sms_credits' => 'SMS Credits',
            'resume_unlock_credits' => 'Resume Unlock Credits',
            'referral_job_limit' => 'Referral Job Limit',
        ];

        foreach ($numericCaps as $field => $label) {
            $companyCeiling = $companyPlan->{$field};
            $requested = $packageData[$field] ?? null;

            if ($companyCeiling !== null && $requested !== null && (int) $requested > (int) $companyCeiling) {
                throw new QuotaExceededException(
                    "{$label} ({$requested}) exceeds your company subscription ceiling ({$companyCeiling}).",
                    'ENTITLEMENT_CEILING_EXCEEDED',
                    422
                );
            }
        }

        $booleanGates = [
            'allow_cross_company_search' => 'Cross-company talent search',
            'allow_gmail_import' => 'Gmail resume import',
            'allow_csv_import' => 'CSV/Excel import',
            'allow_csv_export' => 'CSV/Excel export',
            'allow_custom_domain' => 'Custom domains',
        ];

        foreach ($booleanGates as $flag => $label) {
            if (! empty($packageData[$flag]) && ! $companyPlan->{$flag}) {
                throw new QuotaExceededException(
                    "{$label} is not included in your current company subscription plan.",
                    'ENTITLEMENT_FEATURE_DISABLED',
                    422
                );
            }
        }
    }

    private function syncCompanyStatus(Subscription $sub, string $status, $graceEndsAt): void
    {
        if (! $sub->company_id) {
            return;
        }

        $company = Company::find($sub->company_id);
        if ($company && $sub->subscriber_type === $company->getMorphClass()) {
            $company->forceFill([
                'subscription_status' => $status,
                'subscription_grace_ends_at' => $graceEndsAt,
            ])->save();
            $this->companyResolver->clearCacheForCompany($company);
        }
    }

    public function activeSubscriberSubscription(Company $company, Model $subscriber): ?Subscription
    {
        return Subscription::query()
            ->where('company_id', $company->id)
            ->where('subscriber_type', $subscriber->getMorphClass())
            ->where('subscriber_id', $subscriber->getKey())
            ->whereIn('status', [Subscription::STATUS_ACTIVE, Subscription::STATUS_GRACE])
            ->with('plan')
            ->latest('id')
            ->first();
    }

    public function cancelSubscriberSubscription(Company $company, Model $subscriber, bool $immediate = false): ?Subscription
    {
        return DB::transaction(function () use ($company, $subscriber, $immediate) {
            $active = $this->activeSubscriberSubscription($company, $subscriber);
            if (! $active) {
                return null;
            }

            $active->update([
                'cancelled_at' => now(),
                'auto_renew' => false,
                'status' => $immediate ? Subscription::STATUS_CANCELLED : $active->status,
            ]);

            if ($immediate && $subscriber instanceof Employee) {
                $subscriber->forceFill([
                    'subscription_status' => Subscription::STATUS_CANCELLED,
                ])->save();
            }

            return $active->fresh();
        });
    }

    public function activateSubscriberPackage(
        Company $company,
        Model $subscriber,
        SubscriptionPlan $plan,
        string $billingCycle = 'monthly',
        string $gateway = 'manual',
        ?string $gatewayTxnId = null,
        float $taxRate = 0.18,
        ?string $stripeSubscriptionId = null,
        ?string $stripeCheckoutSessionId = null,
        ?string $razorpayOrderId = null,
        ?string $razorpayPaymentId = null,
        ?string $razorpaySubscriptionId = null,
        array $extraMetadata = [],
    ): array {
        if ($plan->owner_company_id) {
            $this->validateSubPackageAgainstCompanyEntitlements($company, $plan->toArray());
        }

        return DB::transaction(function () use (
            $company,
            $subscriber,
            $plan,
            $billingCycle,
            $gateway,
            $gatewayTxnId,
            $taxRate,
            $stripeSubscriptionId,
            $stripeCheckoutSessionId,
            $razorpayOrderId,
            $razorpayPaymentId,
            $razorpaySubscriptionId,
            $extraMetadata
        ) {
            Subscription::query()
                ->where('company_id', $company->id)
                ->where('subscriber_type', $subscriber->getMorphClass())
                ->where('subscriber_id', $subscriber->getKey())
                ->whereIn('status', [Subscription::STATUS_ACTIVE, Subscription::STATUS_GRACE, Subscription::STATUS_PAST_DUE])
                ->update(['status' => Subscription::STATUS_CANCELLED, 'cancelled_at' => now()]);

            $cycle = in_array($billingCycle, SubscriptionPlan::INTERVALS, true) ? $billingCycle : 'monthly';
            $startsAt = now();
            $endsAt = $plan->durationEndsAt($startsAt, $cycle);

            $subscription = Subscription::create([
                'company_id' => $company->id,
                'subscriber_type' => $subscriber->getMorphClass(),
                'subscriber_id' => $subscriber->getKey(),
                'plan_id' => $plan->id,
                'billing_cycle' => $cycle,
                'gateway' => $gateway,
                'stripe_subscription_id' => $stripeSubscriptionId,
                'stripe_checkout_session_id' => $stripeCheckoutSessionId,
                'razorpay_order_id' => $razorpayOrderId,
                'razorpay_payment_id' => $razorpayPaymentId,
                'razorpay_subscription_id' => $razorpaySubscriptionId,
                'status' => Subscription::STATUS_ACTIVE,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'auto_renew' => true,
                'metadata' => array_merge(['plan_slug' => $plan->slug, 'tier' => $plan->tier], $extraMetadata),
                'entitlement_snapshot' => $plan->entitlementSnapshot(),
            ]);

            if ($subscriber instanceof Employee) {
                $subscriber->forceFill([
                    'subscription_plan_id' => $plan->id,
                    'subscription_status' => Subscription::STATUS_ACTIVE,
                    'subscription_ends_at' => $endsAt,
                    'is_premium' => true,
                ])->save();

                $subscriber->profiles()->update(['is_premium' => true]);
            }

            $subtotal = $plan->priceForInterval($cycle);
            $taxAmount = round($subtotal * $taxRate, 2);
            $totalAmount = round($subtotal + $taxAmount, 2);

            $transaction = Transaction::create([
                'company_id' => $company->id,
                'subscription_id' => $subscription->id,
                'payer_type' => $subscriber->getMorphClass(),
                'payer_id' => $subscriber->getKey(),
                'gateway' => $gateway,
                'gateway_txn_id' => $gatewayTxnId ?: ('TXN-'.strtoupper(Str::random(12))),
                'order_reference' => 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(8)),
                'amount' => $subtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'currency' => $plan->currency ?: 'INR',
                'status' => Transaction::STATUS_PAID,
                'purpose' => $plan->owner_company_id ? 'tenant_sub_package' : ($subscriber instanceof Employee ? 'employee_subscription' : 'subscriber_subscription'),
                'payload' => array_merge(['plan_name' => $plan->name, 'billing_cycle' => $cycle], $extraMetadata),
                'paid_at' => now(),
            ]);

            $invoice = Invoice::create([
                'company_id' => $company->id,
                'transaction_id' => $transaction->id,
                'subscription_id' => $subscription->id,
                'invoice_number' => 'INV-'.now()->format('Ym').'-'.str_pad((string) $transaction->id, 5, '0', STR_PAD_LEFT).'-'.strtoupper(Str::random(3)),
                'billed_to_name' => $subscriber->fullname ?? $subscriber->company_name ?? $subscriber->name ?? 'Subscriber',
                'billed_to_email' => $subscriber->email ?? null,
                'line_items' => [[
                    'description' => "{$plan->name} (".ucfirst($cycle).')',
                    'qty' => 1,
                    'unit_price' => $subtotal,
                    'total' => $subtotal,
                ]],
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'currency' => $plan->currency ?: 'INR',
                'status' => 'paid',
                'issued_at' => now(),
            ]);

            return ['subscription' => $subscription, 'transaction' => $transaction, 'invoice' => $invoice];
        });
    }

    public function processRefund(Transaction $transaction, float $amount, string $reason, ?int $adminId = null): Refund
    {
        $alreadyRefunded = (float) $transaction->refunds()->sum('refund_amount');
        $remaining = round((float) $transaction->total_amount - $alreadyRefunded, 2);

        if ($amount <= 0 || $amount > $remaining) {
            throw new InvalidArgumentException("Refund amount must be between 0.01 and {$remaining}.");
        }

        return DB::transaction(function () use ($transaction, $amount, $reason, $adminId, $alreadyRefunded) {
            $invoice = $transaction->invoice;

            $refund = Refund::create([
                'company_id' => $transaction->company_id,
                'transaction_id' => $transaction->id,
                'invoice_id' => $invoice?->id,
                'processed_by_admin_id' => $adminId,
                'refund_reference' => 'RFD-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
                'refund_amount' => $amount,
                'currency' => $transaction->currency,
                'reason' => $reason,
                'gateway_refund_id' => 'GW-RFD-'.strtoupper(Str::random(8)),
                'status' => 'processed',
                'processed_at' => now(),
            ]);

            $totalRefunded = round($alreadyRefunded + $amount, 2);
            $isFull = $totalRefunded >= round((float) $transaction->total_amount, 2);

            $transaction->update([
                'status' => $isFull ? Transaction::STATUS_REFUNDED : Transaction::STATUS_PARTIAL_REFUND,
            ]);

            if ($invoice && $isFull) {
                $invoice->update(['status' => 'refunded']);
            }

            return $refund;
        });
    }

    public function verifyRazorpaySignature(string $orderId, string $paymentId, string $signature): bool
    {
        $secret = '';
        if (Schema::hasTable('payment_gateway_configs')) {
            $cfg = PaymentGatewayConfig::where('provider', 'razorpay')->first();
            $decrypted = $cfg?->decryptSecretKey();
            if ($decrypted) {
                $secret = $decrypted;
            }
        }
        if ($secret === '') {
            $secret = (string) config('services.razorpay.secret');
        }
        if ($secret === '' || $orderId === '' || $paymentId === '' || $signature === '') {
            return false;
        }
        $expected = hash_hmac('sha256', "{$orderId}|{$paymentId}", $secret);

        return hash_equals($expected, $signature);
    }
}
