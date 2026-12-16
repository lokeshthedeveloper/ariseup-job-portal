<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeEducation extends Model
{
    protected $table = 'employee_educations';

    protected $fillable = [
        'employee_id',
        'employee_profile_id',
        'education_id',
        'course_id',
        'course_name',
        'original_course_name',
        'normalization_status',
        'specialization_id',
        'specialization_name',
        'university_id',
        'institute_name',
        'course_type',
        'start_year',
        'completion_year',
        'marks_percentage',
        'grade',
        'is_primary',
    ];

    protected function casts(): array
    {
        return [
            'start_year' => 'integer',
            'completion_year' => 'integer',
            'marks_percentage' => 'decimal:2',
            'is_primary' => 'boolean',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function education(): BelongsTo
    {
        return $this->belongsTo(Education::class);
    }
}
