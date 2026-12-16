<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    public const SCOPE_ADMIN = 'admin';

    public const SCOPE_COMPANY_DEFAULT = 'company_default';

    public const SCOPE_COMPANY = 'company';

    public const SCOPE_EMPLOYER = 'employer';

    public const SCOPE_REFERRAL = 'referral';

    public const SCOPE_EMPLOYEE = 'employee';

    protected $fillable = [
        'company_id',
        'scope',
        'target_scope',
        'name',
        'slug',
        'description',
        'is_system',
        'is_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_has_permissions');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
