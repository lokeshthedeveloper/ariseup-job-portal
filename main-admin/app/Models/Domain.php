<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Domain extends Model
{
    use HasFactory;

    public const TYPE_SUBDOMAIN = 'subdomain';

    public const TYPE_CUSTOM = 'custom_domain';

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    protected $fillable = [
        'company_id',
        'domain',
        'type',
        'is_primary',
        'dns_record_type',
        'dns_target',
        'verification_token',
        'dns_txt_record',
        'is_verified',
        'verified_at',
        'ssl_status',
        'status',
        'last_checked_at',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'is_verified' => 'boolean',
        'verified_at' => 'datetime',
        'last_checked_at' => 'datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeVerified($query)
    {
        return $query->where('is_verified', true);
    }

    public static function normalizeHost(?string $host): ?string
    {
        if (! $host) {
            return null;
        }

        $trimmed = strtolower(rtrim(trim($host), '/'));
        $parsed = parse_url($trimmed, PHP_URL_HOST) ?: $trimmed;
        $withoutPort = explode(':', $parsed)[0];

        return $withoutPort !== '' ? $withoutPort : null;
    }

    public static function isReservedSubdomainLabel(string $label): bool
    {
        return in_array(strtolower(trim($label)), [
            'www', 'admin', 'api', 'mail', 'smtp', 'imap', 'app', 'portal',
            'cdn', 'assets', 'static', 'billing', 'support', 'help', 'docs',
        ], true);
    }

    public static function isValidSubdomainLabel(string $label): bool
    {
        $clean = strtolower(trim($label));
        if ($clean === '' || strlen($clean) < 2 || strlen($clean) > 63 || self::isReservedSubdomainLabel($clean)) {
            return false;
        }

        return (bool) preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $clean);
    }
}
