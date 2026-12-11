<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RewardRule extends Model
{
    protected $fillable = [
        'action_key',
        'company_id',
        'employee_id',
        'charge_credits',
        'source_reward_credits',
        'platform_share_credits',
        'monthly_reward_cap',
        'reward_expiry_days',
        'is_active',
        'metadata',
    ];

    protected $casts = [
        'charge_credits' => 'decimal:2',
        'source_reward_credits' => 'decimal:2',
        'platform_share_credits' => 'decimal:2',
        'monthly_reward_cap' => 'decimal:2',
        'reward_expiry_days' => 'integer',
        'is_active' => 'boolean',
        'metadata' => 'array',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
