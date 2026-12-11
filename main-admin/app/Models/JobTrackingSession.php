<?php

namespace App\Models;

use App\Support\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobTrackingSession extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'hyperlocal_job_pick_id',
        'seeker_employee_id',
        'last_latitude',
        'last_longitude',
        'is_active',
        'started_at',
        'ended_at',
    ];

    protected $casts = [
        'last_latitude' => 'float',
        'last_longitude' => 'float',
        'is_active' => 'boolean',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    public function pick(): BelongsTo
    {
        return $this->belongsTo(HyperlocalJobPick::class, 'hyperlocal_job_pick_id');
    }

    public function pings(): HasMany
    {
        return $this->hasMany(LocationPing::class, 'job_tracking_session_id')->latest('recorded_at');
    }
}
