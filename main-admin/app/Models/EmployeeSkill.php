<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeSkill extends Model
{
    protected $fillable = [
        'employee_id',
        'employee_profile_id',
        'skill_id',
        'skill_name',
        'original_skill_name',
        'normalization_status',
        'version',
        'experience_years',
        'experience_months',
        'last_used_year',
    ];

    protected function casts(): array
    {
        return [
            'experience_years' => 'integer',
            'experience_months' => 'integer',
            'last_used_year' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }
}
