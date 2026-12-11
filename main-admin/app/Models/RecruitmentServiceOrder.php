<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecruitmentServiceOrder extends Model
{
    protected $fillable = [
        'company_id',
        'job_engagement_id',
        'job_posting_id',
        'employer_id',
        'order_reference',
        'engagement_model',
        'package_name',
        'agreed_fixed_amount',
        'success_fee_percentage',
        'currency',
        'payment_status',
        'order_status',
        'advance_paid_at',
        'metadata',
    ];

    protected $casts = [
        'agreed_fixed_amount' => 'decimal:2',
        'success_fee_percentage' => 'decimal:2',
        'advance_paid_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function engagement(): BelongsTo
    {
        return $this->belongsTo(JobEngagement::class, 'job_engagement_id');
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
