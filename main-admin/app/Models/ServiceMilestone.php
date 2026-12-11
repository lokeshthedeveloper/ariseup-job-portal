<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceMilestone extends Model
{
    protected $fillable = [
        'company_id',
        'job_engagement_id',
        'recruitment_service_order_id',
        'milestone_key',
        'title',
        'status',
        'actor_type',
        'actor_id',
        'due_amount',
        'achieved_at',
        'notes',
        'metadata',
    ];

    protected $casts = [
        'due_amount' => 'decimal:2',
        'achieved_at' => 'datetime',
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
