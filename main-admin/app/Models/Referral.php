<?php

namespace App\Models;

use App\Support\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Referral extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'referral_partner_id',
        'job_posting_id',
        'referral_campaign_id',
        'employee_id',
        'job_application_id',
        'candidate_name',
        'candidate_email',
        'candidate_phone',
        'referral_link_token',
        'qr_code_path',
        'notes',
        'journey_stage',
        'attribution_expires_at',
        'withdrawn_at',
        'withdrawal_reason',
        'duplicate_check_hash',
    ];

    protected $casts = [
        'attribution_expires_at' => 'datetime',
        'withdrawn_at' => 'datetime',
    ];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(ReferralCampaign::class, 'referral_campaign_id');
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(ReferralPartner::class, 'referral_partner_id');
    }

    public function jobPosting(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function jobApplication(): BelongsTo
    {
        return $this->belongsTo(JobApplication::class);
    }

    public function commission(): HasOne
    {
        return $this->hasOne(ReferralCommission::class);
    }
}
