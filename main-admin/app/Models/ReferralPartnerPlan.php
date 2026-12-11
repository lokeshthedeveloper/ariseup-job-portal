<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReferralPartnerPlan extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'price_monthly',
        'price_yearly',
        'currency',
        'duration_days',
        'max_active_referral_jobs',
        'max_referral_submissions',
        'bonus_commission_pct',
        'allow_payout_requests',
        'is_featured',
        'is_active',
    ];

    protected $casts = [
        'price_monthly' => 'decimal:2',
        'price_yearly' => 'decimal:2',
        'duration_days' => 'integer',
        'max_active_referral_jobs' => 'integer',
        'max_referral_submissions' => 'integer',
        'bonus_commission_pct' => 'decimal:2',
        'allow_payout_requests' => 'boolean',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function partners(): HasMany
    {
        return $this->hasMany(ReferralPartner::class);
    }
}
