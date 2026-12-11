<?php

namespace App\Models;

use App\Support\Traits\HasFeatureRoles;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class ReferralPartner extends Authenticatable
{
    use HasApiTokens;
    use HasFeatureRoles;
    use SoftDeletes;

    protected $fillable = [
        'company_id',
        'parent_partner_id',
        'fullname',
        'company_name',
        'email',
        'mobile_number',
        'password',
        'referral_code',
        'industry_id',
        'country_id',
        'state_id',
        'city_id',
        'address',
        'kyc_status',
        'kyc_documents',
        'approval_status',
        'referral_partner_plan_id',
        'subscription_status',
        'subscription_ends_at',
        'is_active',
        'terms_accepted_at',
        'email_verified_at',
        'phone_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'kyc_documents' => 'array',
            'is_active' => 'boolean',
            'terms_accepted_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'subscription_ends_at' => 'datetime',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(ReferralPartnerPlan::class, 'referral_partner_plan_id');
    }

    public function hasExpiredSubscription(): bool
    {
        return $this->subscription_status === 'expired'
            || ($this->subscription_ends_at !== null && $this->subscription_ends_at->isPast());
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class);
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(ReferralCommission::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(ReferralPayout::class);
    }

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }
}
