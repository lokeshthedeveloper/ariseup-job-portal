<?php

namespace App\Models;

use App\Support\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Interview extends Model
{
    use BelongsToCompany;

    public const TYPES = ['in_person', 'phone', 'video', 'e_hire_test'];

    public const STATUSES = ['scheduled', 'rescheduled', 'accepted', 'declined', 'completed', 'cancelled'];

    protected $fillable = [
        'company_id',
        'job_application_id',
        'employer_id',
        'employee_id',
        'interview_type',
        'scheduled_at',
        'duration_minutes',
        'meeting_url',
        'location_address',
        'status',
        'calendar_ics_uid',
        'feedback_notes',
        'feedback_rating',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'duration_minutes' => 'integer',
            'feedback_rating' => 'integer',
        ];
    }

    public function jobApplication(): BelongsTo
    {
        return $this->belongsTo(JobApplication::class);
    }

    public function employer(): BelongsTo
    {
        return $this->belongsTo(Employer::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
