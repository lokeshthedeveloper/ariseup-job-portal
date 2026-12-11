<?php

namespace App\Models;

use App\Support\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class HyperlocalJobPick extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'job_posting_id',
        'seeker_employee_id',
        'status',
        'picked_at',
        'completed_at',
    ];

    protected $casts = [
        'picked_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function jobPosting(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class);
    }

    public function seeker(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'seeker_employee_id');
    }

    public function trackingSession(): HasOne
    {
        return $this->hasOne(JobTrackingSession::class, 'hyperlocal_job_pick_id');
    }
}
