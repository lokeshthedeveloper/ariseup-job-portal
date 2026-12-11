<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignBudget extends Model
{
    protected $fillable = [
        'company_id',
        'job_engagement_id',
        'job_posting_id',
        'total_budget',
        'allocated_reward_amount',
        'spent_amount',
        'reserved_amount',
        'remaining_balance',
        'reward_per_hire',
        'currency',
        'status',
    ];

    protected $casts = [
        'total_budget' => 'decimal:2',
        'allocated_reward_amount' => 'decimal:2',
        'spent_amount' => 'decimal:2',
        'reserved_amount' => 'decimal:2',
        'remaining_balance' => 'decimal:2',
        'reward_per_hire' => 'decimal:2',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function jobEngagement(): BelongsTo
    {
        return $this->belongsTo(JobEngagement::class);
    }

    public function jobPosting(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class);
    }
}
