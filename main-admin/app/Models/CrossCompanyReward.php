<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrossCompanyReward extends Model
{
    public const STATUS_CREDITED = 'credited';

    public const STATUS_CAPPED = 'capped';

    protected $fillable = [
        'company_id',
        'unlocking_company_id',
        'resume_unlock_id',
        'reward_rule_id',
        'employee_id',
        'credits_charged_consumer',
        'source_reward_credits',
        'platform_share_credits',
        'credit_transaction_id',
        'status',
        'expires_at',
        'credited_at',
    ];

    protected $casts = [
        'credits_charged_consumer' => 'decimal:2',
        'source_reward_credits' => 'decimal:2',
        'platform_share_credits' => 'decimal:2',
        'expires_at' => 'datetime',
        'credited_at' => 'datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function unlockingCompany(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'unlocking_company_id');
    }

    public function resumeUnlock(): BelongsTo
    {
        return $this->belongsTo(ResumeUnlock::class);
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(RewardRule::class, 'reward_rule_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function creditTransaction(): BelongsTo
    {
        return $this->belongsTo(CreditTransaction::class);
    }
}
