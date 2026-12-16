<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Feature extends Model
{
    public const SCOPE_PLATFORM = 'platform';

    public const SCOPE_COMPANY = 'company';

    public const SCOPE_BOTH = 'both';

    protected $fillable = [
        'key',
        'name',
        'module_group',
        'scope',
        'description',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(Permission::class);
    }

    public function companyOverrides(): HasMany
    {
        return $this->hasMany(CompanyFeatureOverride::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForPlatform($query)
    {
        return $query->whereIn('scope', [self::SCOPE_PLATFORM, self::SCOPE_BOTH]);
    }

    public function scopeForCompany($query)
    {
        return $query->whereIn('scope', [self::SCOPE_COMPANY, self::SCOPE_BOTH]);
    }
}
