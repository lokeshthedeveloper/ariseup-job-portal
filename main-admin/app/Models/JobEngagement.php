<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class JobEngagement extends Model
{
    public const MODELS = [
        'self_managed',
        'company_assisted',
        'fixed_interview_package',
        'fixed_hiring_package',
        'success_fee',
        'referral_campaign',
    ];

    protected $fillable = [
        'company_id',
        'job_posting_id',
        'employer_id',
        'engagement_model',
        'ownership_mode',
        'status',
        'payment_status',
        'hiring_status',
        'annual_ctc_basis',
        'success_fee_fixed',
        'success_fee_percentage',
        'replacement_guarantee_days',
        'dispute_status',
        'dispute_notes',
        'disputed_at',
        'cancelled_at',
        'cancellation_reason',
        'metadata',
    ];

    protected $casts = [
        'annual_ctc_basis' => 'decimal:2',
        'success_fee_fixed' => 'decimal:2',
        'success_fee_percentage' => 'decimal:2',
        'replacement_guarantee_days' => 'integer',
        'disputed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function jobPosting(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class);
    }

    public function employer(): BelongsTo
    {
        return $this->belongsTo(Employer::class);
    }

    public function interviewLimit(): HasOne
    {
        return $this->hasOne(InterviewLimit::class);
    }

    public function campaignBudget(): HasOne
    {
        return $this->hasOne(CampaignBudget::class);
    }

    public function serviceOrders(): HasMany
    {
        return $this->hasMany(RecruitmentServiceOrder::class);
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(ServiceMilestone::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(RecruitmentPayment::class);
    }
}
