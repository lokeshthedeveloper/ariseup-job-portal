<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InterviewLimit extends Model
{
    protected $fillable = [
        'company_id',
        'job_engagement_id',
        'job_posting_id',
        'max_interviews',
        'interviews_used',
        'cancelled_count_rule',
        'rescheduled_count_rule',
        'is_active',
    ];

    protected $casts = [
        'max_interviews' => 'integer',
        'interviews_used' => 'integer',
        'is_active' => 'boolean',
    ];

    public function jobEngagement(): BelongsTo
    {
        return $this->belongsTo(JobEngagement::class);
    }

    public function jobPosting(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class);
    }

    public function remaining(): int
    {
        return max(0, (int) $this->max_interviews - (int) $this->interviews_used);
    }
}
