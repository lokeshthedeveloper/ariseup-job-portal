<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResumeAccessLog extends Model
{
    protected $fillable = [
        'candidate_id',
        'resume_id',
        'tenant_id',
        'user_id',
        'actor_type',
        'permission_id',
        'action',
        'accessed_at',
        'ip_address',
        'user_agent',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'accessed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'candidate_id');
    }

    public function resume(): BelongsTo
    {
        return $this->belongsTo(Resume::class, 'resume_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'tenant_id');
    }

    public function permission(): BelongsTo
    {
        return $this->belongsTo(ResumeAccessPermission::class, 'permission_id');
    }
}
