<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class PaymentGatewayConfig extends Model
{
    public const MODE_SANDBOX = 'sandbox';

    public const MODE_LIVE = 'live';

    protected $fillable = [
        'provider',
        'display_name',
        'mode',
        'is_enabled',
        'public_key',
        'secret_key_encrypted',
        'webhook_secret_encrypted',
        'currency',
        'tax_rate',
        'meta',
        'updated_by',
    ];

    protected $hidden = [
        'secret_key_encrypted',
        'webhook_secret_encrypted',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'tax_rate' => 'decimal:4',
        'meta' => 'array',
    ];

    public function decryptSecretKey(): ?string
    {
        if (! $this->secret_key_encrypted) {
            return null;
        }

        try {
            return Crypt::decryptString($this->secret_key_encrypted);
        } catch (\Throwable) {
            return null;
        }
    }

    public function decryptWebhookSecret(): ?string
    {
        if (! $this->webhook_secret_encrypted) {
            return null;
        }

        try {
            return Crypt::decryptString($this->webhook_secret_encrypted);
        } catch (\Throwable) {
            return null;
        }
    }
}
