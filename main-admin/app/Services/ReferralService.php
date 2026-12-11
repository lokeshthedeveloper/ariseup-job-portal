<?php

namespace App\Services;

use App\Exceptions\QuotaExceededException;
use App\Models\CampaignBudget;
use App\Models\Company;
use App\Models\Employee;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\OfferLetter;
use App\Models\Referral;
use App\Models\ReferralAttributionAudit;
use App\Models\ReferralCampaign;
use App\Models\ReferralCampaignAcceptance;
use App\Models\ReferralCommission;
use App\Models\ReferralJobAssignment;
use App\Models\ReferralPackage;
use App\Models\ReferralPartner;
use App\Models\ReferralPartnerPlan;
use App\Models\ReferralPayout;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ReferralService
{
    public function duplicateHash(int $companyId, int $jobPostingId, string $email): string
    {
        return hash('sha256', $companyId . '|' . $jobPostingId . '|' . strtolower(trim($email)));
    }

    public function subscribePartnerToPlan(
        ReferralPartner $partner,
        ReferralPartnerPlan $plan,
        string $billingCycle = 'monthly',
    ): ReferralPartner {
        return DB::transaction(function () use ($partner, $plan, $billingCycle) {
            /** @var ReferralPartner $locked */
            $locked = ReferralPartner::whereKey($partner->id)->lockForUpdate()->firstOrFail();

            $startsAt = now();
            $endsAt = $billingCycle === 'yearly'
                ? $startsAt->copy()->addYear()
                : $startsAt->copy()->addDays(max(1, (int) ($plan->duration_days ?: 30)));

            Subscription::query()
                ->where('subscriber_type', $locked->getMorphClass())
                ->where('subscriber_id', $locked->id)
                ->where('status', Subscription::STATUS_ACTIVE)
                ->update(['status' => Subscription::STATUS_CANCELLED, 'cancelled_at' => now()]);

            $fallbackPlanId = Subscription::where('company_id', $locked->company_id)->value('plan_id')
                ?? SubscriptionPlan::value('id');

            if ($fallbackPlanId) {
                Subscription::create([
                    'company_id' => $locked->company_id,
                    'subscriber_type' => $locked->getMorphClass(),
                    'subscriber_id' => $locked->id,
                    'plan_id' => $fallbackPlanId,
                    'billing_cycle' => $billingCycle === 'yearly' ? 'yearly' : 'monthly',
                    'status' => Subscription::STATUS_ACTIVE,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'metadata' => [
                        'referral_partner_plan_id' => $plan->id,
                        'plan_name' => $plan->name,
                    ],
                ]);
            }

            $locked->update([
                'referral_partner_plan_id' => $plan->id,
                'subscription_status' => 'active',
                'subscription_ends_at' => $endsAt,
            ]);

            return $locked->fresh('plan');
        });
    }

    public function createFundedCampaign(Company $company, JobPosting $job, array $data): ReferralCampaign
    {
        if ((int) $job->company_id !== (int) $company->id) {
            throw new InvalidArgumentException('Job must belong to the active company.');
        }

        $companyPlan = app(BillingAndQuotaService::class)->effectivePlanForCompany($company);
        if ($companyPlan && $companyPlan->referral_job_limit !== null) {
            $activeCampaigns = ReferralCampaign::where('company_id', $company->id)
                ->whereIn('status', ['active', 'funded'])
                ->count();
            if ($activeCampaigns >= (int) $companyPlan->referral_job_limit) {
                throw new QuotaExceededException(
                    "Referral job limit ({$companyPlan->referral_job_limit}) reached for your subscription plan.",
                    'REFERRAL_JOB_LIMIT_REACHED',
                    422
                );
            }
        }

        return DB::transaction(function () use ($company, $job, $data) {
            $totalBudget = (float) $data['total_budget'];
            $rewardAmount = (float) $data['reward_amount'];
            $currency = strtoupper((string) ($data['currency'] ?? $job->currency ?? 'INR'));

            $engagement = app(JobEngagementService::class)->syncForJob($job, [
                'engagement_model' => 'referral_campaign',
                'campaign_budget' => $totalBudget,
                'reward_per_hire' => $rewardAmount,
            ]);

            $budget = CampaignBudget::where('job_posting_id', $job->id)->lockForUpdate()->first();
            if ($budget) {
                $budget->update([
                    'total_budget' => $totalBudget,
                    'remaining_balance' => max(0.0, round($totalBudget - (float) $budget->spent_amount - (float) $budget->reserved_amount, 2)),
                    'reward_per_hire' => $rewardAmount,
                    'currency' => $currency,
                    'status' => $totalBudget > 0 ? 'funded' : 'pending_funding',
                ]);
            } else {
                $budget = CampaignBudget::create([
                    'company_id' => $company->id,
                    'job_engagement_id' => $engagement->id,
                    'job_posting_id' => $job->id,
                    'total_budget' => $totalBudget,
                    'remaining_balance' => $totalBudget,
                    'reward_per_hire' => $rewardAmount,
                    'currency' => $currency,
                    'status' => $totalBudget > 0 ? 'funded' : 'pending_funding',
                ]);
            }

            return ReferralCampaign::create([
                'company_id' => $company->id,
                'job_posting_id' => $job->id,
                'campaign_budget_id' => $budget->id,
                'title' => $data['title'] ?? ("Referral Campaign: {$job->title}"),
                'reward_amount' => $rewardAmount,
                'currency' => $currency,
                'attribution_window_days' => (int) ($data['attribution_window_days'] ?? 90),
                'early_exit_clawback_days' => (int) ($data['early_exit_clawback_days'] ?? 30),
                'require_kyc' => (bool) ($data['require_kyc'] ?? true),
                'status' => 'active',
                'starts_at' => now(),
                'ends_at' => $data['ends_at'] ?? null,
            ]);
        });
    }

    public function acceptCampaign(ReferralPartner $partner, ReferralCampaign $campaign): ReferralCampaignAcceptance
    {
        if ((int) $partner->company_id !== (int) $campaign->company_id) {
            throw new InvalidArgumentException('Campaign belongs to another portal.');
        }

        if ($partner->approval_status !== 'approved' || !$partner->is_active) {
            throw new QuotaExceededException('Your partner account must be approved before accepting campaigns.', 'PARTNER_NOT_APPROVED', 403);
        }

        if ($partner->hasExpiredSubscription()) {
            throw new QuotaExceededException('Your referral partner subscription has expired. Renew your plan to accept campaigns.', 'PARTNER_SUBSCRIPTION_EXPIRED', 403);
        }

        if ($campaign->require_kyc && $partner->kyc_status !== 'verified') {
            throw new QuotaExceededException('KYC verification is required before working on this referral campaign.', 'KYC_REQUIRED', 403);
        }

        if ($campaign->status !== 'active') {
            throw new QuotaExceededException('This referral campaign is not active.', 'CAMPAIGN_INACTIVE', 422);
        }

        $budget = $campaign->budget;
        if ($budget && (float) $budget->remaining_balance < (float) $campaign->reward_amount) {
            throw new QuotaExceededException('Campaign budget is insufficient to accept new submissions.', 'CAMPAIGN_BUDGET_INSUFFICIENT', 422);
        }

        $plan = $partner->plan;
        if ($plan && $plan->max_active_referral_jobs !== null) {
            $activeCount = ReferralCampaignAcceptance::where('referral_partner_id', $partner->id)
                ->where('status', 'accepted')
                ->where('referral_campaign_id', '!=', $campaign->id)
                ->count();
            if ($activeCount >= (int) $plan->max_active_referral_jobs) {
                throw new QuotaExceededException(
                    "Active referral jobs quota ({$plan->max_active_referral_jobs}) reached for plan \"{$plan->name}\".",
                    'REFERRAL_JOB_QUOTA_REACHED',
                    422
                );
            }
        }

        return ReferralCampaignAcceptance::firstOrCreate(
            [
                'referral_campaign_id' => $campaign->id,
                'referral_partner_id' => $partner->id,
            ],
            [
                'company_id' => $campaign->company_id,
                'job_posting_id' => $campaign->job_posting_id,
                'status' => 'accepted',
                'accepted_at' => now(),
            ]
        );
    }

    public function submitReferral(
        ReferralPartner $partner,
        Company $company,
        JobPosting $job,
        array $data
    ): Referral {
        if ($partner->hasExpiredSubscription()) {
            throw new QuotaExceededException(
                'Your referral partner subscription has expired. Renew your plan to submit candidates.',
                'PARTNER_SUBSCRIPTION_EXPIRED',
                403
            );
        }

        $plan = $partner->plan;
        if ($plan && $plan->max_referral_submissions !== null) {
            $subCount = Referral::where('referral_partner_id', $partner->id)->whereNull('withdrawn_at')->count();
            if ($subCount >= (int) $plan->max_referral_submissions) {
                throw new QuotaExceededException(
                    "Maximum referral submissions ({$plan->max_referral_submissions}) reached for your partner plan.",
                    'REFERRAL_SUBMISSION_LIMIT_REACHED',
                    422
                );
            }
        }

        $campaign = ReferralCampaign::where('company_id', $company->id)
            ->where('job_posting_id', $job->id)
            ->where('status', 'active')
            ->with('budget')
            ->first();

        if ($campaign) {
            if ($campaign->require_kyc && $partner->kyc_status !== 'verified') {
                throw new QuotaExceededException('Verified KYC is required to submit candidates to this campaign.', 'KYC_REQUIRED', 403);
            }
            if ($campaign->budget && (float) $campaign->budget->remaining_balance < (float) $campaign->reward_amount) {
                throw new QuotaExceededException('Insufficient campaign budget balance for new referrals.', 'CAMPAIGN_BUDGET_INSUFFICIENT', 422);
            }
        }

        $email = strtolower(trim($data['candidate_email']));
        $hash = $this->duplicateHash($company->id, $job->id, $email);

        $existingReferral = Referral::where('company_id', $company->id)
            ->where('duplicate_check_hash', $hash)
            ->whereNull('withdrawn_at')
            ->latest('id')
            ->first();

        if ($existingReferral) {
            $attributionActive = !$existingReferral->attribution_expires_at || $existingReferral->attribution_expires_at->isFuture();
            if ($attributionActive) {
                throw ValidationException::withMessages([
                    'candidate_email' => ['This candidate has already been referred for this job opening within the attribution window.'],
                ]);
            }
        }

        $alreadyApplied = JobApplication::where('company_id', $company->id)
            ->where('job_posting_id', $job->id)
            ->whereHas('employee', fn ($q) => $q->where('email', $email))
            ->exists();

        if ($alreadyApplied) {
            throw ValidationException::withMessages([
                'candidate_email' => ['This candidate has already applied directly for this job opening.'],
            ]);
        }

        $windowDays = (int) ($campaign?->attribution_window_days ?? 90);

        return DB::transaction(function () use ($company, $partner, $job, $campaign, $data, $email, $hash, $windowDays, $existingReferral) {
            $referral = Referral::create([
                'company_id' => $company->id,
                'referral_partner_id' => $partner->id,
                'job_posting_id' => $job->id,
                'referral_campaign_id' => $campaign?->id,
                'candidate_name' => trim($data['candidate_name']),
                'candidate_email' => $email,
                'candidate_phone' => trim($data['candidate_phone']),
                'referral_link_token' => 'ref_' . Str::random(24),
                'notes' => $data['notes'] ?? null,
                'journey_stage' => 'referred',
                'attribution_expires_at' => now()->addDays($windowDays),
                'duplicate_check_hash' => $hash,
            ]);

            if ($existingReferral) {
                ReferralAttributionAudit::create([
                    'company_id' => $company->id,
                    'referral_id' => $referral->id,
                    'previous_partner_id' => $existingReferral->referral_partner_id,
                    'new_partner_id' => $partner->id,
                    'event_type' => 'reattributed_after_expiry',
                    'reason' => 'Previous attribution window expired cleanly.',
                    'changed_by_type' => ReferralPartner::class,
                    'changed_by_id' => $partner->id,
                ]);
            }

            return $referral;
        });
    }

    public function linkApplicationIfReferred(
        JobApplication $application,
        Employee $employee,
        ?string $referralToken = null
    ): ?Referral {
        $referral = null;

        if ($referralToken) {
            $referral = Referral::where('company_id', $application->company_id)
                ->where('referral_link_token', $referralToken)
                ->where('job_posting_id', $application->job_posting_id)
                ->whereNull('withdrawn_at')
                ->first();

            if (!$referral) {
                $partner = ReferralPartner::where('company_id', $application->company_id)
                    ->where('referral_code', $referralToken)
                    ->where('approval_status', 'approved')
                    ->where('is_active', true)
                    ->first();

                if ($partner && !$partner->hasExpiredSubscription()) {
                    $hash = $this->duplicateHash($application->company_id, $application->job_posting_id, $employee->email);
                    $referral = Referral::firstOrCreate(
                        [
                            'company_id' => $application->company_id,
                            'duplicate_check_hash' => $hash,
                        ],
                        [
                            'referral_partner_id' => $partner->id,
                            'job_posting_id' => $application->job_posting_id,
                            'candidate_name' => $employee->fullname,
                            'candidate_email' => strtolower($employee->email),
                            'candidate_phone' => $employee->mobile_number,
                            'referral_link_token' => 'ref_' . Str::random(24),
                            'journey_stage' => 'applied',
                            'attribution_expires_at' => now()->addDays(90),
                        ]
                    );
                }
            }
        }

        if (!$referral) {
            $hash = $this->duplicateHash($application->company_id, $application->job_posting_id, $employee->email);
            $referral = Referral::where('company_id', $application->company_id)
                ->where('duplicate_check_hash', $hash)
                ->whereNull('withdrawn_at')
                ->latest('id')
                ->first();
        }

        if (!$referral || ($referral->attribution_expires_at && $referral->attribution_expires_at->isPast())) {
            return null;
        }

        $referral->update([
            'employee_id' => $employee->id,
            'job_application_id' => $application->id,
            'journey_stage' => 'applied',
        ]);

        $application->update(['referral_id' => $referral->id]);

        return $referral;
    }

    public function syncJourneyOnAtsStage(JobApplication $application, string $toStageSlug): void
    {
        if (!$application->referral_id) {
            return;
        }

        $referral = Referral::with('campaign.budget')->find($application->referral_id);
        if (!$referral || $referral->withdrawn_at) {
            return;
        }

        if (!in_array($referral->journey_stage, ['commission_earned', 'commission_paid', 'withdrawn'], true)) {
            $referral->update(['journey_stage' => $toStageSlug]);
        }

        $package = $this->resolvePackageForReferral($referral);
        $triggerStage = $package?->payout_trigger_stage ?: 'joined';

        if ($toStageSlug === $triggerStage && !ReferralCommission::where('referral_id', $referral->id)->exists()) {
            $this->calculateAndCreateCommission($referral, $application, $package);
        }
    }

    public function resolvePackageForReferral(Referral $referral): ?ReferralPackage
    {
        $assignment = ReferralJobAssignment::query()
            ->where('company_id', $referral->company_id)
            ->where('job_posting_id', $referral->job_posting_id)
            ->where(function ($q) use ($referral) {
                $q->where('referral_partner_id', $referral->referral_partner_id)
                    ->orWhereNull('referral_partner_id');
            })
            ->with('package')
            ->orderByRaw('CASE WHEN referral_partner_id IS NOT NULL THEN 0 ELSE 1 END')
            ->first();

        if ($assignment?->package) {
            return $assignment->package;
        }

        return ReferralPackage::where('company_id', $referral->company_id)
            ->where('is_active', true)
            ->orderBy('id')
            ->first();
    }

    public function calculateAndCreateCommission(
        Referral $referral,
        JobApplication $application,
        ?ReferralPackage $package = null
    ): ?ReferralCommission {
        $campaign = $referral->campaign ?? ReferralCampaign::where('company_id', $referral->company_id)
            ->where('job_posting_id', $referral->job_posting_id)
            ->where('status', 'active')
            ->first();

        if (!$package && !$campaign) {
            return null;
        }

        return DB::transaction(function () use ($referral, $application, $package, $campaign) {
            $gross = 0.0;
            $currency = 'INR';

            if ($campaign) {
                $gross = (float) $campaign->reward_amount;
                $currency = $campaign->currency ?: 'INR';
            }

            if ($package) {
                $assignment = ReferralJobAssignment::query()
                    ->where('company_id', $referral->company_id)
                    ->where('job_posting_id', $referral->job_posting_id)
                    ->where('referral_package_id', $package->id)
                    ->first();

                $rateValue = (float) ($assignment?->custom_commission_value ?? $package->commission_value);
                $currency = $package->currency ?: $currency;

                if ($package->commission_model === 'salary_percentage') {
                    $offeredCtc = OfferLetter::where('job_application_id', $application->id)->latest()->value('offered_ctc');
                    $baseSalary = (float) ($offeredCtc ?: $application->jobPosting?->salary_max ?: $application->jobPosting?->salary_min ?: 0);
                    $gross = round(($baseSalary * $rateValue) / 100, 2);
                } elseif (!$campaign || $assignment) {
                    $gross = $rateValue;
                }
            }

            if ($gross <= 0) {
                return null;
            }

            $budgetId = null;
            $budget = CampaignBudget::where('job_posting_id', $referral->job_posting_id)->lockForUpdate()->first();
            if ($budget) {
                if ((float) $budget->remaining_balance < $gross) {
                    $budget->update(['status' => 'exhausted']);
                    throw new QuotaExceededException('Campaign budget insufficient to award referral commission.', 'CAMPAIGN_BUDGET_INSUFFICIENT', 422);
                }
                $budget->update([
                    'reserved_amount' => round((float) $budget->reserved_amount + $gross, 2),
                    'remaining_balance' => round((float) $budget->remaining_balance - $gross, 2),
                ]);
                $budgetId = $budget->id;
            }

            $commission = ReferralCommission::create([
                'company_id' => $referral->company_id,
                'referral_id' => $referral->id,
                'referral_partner_id' => $referral->referral_partner_id,
                'campaign_budget_id' => $budgetId,
                'gross_amount' => $gross,
                'platform_fee' => 0,
                'net_amount' => $gross,
                'currency' => $currency,
                'status' => 'pending',
                'earned_at' => now(),
            ]);

            $referral->update(['journey_stage' => 'commission_earned']);

            return $commission;
        });
    }

    public function processCommissionPayout(
        ReferralCommission $commission,
        string $payoutMethod,
        string $payoutReference,
        ?Model $actor = null
    ): ReferralPayout {
        return DB::transaction(function () use ($commission, $payoutMethod, $payoutReference) {
            /** @var ReferralCommission $locked */
            $locked = ReferralCommission::whereKey($commission->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'paid') {
                return $locked->payout;
            }

            if (in_array($locked->status, ['cancelled', 'clawback_disputed'], true)) {
                throw new InvalidArgumentException('Cannot pay out a cancelled or disputed commission.');
            }

            if ($locked->campaign_budget_id) {
                $budget = CampaignBudget::whereKey($locked->campaign_budget_id)->lockForUpdate()->first();
                if ($budget) {
                    $net = (float) $locked->net_amount;
                    $budget->update([
                        'reserved_amount' => max(0.0, round((float) $budget->reserved_amount - $net, 2)),
                        'spent_amount' => round((float) $budget->spent_amount + $net, 2),
                        'status' => (float) $budget->remaining_balance <= 0 ? 'exhausted' : $budget->status,
                    ]);
                }
            }

            $payout = ReferralPayout::create([
                'company_id' => $locked->company_id,
                'referral_partner_id' => $locked->referral_partner_id,
                'amount' => $locked->net_amount,
                'currency' => $locked->currency,
                'payout_method' => $payoutMethod,
                'payout_reference' => $payoutReference,
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            $locked->update([
                'referral_payout_id' => $payout->id,
                'status' => 'paid',
                'approved_at' => $locked->approved_at ?? now(),
            ]);

            $locked->referral?->update(['journey_stage' => 'commission_paid']);

            return $payout;
        });
    }

    public function withdrawCandidate(Referral $referral, string $reason, ?Model $actor = null): Referral
    {
        return DB::transaction(function () use ($referral, $reason, $actor) {
            /** @var Referral $locked */
            $locked = Referral::whereKey($referral->id)->lockForUpdate()->firstOrFail();
            $locked->update([
                'withdrawn_at' => now(),
                'withdrawal_reason' => $reason,
                'journey_stage' => 'withdrawn',
            ]);

            $commission = ReferralCommission::where('referral_id', $locked->id)
                ->whereIn('status', ['pending', 'approved'])
                ->lockForUpdate()
                ->first();

            if ($commission) {
                $this->releaseBudgetAndCancelCommission($commission, 'Candidate withdrawn: ' . $reason);
            }

            ReferralAttributionAudit::create([
                'company_id' => $locked->company_id,
                'referral_id' => $locked->id,
                'previous_partner_id' => $locked->referral_partner_id,
                'event_type' => 'candidate_withdrawn',
                'reason' => $reason,
                'changed_by_type' => $actor?->getMorphClass(),
                'changed_by_id' => $actor?->getKey(),
            ]);

            return $locked->fresh();
        });
    }

    public function clawbackEarlyExit(ReferralCommission $commission, string $reason, ?Model $actor = null): ReferralCommission
    {
        return DB::transaction(function () use ($commission, $reason, $actor) {
            /** @var ReferralCommission $locked */
            $locked = ReferralCommission::whereKey($commission->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'paid') {
                $locked->update([
                    'status' => 'clawback_disputed',
                    'dispute_status' => 'open',
                    'dispute_reason' => $reason,
                    'clawback_at' => now(),
                ]);
            } else {
                $this->releaseBudgetAndCancelCommission($locked, 'Candidate early exit: ' . $reason);
                $locked->update(['clawback_at' => now()]);
            }

            if ($locked->referral) {
                ReferralAttributionAudit::create([
                    'company_id' => $locked->company_id,
                    'referral_id' => $locked->referral_id,
                    'previous_partner_id' => $locked->referral_partner_id,
                    'event_type' => 'early_exit_clawback',
                    'reason' => $reason,
                    'changed_by_type' => $actor?->getMorphClass(),
                    'changed_by_id' => $actor?->getKey(),
                ]);
            }

            return $locked->fresh();
        });
    }

    public function reassignAttribution(Referral $referral, ReferralPartner $newPartner, string $reason, ?Model $actor = null): Referral
    {
        if ((int) $newPartner->company_id !== (int) $referral->company_id) {
            throw new InvalidArgumentException('Partner does not belong to the active portal.');
        }

        return DB::transaction(function () use ($referral, $newPartner, $reason, $actor) {
            /** @var Referral $locked */
            $locked = Referral::whereKey($referral->id)->lockForUpdate()->firstOrFail();
            $prevId = $locked->referral_partner_id;

            $locked->update(['referral_partner_id' => $newPartner->id]);

            ReferralCommission::where('referral_id', $locked->id)
                ->whereIn('status', ['pending', 'approved'])
                ->update(['referral_partner_id' => $newPartner->id]);

            ReferralAttributionAudit::create([
                'company_id' => $locked->company_id,
                'referral_id' => $locked->id,
                'previous_partner_id' => $prevId,
                'new_partner_id' => $newPartner->id,
                'event_type' => 'manual_reattribution',
                'reason' => $reason,
                'changed_by_type' => $actor?->getMorphClass(),
                'changed_by_id' => $actor?->getKey(),
            ]);

            return $locked->fresh();
        });
    }

    private function releaseBudgetAndCancelCommission(ReferralCommission $commission, string $reason): void
    {
        if ($commission->campaign_budget_id) {
            $budget = CampaignBudget::whereKey($commission->campaign_budget_id)->lockForUpdate()->first();
            if ($budget) {
                $amt = (float) $commission->net_amount;
                $budget->update([
                    'reserved_amount' => max(0.0, round((float) $budget->reserved_amount - $amt, 2)),
                    'remaining_balance' => round((float) $budget->remaining_balance + $amt, 2),
                    'status' => 'funded',
                ]);
            }
        }

        $commission->update([
            'status' => 'cancelled',
            'dispute_status' => 'closed',
            'dispute_reason' => $reason,
        ]);
    }
}
