<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeProject extends Model
{
    protected $fillable = [
        'employee_id',
        'employee_profile_id',
        'employment_id',
        'project_title',
        'client_name',
        'role',
        'start_date',
        'end_date',
        'team_size',
        'project_details',
        'technologies_used',
        'project_url',
        'is_onsite',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'team_size' => 'integer',
            'is_onsite' => 'boolean',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
