<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

class GmailConnection extends Model
{
    protected $fillable = [
        'company_id',
        'connected_by_type',
        'connected_by_id',
        'google_email',
        'access_token_encrypted',
        'refresh_token_encrypted',
        'token_expires_at',
        'scopes',
        'is_active',
        'revoked_at',
        'last_synced_at',
    ];

    protected $hidden = [
        'access_token_encrypted',
        'refresh_token_encrypted',
    ];

    protected $casts = [
        'scopes' => 'array',
        'is_active' => 'boolean',
        'token_expires_at' => 'datetime',
        'revoked_at' => 'datetime',
        'last_synced_at' => 'datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function decryptAccessToken(): ?string
    {
        if (! $this->access_token_encrypted) {
            return null;
        }

        return Crypt::decryptString($this->access_token_encrypted);
    }

    public function decryptRefreshToken(): ?string
    {
        if (! $this->refresh_token_encrypted) {
            return null;
        }

        return Crypt::decryptString($this->refresh_token_encrypted);
    }
}
