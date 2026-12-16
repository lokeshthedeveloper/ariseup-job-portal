<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Crypt;

class SocialAccount extends Model
{
    protected $fillable = [
        'company_id',
        'user_id',
        'authenticatable_type',
        'authenticatable_id',
        'provider',
        'provider_id',
        'provider_email',
        'provider_token',
        'provider_refresh_token',
    ];

    protected $hidden = [
        'provider_token',
        'provider_refresh_token',
    ];

    public function setProviderTokenAttribute(?string $value): void
    {
        $this->attributes['provider_token'] = $value !== null && $value !== ''
            ? Crypt::encryptString($value)
            : null;
    }

    public function getProviderTokenAttribute(?string $value): ?string
    {
        return $this->safeDecrypt($value);
    }

    public function setProviderRefreshTokenAttribute(?string $value): void
    {
        $this->attributes['provider_refresh_token'] = $value !== null && $value !== ''
            ? Crypt::encryptString($value)
            : null;
    }

    public function getProviderRefreshTokenAttribute(?string $value): ?string
    {
        return $this->safeDecrypt($value);
    }

    private function safeDecrypt(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        try {
            return Crypt::decryptString($value);
        } catch (\Throwable) {
            return $value;
        }
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function authenticatable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
