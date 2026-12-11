<?php

namespace App\Models;

use App\Support\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobAlert extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'employee_id',
        'employee_profile_id',
        'keywords',
        'location',
        'employment_type',
        'salary_min',
        'frequency',
        'is_active',
        'last_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'salary_min' => 'decimal:2',
            'is_active' => 'boolean',
            'last_sent_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
