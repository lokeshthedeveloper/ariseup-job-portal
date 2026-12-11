<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecruitmentPayment extends Model
{
    protected $fillable = [
        'company_id',
        'job_engagement_id',
        'recruitment_service_order_id',
        'service_milestone_id',
        'payment_reference',
        'payment_type',
        'amount',
        'currency',
        'gateway',
        'gateway_txn_id',
        'status',
        'paid_at',
        'metadata',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function engagement(): BelongsTo
    {
        return $this->belongsTo(JobEngagement::class, 'job_engagement_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(RecruitmentServiceOrder::class, 'recruitment_service_order_id');
    }
}
