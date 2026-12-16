<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ResumeAccessRequest extends Model
{
    public const STATUS_PENDING = 'PENDING';

    public const STATUS_APPROVED = 'APPROVED';

    public const STATUS_REJECTED = 'REJECTED';

    public const STATUS_REVOKED = 'REVOKED';

    public const STATUS_EXPIRED = 'EXPIRED';

    protected $fillable = [
        'candidate_id',
        'resume_id',
        'employee_profile_id',
        'requesting_tenant_id',
        'source_tenant_id',
        'requested_by_user_id',
        'requested_by_type',
        'job_id',
        'request_reason',
        'recruiter_message',
        'requested_permissions',
        'status',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_permissions' => 'array',
            'responded_at' => 'datetime',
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

    public function requestingTenant(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'requesting_tenant_id');
    }

    public function sourceTenant(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'source_tenant_id');
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class, 'job_id');
    }

    public function permission(): HasOne
    {
        return $this->hasOne(ResumeAccessPermission::class, 'access_request_id');
    }
}
