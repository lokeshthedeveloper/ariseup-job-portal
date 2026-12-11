<?php

namespace App\Models;

use App\Support\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralCommission extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'referral_id',
        'referral_partner_id',
        'referral_payout_id',
        'campaign_budget_id',
        'gross_amount',
        'platform_fee',
        'net_amount',
        'currency',
        'status',
        'dispute_status',
        'dispute_reason',
        'earned_at',
        'approved_at',
        'clawback_at',
    ];

    protected function casts(): array
    {
        return [
            'gross_amount' => 'decimal:2',
            'platform_fee' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'earned_at' => 'datetime',
            'approved_at' => 'datetime',
            'clawback_at' => 'datetime',
        ];
    }

    public function campaignBudget(): BelongsTo
    {
        return $this->belongsTo(CampaignBudget::class);
    }

    public function referral(): BelongsTo
    {
        return $this->belongsTo(Referral::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(ReferralPartner::class, 'referral_partner_id');
    }

    public function payout(): BelongsTo
    {
        return $this->belongsTo(ReferralPayout::class, 'referral_payout_id');
    }
}
