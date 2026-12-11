<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CreditTransaction;
use App\Models\CrossCompanyReward;
use App\Models\ResumeUnlock;
use App\Models\RewardRule;
use App\Models\Wallet;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class CrossCompanyRewardService
{
    public function __construct(private readonly WalletLedgerService $walletService)
    {
    }

    public function resolveRule(int $sourceCompanyId, int $employeeId, string $actionKey = 'cross_company_unlock'): ?RewardRule
    {
        // 1. Candidate-level exception
        $candidateException = RewardRule::where('action_key', $actionKey)
            ->where('employee_id', $employeeId)
            ->where(function ($q) use ($sourceCompanyId) {
                $q->where('company_id', $sourceCompanyId)->orWhereNull('company_id');
            })
            ->where('is_active', true)
            ->orderByRaw('CASE WHEN company_id IS NOT NULL THEN 0 ELSE 1 END')
            ->first();

        if ($candidateException) {
            return $candidateException;
        }

        // 2. Source-company specific override
        $companyOverride = RewardRule::where('action_key', $actionKey)
            ->where('company_id', $sourceCompanyId)
            ->whereNull('employee_id')
            ->where('is_active', true)
            ->first();

        if ($companyOverride) {
            return $companyOverride;
        }

        // 3. Global default rule
        return RewardRule::where('action_key', $actionKey)
            ->whereNull('company_id')
            ->whereNull('employee_id')
            ->where('is_active', true)
            ->first();
    }

    /**
     * Issue source-company reward + platform share retention cleanly after a cross-company resume unlock.
     */
    public function issueUnlockReward(ResumeUnlock $unlock): ?CrossCompanyReward
    {
        $sourceCompanyId = (int) ($unlock->employee?->company_id ?: $unlock->source_company_id);

        // Zero reward for self-access (same company accessing or originally owning the candidate).
        if (!$unlock->is_cross_company || $sourceCompanyId <= 0 || $sourceCompanyId === (int) $unlock->company_id) {
            return null;
        }

        if ((float) $unlock->credits_charged <= 0) {
            return null;
        }

        $existing = CrossCompanyReward::where('resume_unlock_id', $unlock->id)->first();
        if ($existing) {
            return $existing;
        }

        $rule = $this->resolveRule($sourceCompanyId, (int) $unlock->employee_id, 'cross_company_unlock');
        if (!$rule || (float) $rule->source_reward_credits <= 0) {
            return null;
        }

        try {
            return DB::transaction(function () use ($unlock, $sourceCompanyId, $rule) {
                /** @var Company $sourceCompany */
                $sourceCompany = Company::whereKey($sourceCompanyId)->lockForUpdate()->firstOrFail();

                $already = CrossCompanyReward::where('resume_unlock_id', $unlock->id)->lockForUpdate()->first();
                if ($already) {
                    return $already;
                }

                $baseReward = (float) $rule->source_reward_credits;
                $charged = (float) $unlock->credits_charged;
                $granted = $baseReward;
                $status = CrossCompanyReward::STATUS_CREDITED;

                if ($rule->monthly_reward_cap !== null) {
                    $monthStart = now()->startOfMonth();
                    $monthEarned = (float) CrossCompanyReward::where('company_id', $sourceCompany->id)
                        ->where('status', CrossCompanyReward::STATUS_CREDITED)
                        ->where('credited_at', '>=', $monthStart)
                        ->sum('source_reward_credits');

                    $remainingCap = max(0.0, round((float) $rule->monthly_reward_cap - $monthEarned, 2));
                    $granted = min($baseReward, $remainingCap);
                    if ($granted <= 0) {
                        $status = CrossCompanyReward::STATUS_CAPPED;
                    }
                }

                $platformShare = max(0.0, round($charged - $granted, 2));
                $expiresAt = $rule->reward_expiry_days ? now()->addDays((int) $rule->reward_expiry_days) : null;
                $txn = null;

                if ($granted > 0 && $status === CrossCompanyReward::STATUS_CREDITED) {
                    $sourceWallet = $this->walletService->getOrCreateWallet($sourceCompany->id, $sourceCompany);
                    $txn = $this->walletService->credit(
                        wallet: $sourceWallet,
                        amount: $granted,
                        transactionType: CreditTransaction::TYPE_CROSS_COMPANY_REWARD,
                        creditUnit: Wallet::UNIT_RESUME,
                        bucket: Wallet::BUCKET_REWARD,
                        actor: $sourceCompany,
                        related: $unlock,
                        idempotencyKey: "cc-reward:{$unlock->id}",
                        expiresAt: $expiresAt,
                        description: "Cross-company Talent Network reward for candidate #{$unlock->employee_id} (Platform share: {$platformShare})",
                        metadata: [
                            'unlocking_company_id' => $unlock->company_id,
                            'platform_share_credits' => $platformShare,
                            'rule_id' => $rule->id,
                        ]
                    );
                }

                return CrossCompanyReward::create([
                    'company_id' => $sourceCompany->id,
                    'unlocking_company_id' => $unlock->company_id,
                    'resume_unlock_id' => $unlock->id,
                    'reward_rule_id' => $rule->id,
                    'employee_id' => $unlock->employee_id,
                    'credits_charged_consumer' => $charged,
                    'source_reward_credits' => $granted,
                    'platform_share_credits' => $platformShare,
                    'credit_transaction_id' => $txn?->id,
                    'status' => $status,
                    'expires_at' => $expiresAt,
                    'credited_at' => $granted > 0 ? now() : null,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            return CrossCompanyReward::where('resume_unlock_id', $unlock->id)->first();
        }
    }
}
