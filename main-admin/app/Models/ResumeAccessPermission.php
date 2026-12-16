<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResumeAccessPermission extends Model
{
    public const STATUS_PENDING = 'PENDING';

    public const STATUS_APPROVED = 'APPROVED';

    public const STATUS_REJECTED = 'REJECTED';

    public const STATUS_REVOKED = 'REVOKED';

    public const STATUS_EXPIRED = 'EXPIRED';

    protected $fillable = [
        'access_request_id',
        'candidate_id',
        'resume_id',
        'employee_profile_id',
        'requesting_tenant_id',
        'requested_by_user_id',
        'requested_by_type',
        'status',
        'access_profile',
        'access_contact_details',
        'access_email',
        'access_mobile',
        'access_preview_permission',
        'access_download_permission',
        'requested_at',
        'approved_at',
        'expires_at',
        'revoked_at',
        'expiring_notified_at',
        'expired_notified_at',
    ];

    protected function casts(): array
    {
        return [
            'access_profile' => 'boolean',
            'access_contact_details' => 'boolean',
            'access_email' => 'boolean',
            'access_mobile' => 'boolean',
            'access_preview_permission' => 'boolean',
            'access_download_permission' => 'boolean',
            'requested_at' => 'datetime',
            'approved_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'expiring_notified_at' => 'datetime',
            'expired_notified_at' => 'datetime',
        ];
    }

    public function isCurrentlyActive(): bool
    {
        if ($this->status !== self::STATUS_APPROVED || $this->revoked_at !== null) {
            return false;
        }

        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }

        return true;
    }

    public function accessRequest(): BelongsTo
    {
        return $this->belongsTo(ResumeAccessRequest::class, 'access_request_id');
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
}
