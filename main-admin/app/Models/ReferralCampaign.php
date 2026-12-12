<?php

namespace App\Models;

use App\Support\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReferralCampaign extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'job_posting_id',
        'campaign_budget_id',
        'title',
        'reward_amount',
        'currency',
        'attribution_window_days',
        'early_exit_clawback_days',
        'require_kyc',
        'status',
        'starts_at',
        'ends_at',
    ];

    protected $casts = [
        'reward_amount' => 'decimal:2',
        'attribution_window_days' => 'integer',
        'early_exit_clawback_days' => 'integer',
        'require_kyc' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function jobPosting(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class);
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(CampaignBudget::class, 'campaign_budget_id');
    }

    public function acceptances(): HasMany
    {
        return $this->hasMany(ReferralCampaignAcceptance::class);
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class, 'referral_campaign_id');
    }
}
