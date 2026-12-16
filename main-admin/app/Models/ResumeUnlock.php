<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ResumeUnlock extends Model
{
    public const PRIVACY_PRIVATE = 'private';

    public const PRIVACY_NETWORK_DISCOVERABLE = 'network_discoverable';

    public const PRIVACY_CONTACT_RESTRICTED = 'contact_restricted';

    public const PRIVACY_NETWORK_ALLOWED = 'network_allowed';

    public const PRIVACY_MODES = [
        self::PRIVACY_PRIVATE,
        self::PRIVACY_NETWORK_DISCOVERABLE,
        self::PRIVACY_CONTACT_RESTRICTED,
        self::PRIVACY_NETWORK_ALLOWED,
    ];

    protected $fillable = [
        'company_id',
        'unlocked_by_type',
        'unlocked_by_id',
        'source_company_id',
        'company_employee_id',
        'employee_id',
        'employee_profile_id',
        'job_posting_id',
        'unlock_scope',
        'scope_hash',
        'is_cross_company',
        'credits_charged',
        'wallet_id',
        'credit_transaction_id',
        'unlocked_at',
        'metadata',
    ];

    protected $casts = [
        'is_cross_company' => 'boolean',
        'credits_charged' => 'decimal:2',
        'unlocked_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function sourceCompany(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'source_company_id');
    }

    public function unlockedBy(): MorphTo
    {
        return $this->morphTo();
    }

    public function companyEmployee(): BelongsTo
    {
        return $this->belongsTo(CompanyEmployee::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function employeeProfile(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function creditTransaction(): BelongsTo
    {
        return $this->belongsTo(CreditTransaction::class);
    }
}
