<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyEmployee extends Model
{
    protected $table = 'company_employee';

    public const STATUS_ACTIVE = 1;

    public const STATUS_REVOKED = 0;

    public const APPROVAL_PENDING = 'pending';

    public const APPROVAL_APPROVED = 'approved';

    public const APPROVAL_REJECTED = 'rejected';

    public const APPROVAL_SUSPENDED = 'suspended';

    protected $fillable = [
        'company_id',
        'employee_id',
        'employer_id',
        'employee_profile_id',
        'membership_role',
        'employee_code',
        'public_slug',
        'profile_visibility',
        'status',
        'approval_status',
        'approved_by',
        'approved_by_type',
        'approved_at',
        'rejected_at',
        'rejection_reason',
        'suspended_at',
        'terms_accepted_at',
        'share_profile_consent',
        'joined_at',
    ];

    protected $casts = [
        'status' => 'integer',
        'share_profile_consent' => 'boolean',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'suspended_at' => 'datetime',
        'terms_accepted_at' => 'datetime',
        'joined_at' => 'datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function employer(): BelongsTo
    {
        return $this->belongsTo(Employer::class);
    }

    public function employeeProfile(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class);
    }

    public function isActive(): bool
    {
        return (int) $this->status === self::STATUS_ACTIVE
            && ($this->approval_status ?? self::APPROVAL_APPROVED) === self::APPROVAL_APPROVED;
    }

    public function isPending(): bool
    {
        return $this->approval_status === self::APPROVAL_PENDING;
    }

    public function isRejected(): bool
    {
        return $this->approval_status === self::APPROVAL_REJECTED;
    }

    public function isSuspended(): bool
    {
        return $this->approval_status === self::APPROVAL_SUSPENDED
            || ((int) $this->status === self::STATUS_REVOKED && ! in_array($this->approval_status, [self::APPROVAL_PENDING, self::APPROVAL_REJECTED], true));
    }

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_ACTIVE)
            ->where('approval_status', self::APPROVAL_APPROVED);
    }
}
