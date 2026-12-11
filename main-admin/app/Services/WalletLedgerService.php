<?php

namespace App\Services;

use App\Exceptions\QuotaExceededException;
use App\Models\Company;
use App\Models\CreditAllocation;
use App\Models\CreditPolicy;
use App\Models\CreditRule;
use App\Models\CreditTransaction;
use App\Models\Subscription;
use App\Models\UsageTransaction;
use App\Models\Wallet;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class WalletLedgerService
{
    public const VALID_BUCKETS = [
        Wallet::BUCKET_SUBSCRIPTION,
        Wallet::BUCKET_PURCHASED,
        Wallet::BUCKET_REWARD,
        Wallet::BUCKET_PROMOTIONAL,
        Wallet::BUCKET_ALLOCATED,
    ];

    public const VALID_UNITS = [
        Wallet::UNIT_RESUME,
        Wallet::UNIT_EMAIL,
        Wallet::UNIT_SMS,
    ];

    public function getOrCreateWallet(int $companyId, Model $owner, string $currency = 'INR'): Wallet
    {
        $ownerType = $owner->getMorphClass();
        $ownerId = (int) $owner->getKey();

        $existing = Wallet::query()
            ->where('company_id', $companyId)
            ->where('owner_type', $ownerType)
            ->where('owner_id', $ownerId)
            ->first();

        if ($existing) {
            return $existing;
        }

        try {
            return Wallet::create([
                'company_id' => $companyId,
                'owner_type' => $ownerType,
                'owner_id' => $ownerId,
                'currency' => $currency,
                'is_active' => true,
            ]);
        } catch (UniqueConstraintViolationException) {
            return Wallet::query()
                ->where('company_id', $companyId)
                ->where('owner_type', $ownerType)
                ->where('owner_id', $ownerId)
                ->firstOrFail();
        }
    }

    public function credit(
        Wallet $wallet,
        float $amount,
        string $transactionType,
        string $creditUnit = Wallet::UNIT_RESUME,
        string $bucket = Wallet::BUCKET_PURCHASED,
        ?Model $actor = null,
        ?Model $related = null,
        ?string $idempotencyKey = null,
        ?CarbonInterface $expiresAt = null,
        ?int $subscriptionId = null,
        ?string $description = null,
        array $metadata = [],
        ?int $fromWalletId = null,
    ): CreditTransaction {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Credit amount must be positive.');
        }

        $unit = in_array($creditUnit, self::VALID_UNITS, true) ? $creditUnit : Wallet::UNIT_RESUME;
        $bucket = in_array($bucket, self::VALID_BUCKETS, true) ? $bucket : Wallet::BUCKET_PURCHASED;

        if ($idempotencyKey !== null) {
            $existing = CreditTransaction::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }
        }

        try {
            return DB::transaction(function () use (
                $wallet,
                $amount,
                $transactionType,
                $unit,
                $bucket,
                $actor,
                $related,
                $idempotencyKey,
                $expiresAt,
                $subscriptionId,
                $description,
                $metadata,
                $fromWalletId
            ) {
                if ($idempotencyKey !== null) {
                    $existing = CreditTransaction::where('idempotency_key', $idempotencyKey)->first();
                    if ($existing) {
                        return $existing;
                    }
                }

                /** @var Wallet $locked */
                $locked = Wallet::whereKey($wallet->id)->lockForUpdate()->firstOrFail();
                $this->expireLockedWalletLots($locked);
                $locked->refresh();

                $prev = $this->balanceForUnit($locked, $unit);
                $next = round($prev + $amount, 2);

                $this->addAmountToLockedWallet($locked, $unit, $bucket, $amount);

                CreditAllocation::create([
                    'company_id' => $locked->company_id,
                    'from_wallet_id' => $fromWalletId,
                    'to_wallet_id' => $locked->id,
                    'subscription_id' => $subscriptionId,
                    'credit_unit' => $unit,
                    'source_bucket' => $bucket,
                    'initial_amount' => $amount,
                    'remaining_amount' => $amount,
                    'allocated_by_type' => $actor?->getMorphClass(),
                    'allocated_by_id' => $actor?->getKey(),
                    'status' => CreditAllocation::STATUS_ACTIVE,
                    'expires_at' => $expiresAt,
                    'notes' => $description,
                ]);

                return CreditTransaction::create([
                    'company_id' => $locked->company_id,
                    'user_type' => $actor?->getMorphClass(),
                    'user_id' => $actor?->getKey(),
                    'wallet_id' => $locked->id,
                    'transaction_type' => $transactionType,
                    'credit_unit' => $unit,
                    'bucket' => $bucket,
                    'credits_added' => $amount,
                    'credits_deducted' => 0,
                    'previous_balance' => $prev,
                    'new_balance' => $next,
                    'related_type' => $related?->getMorphClass(),
                    'related_id' => $related?->getKey(),
                    'idempotency_key' => $idempotencyKey,
                    'reference' => 'CRD-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(6)),
                    'description' => $description,
                    'expires_at' => $expiresAt,
                    'metadata' => $metadata,
                ]);
            });
        } catch (UniqueConstraintViolationException $e) {
            if ($idempotencyKey !== null) {
                $existing = CreditTransaction::where('idempotency_key', $idempotencyKey)->first();
                if ($existing) {
                    return $existing;
                }
            }
            throw $e;
        }
    }

    public function debit(
        Wallet $wallet,
        float $amount,
        string $transactionType,
        string $creditUnit = Wallet::UNIT_RESUME,
        ?Model $actor = null,
        ?Model $related = null,
        ?string $idempotencyKey = null,
        ?string $description = null,
        array $metadata = [],
        ?string $usageAction = null,
    ): CreditTransaction {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Debit amount must be positive.');
        }

        $unit = in_array($creditUnit, self::VALID_UNITS, true) ? $creditUnit : Wallet::UNIT_RESUME;

        if ($idempotencyKey !== null) {
            $existing = CreditTransaction::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }
        }

        try {
            return DB::transaction(function () use (
                $wallet,
                $amount,
                $transactionType,
                $unit,
                $actor,
                $related,
                $idempotencyKey,
                $description,
                $metadata,
                $usageAction
            ) {
                if ($idempotencyKey !== null) {
                    $existing = CreditTransaction::where('idempotency_key', $idempotencyKey)->first();
                    if ($existing) {
                        return $existing;
                    }
                }

                /** @var Wallet $locked */
                $locked = Wallet::whereKey($wallet->id)->lockForUpdate()->firstOrFail();
                $this->expireLockedWalletLots($locked);
                $locked->refresh();

                $prev = $this->balanceForUnit($locked, $unit);
                if ($prev < $amount) {
                    throw new QuotaExceededException(
                        "Insufficient {$unit} credits. Required: {$amount}, available: {$prev}.",
                        'INSUFFICIENT_CREDITS',
                        402
                    );
                }

                $policy = $this->resolvePolicy((int) $locked->company_id);
                $order = $policy->deduction_order ?: ['subscription', 'allocated', 'promotional', 'reward', 'purchased'];
                $consumedBuckets = $this->consumeLotsAndDeduct($locked, $unit, $amount, $order);

                $locked->refresh();
                $next = $this->balanceForUnit($locked, $unit);

                $txn = CreditTransaction::create([
                    'company_id' => $locked->company_id,
                    'user_type' => $actor?->getMorphClass(),
                    'user_id' => $actor?->getKey(),
                    'wallet_id' => $locked->id,
                    'transaction_type' => $transactionType,
                    'credit_unit' => $unit,
                    'bucket' => count($consumedBuckets) === 1 ? array_key_first($consumedBuckets) : 'mixed',
                    'credits_added' => 0,
                    'credits_deducted' => $amount,
                    'previous_balance' => $prev,
                    'new_balance' => $next,
                    'related_type' => $related?->getMorphClass(),
                    'related_id' => $related?->getKey(),
                    'idempotency_key' => $idempotencyKey,
                    'reference' => 'DEB-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(6)),
                    'description' => $description,
                    'metadata' => array_merge($metadata, ['buckets_consumed' => $consumedBuckets]),
                ]);

                if ($usageAction && $actor) {
                    UsageTransaction::create([
                        'company_id' => $locked->company_id,
                        'actor_type' => $actor->getMorphClass(),
                        'actor_id' => $actor->getKey(),
                        'wallet_id' => $locked->id,
                        'credit_transaction_id' => $txn->id,
                        'action' => $usageAction,
                        'subject_type' => $related?->getMorphClass(),
                        'subject_id' => $related?->getKey(),
                        'credits_used' => $amount,
                        'credit_unit' => $unit,
                        'was_free_repeat' => false,
                        'metadata' => $metadata,
                    ]);
                }

                return $txn;
            });
        } catch (UniqueConstraintViolationException $e) {
            if ($idempotencyKey !== null) {
                $existing = CreditTransaction::where('idempotency_key', $idempotencyKey)->first();
                if ($existing) {
                    return $existing;
                }
            }
            throw $e;
        }
    }

    /**
     * Atomically allocate credits from company wallet to an internal recruiter/staff wallet without violating ceilings.
     *
     * @return array{debit: CreditTransaction, credit: CreditTransaction, recipient_wallet: Wallet}
     */
    public function allocateToRecruiter(
        Company $company,
        Model $recipient,
        float $amount,
        string $creditUnit = Wallet::UNIT_RESUME,
        ?Model $actor = null,
        ?CarbonInterface $expiresAt = null,
        ?string $notes = null,
        ?string $idempotencyKey = null,
    ): array {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Allocation amount must be positive.');
        }

        if (isset($recipient->company_id) && (int) $recipient->company_id !== (int) $company->id) {
            throw new InvalidArgumentException('Recipient does not belong to the active company.');
        }

        $unit = in_array($creditUnit, self::VALID_UNITS, true) ? $creditUnit : Wallet::UNIT_RESUME;
        $companyWallet = $this->getOrCreateWallet($company->id, $company);
        $recipientWallet = $this->getOrCreateWallet($company->id, $recipient);

        if ((int) $companyWallet->id === (int) $recipientWallet->id) {
            throw new InvalidArgumentException('Cannot allocate from a wallet to itself.');
        }

        return DB::transaction(function () use (
            $companyWallet,
            $recipientWallet,
            $amount,
            $unit,
            $actor,
            $recipient,
            $expiresAt,
            $notes,
            $idempotencyKey
        ) {
            $debitKey = $idempotencyKey ? "alloc-deb:{$idempotencyKey}" : null;
            $creditKey = $idempotencyKey ? "alloc-crd:{$idempotencyKey}" : null;

            if ($debitKey && $creditKey) {
                $prevDeb = CreditTransaction::where('idempotency_key', $debitKey)->first();
                $prevCrd = CreditTransaction::where('idempotency_key', $creditKey)->first();
                if ($prevDeb && $prevCrd) {
                    return ['debit' => $prevDeb, 'credit' => $prevCrd, 'recipient_wallet' => $recipientWallet->fresh()];
                }
            }

            // Lock both wallets in canonical ID order to prevent PostgreSQL AB-BA deadlocks.
            Wallet::whereIn('id', [$companyWallet->id, $recipientWallet->id])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $debitTxn = $this->debit(
                wallet: $companyWallet,
                amount: $amount,
                transactionType: CreditTransaction::TYPE_EMPLOYEE_ALLOCATION,
                creditUnit: $unit,
                actor: $actor,
                related: $recipient,
                idempotencyKey: $debitKey,
                description: $notes ?: "Allocated {$amount} {$unit} credits to recruiter #" . $recipient->getKey(),
            );

            $creditTxn = $this->credit(
                wallet: $recipientWallet,
                amount: $amount,
                transactionType: CreditTransaction::TYPE_EMPLOYEE_ALLOCATION,
                creditUnit: $unit,
                bucket: Wallet::BUCKET_ALLOCATED,
                actor: $actor,
                related: $companyWallet,
                idempotencyKey: $creditKey,
                expiresAt: $expiresAt,
                description: $notes ?: "Company-funded {$unit} credit allocation",
                fromWalletId: $companyWallet->id,
            );

            return [
                'debit' => $debitTxn,
                'credit' => $creditTxn,
                'recipient_wallet' => $recipientWallet->fresh(),
            ];
        });
    }

    public function grantPlanCreditsForSubscription(Company $company, Subscription $subscription): void
    {
        $plan = $subscription->plan;
        if (!$plan) {
            return;
        }

        $wallet = $this->getOrCreateWallet($company->id, $company);
        $expiresAt = $plan->credit_expiry_days
            ? now()->addDays((int) $plan->credit_expiry_days)
            : $subscription->ends_at;

        $stamp = $subscription->updated_at?->timestamp ?? $subscription->starts_at?->timestamp ?? time();

        if (($plan->resume_unlock_credits ?? 0) > 0) {
            $this->credit(
                wallet: $wallet,
                amount: (float) $plan->resume_unlock_credits,
                transactionType: CreditTransaction::TYPE_SUBSCRIPTION_CREDIT,
                creditUnit: Wallet::UNIT_RESUME,
                bucket: Wallet::BUCKET_SUBSCRIPTION,
                actor: $company,
                related: $subscription,
                idempotencyKey: "sub-grant:{$subscription->id}:resume:{$stamp}",
                expiresAt: $expiresAt,
                subscriptionId: $subscription->id,
                description: "Subscription grant ({$plan->name}) — Resume Unlock Credits"
            );
        }

        if (($plan->email_credits ?? 0) > 0) {
            $this->credit(
                wallet: $wallet,
                amount: (float) $plan->email_credits,
                transactionType: CreditTransaction::TYPE_SUBSCRIPTION_CREDIT,
                creditUnit: Wallet::UNIT_EMAIL,
                bucket: Wallet::BUCKET_SUBSCRIPTION,
                actor: $company,
                related: $subscription,
                idempotencyKey: "sub-grant:{$subscription->id}:email:{$stamp}",
                expiresAt: $expiresAt,
                subscriptionId: $subscription->id,
                description: "Subscription grant ({$plan->name}) — Email Credits"
            );
        }

        if (($plan->sms_credits ?? 0) > 0) {
            $this->credit(
                wallet: $wallet,
                amount: (float) $plan->sms_credits,
                transactionType: CreditTransaction::TYPE_SUBSCRIPTION_CREDIT,
                creditUnit: Wallet::UNIT_SMS,
                bucket: Wallet::BUCKET_SUBSCRIPTION,
                actor: $company,
                related: $subscription,
                idempotencyKey: "sub-grant:{$subscription->id}:sms:{$stamp}",
                expiresAt: $expiresAt,
                subscriptionId: $subscription->id,
                description: "Subscription grant ({$plan->name}) — SMS Credits"
            );
        }
    }

    public function expireSubscriptionCredits(Subscription $subscription): int
    {
        $lots = CreditAllocation::query()
            ->where('subscription_id', $subscription->id)
            ->where('status', CreditAllocation::STATUS_ACTIVE)
            ->where('remaining_amount', '>', 0)
            ->get();

        if ($lots->isEmpty()) {
            return 0;
        }

        $plan = $subscription->plan;
        $allowRollover = (bool) ($plan?->allow_credit_rollover ?? false);
        $maxRollover = $plan?->max_rollover_credits;
        $expiredLots = 0;

        foreach ($lots as $lot) {
            DB::transaction(function () use ($lot, $allowRollover, $maxRollover, &$expiredLots) {
                /** @var CreditAllocation $lockedLot */
                $lockedLot = CreditAllocation::whereKey($lot->id)->lockForUpdate()->first();
                if (!$lockedLot || $lockedLot->status !== CreditAllocation::STATUS_ACTIVE || (float) $lockedLot->remaining_amount <= 0) {
                    return;
                }

                /** @var Wallet $wallet */
                $wallet = Wallet::whereKey($lockedLot->to_wallet_id)->lockForUpdate()->firstOrFail();

                $remaining = (float) $lockedLot->remaining_amount;
                $keep = 0.0;
                if ($allowRollover && $lockedLot->credit_unit === Wallet::UNIT_RESUME) {
                    $keep = $maxRollover !== null ? min($remaining, (float) $maxRollover) : $remaining;
                }

                $toExpire = round(max(0.0, $remaining - $keep), 2);
                if ($toExpire > 0) {
                    $this->recordLotExpiration($wallet, $lockedLot, $toExpire, 'Subscription expired');
                }

                if ($keep > 0) {
                    $lockedLot->update([
                        'remaining_amount' => $keep,
                        'rolled_over' => true,
                        'expires_at' => now()->addDays(30),
                    ]);
                } else {
                    $lockedLot->update([
                        'remaining_amount' => 0,
                        'status' => CreditAllocation::STATUS_EXPIRED,
                        'expired_at' => now(),
                    ]);
                }

                $expiredLots++;
            });
        }

        return $expiredLots;
    }

    public function expireOverdueCredits(): int
    {
        $dueIds = CreditAllocation::query()
            ->where('status', CreditAllocation::STATUS_ACTIVE)
            ->where('remaining_amount', '>', 0)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->pluck('to_wallet_id')
            ->unique()
            ->all();

        $expired = 0;
        foreach ($dueIds as $walletId) {
            DB::transaction(function () use ($walletId, &$expired) {
                /** @var Wallet|null $wallet */
                $wallet = Wallet::whereKey($walletId)->lockForUpdate()->first();
                if ($wallet) {
                    $expired += $this->expireLockedWalletLots($wallet);
                }
            });
        }

        return $expired;
    }

    public function resolveRule(int $companyId, string $operationKey): ?CreditRule
    {
        $override = CreditRule::where('company_id', $companyId)
            ->where('operation_key', $operationKey)
            ->where('is_active', true)
            ->first();

        if ($override) {
            return $override;
        }

        return CreditRule::whereNull('company_id')
            ->where('operation_key', $operationKey)
            ->where('is_active', true)
            ->first();
    }

    public function resolvePolicy(int $companyId): CreditPolicy
    {
        $override = CreditPolicy::where('company_id', $companyId)->first();
        if ($override) {
            return $override;
        }

        return CreditPolicy::whereNull('company_id')->first() ?? new CreditPolicy([
            'deduction_order' => ['subscription', 'allocated', 'promotional', 'reward', 'purchased'],
            'allow_rollover' => false,
            'unlock_uniqueness_scope' => 'company',
            'charge_subsequent_views' => false,
            'allow_negative_balance' => false,
        ]);
    }

    public function refreshWalletForExpiry(Wallet $wallet): Wallet
    {
        return DB::transaction(function () use ($wallet) {
            /** @var Wallet $locked */
            $locked = Wallet::whereKey($wallet->id)->lockForUpdate()->firstOrFail();
            $this->expireLockedWalletLots($locked);

            return $locked->fresh();
        });
    }

    private function expireLockedWalletLots(Wallet $lockedWallet): int
    {
        $dueLots = CreditAllocation::query()
            ->where('to_wallet_id', $lockedWallet->id)
            ->where('status', CreditAllocation::STATUS_ACTIVE)
            ->where('remaining_amount', '>', 0)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->lockForUpdate()
            ->get();

        $count = 0;
        foreach ($dueLots as $lot) {
            $amount = (float) $lot->remaining_amount;
            if ($amount > 0) {
                $this->recordLotExpiration($lockedWallet, $lot, $amount, 'Credits expired per validity window');
            }
            $lot->update([
                'remaining_amount' => 0,
                'status' => CreditAllocation::STATUS_EXPIRED,
                'expired_at' => now(),
            ]);
            $count++;
        }

        return $count;
    }

    private function recordLotExpiration(Wallet $lockedWallet, CreditAllocation $lot, float $toExpire, string $reason): void
    {
        $unit = $lot->credit_unit;
        $prev = $this->balanceForUnit($lockedWallet, $unit);
        $actualDeduct = min($prev, $toExpire);

        if ($actualDeduct <= 0) {
            return;
        }

        $this->subtractBucketFromLockedWallet($lockedWallet, $unit, $lot->source_bucket, $actualDeduct);
        $next = $this->balanceForUnit($lockedWallet, $unit);

        CreditTransaction::create([
            'company_id' => $lockedWallet->company_id,
            'wallet_id' => $lockedWallet->id,
            'transaction_type' => CreditTransaction::TYPE_CREDIT_EXPIRY,
            'credit_unit' => $unit,
            'bucket' => $lot->source_bucket,
            'credits_added' => 0,
            'credits_deducted' => $actualDeduct,
            'previous_balance' => $prev,
            'new_balance' => $next,
            'related_type' => CreditAllocation::class,
            'related_id' => $lot->id,
            'reference' => 'EXP-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(6)),
            'description' => $reason,
        ]);
    }

    private function balanceForUnit(Wallet $wallet, string $unit): float
    {
        return match ($unit) {
            Wallet::UNIT_EMAIL => (float) $wallet->email_credits,
            Wallet::UNIT_SMS => (float) $wallet->sms_credits,
            default => (float) $wallet->total_credits,
        };
    }

    private function addAmountToLockedWallet(Wallet $wallet, string $unit, string $bucket, float $amount): void
    {
        if ($unit === Wallet::UNIT_EMAIL) {
            $wallet->email_credits = (int) $wallet->email_credits + (int) round($amount);
        } elseif ($unit === Wallet::UNIT_SMS) {
            $wallet->sms_credits = (int) $wallet->sms_credits + (int) round($amount);
        } else {
            $column = $bucket . '_credits';
            $wallet->{$column} = round((float) $wallet->{$column} + $amount, 2);
            $wallet->total_credits = $wallet->recalculateTotalCredits();
        }

        $wallet->last_transaction_at = now();
        $wallet->save();
    }

    private function subtractBucketFromLockedWallet(Wallet $wallet, string $unit, string $bucket, float $amount): void
    {
        if ($unit === Wallet::UNIT_EMAIL) {
            $wallet->email_credits = max(0, (int) $wallet->email_credits - (int) round($amount));
        } elseif ($unit === Wallet::UNIT_SMS) {
            $wallet->sms_credits = max(0, (int) $wallet->sms_credits - (int) round($amount));
        } else {
            $column = $bucket . '_credits';
            $availInBucket = (float) $wallet->{$column};
            $fromBucket = min($availInBucket, $amount);
            $wallet->{$column} = round($availInBucket - $fromBucket, 2);

            $leftover = round($amount - $fromBucket, 2);
            if ($leftover > 0) {
                foreach (['subscription', 'allocated', 'promotional', 'reward', 'purchased'] as $fallbackBucket) {
                    if ($leftover <= 0) {
                        break;
                    }
                    $col = $fallbackBucket . '_credits';
                    $avail = (float) $wallet->{$col};
                    $take = min($avail, $leftover);
                    $wallet->{$col} = round($avail - $take, 2);
                    $leftover = round($leftover - $take, 2);
                }
            }

            $wallet->total_credits = $wallet->recalculateTotalCredits();
        }

        $wallet->last_transaction_at = now();
        $wallet->save();
    }

    /**
     * @return array<string, float>
     */
    private function consumeLotsAndDeduct(Wallet $lockedWallet, string $unit, float $amount, array $order): array
    {
        $remainingNeed = $amount;
        $consumedByBucket = [];

        foreach ($order as $bucket) {
            if ($remainingNeed <= 0) {
                break;
            }

            $lots = CreditAllocation::query()
                ->where('to_wallet_id', $lockedWallet->id)
                ->where('credit_unit', $unit)
                ->where('source_bucket', $bucket)
                ->where('status', CreditAllocation::STATUS_ACTIVE)
                ->where('remaining_amount', '>', 0)
                ->orderByRaw('CASE WHEN expires_at IS NULL THEN 1 ELSE 0 END ASC, expires_at ASC')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($lots as $lot) {
                if ($remainingNeed <= 0) {
                    break;
                }

                $lotRem = (float) $lot->remaining_amount;
                $take = round(min($lotRem, $remainingNeed), 2);
                $newRem = round($lotRem - $take, 2);

                $lot->update([
                    'remaining_amount' => $newRem,
                    'status' => $newRem <= 0 ? CreditAllocation::STATUS_EXHAUSTED : CreditAllocation::STATUS_ACTIVE,
                ]);

                $this->subtractBucketFromLockedWallet($lockedWallet, $unit, $bucket, $take);
                $consumedByBucket[$bucket] = round(($consumedByBucket[$bucket] ?? 0.0) + $take, 2);
                $remainingNeed = round($remainingNeed - $take, 2);
            }
        }

        if ($remainingNeed > 0) {
            $primaryBucket = $order[0] ?? Wallet::BUCKET_PURCHASED;
            $this->subtractBucketFromLockedWallet($lockedWallet, $unit, $primaryBucket, $remainingNeed);
            $consumedByBucket[$primaryBucket] = round(($consumedByBucket[$primaryBucket] ?? 0.0) + $remainingNeed, 2);
        }

        return $consumedByBucket;
    }
}
