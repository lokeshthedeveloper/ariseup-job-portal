<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeEmployment extends Model
{
    protected $fillable = [
        'employee_id',
        'employee_profile_id',
        'organization_name',
        'organization_id',
        'designation_id',
        'designation_name',
        'employment_type',
        'start_date',
        'end_date',
        'experience_years',
        'experience_months',
        'job_description',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'experience_years' => 'integer',
            'experience_months' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
