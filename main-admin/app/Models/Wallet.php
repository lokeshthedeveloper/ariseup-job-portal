<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Wallet extends Model
{
    public const BUCKET_SUBSCRIPTION = 'subscription';

    public const BUCKET_PURCHASED = 'purchased';

    public const BUCKET_REWARD = 'reward';

    public const BUCKET_PROMOTIONAL = 'promotional';

    public const BUCKET_ALLOCATED = 'allocated';

    public const UNIT_RESUME = 'resume';

    public const UNIT_EMAIL = 'email';

    public const UNIT_SMS = 'sms';

    protected $fillable = [
        'company_id',
        'owner_type',
        'owner_id',
        'currency',
        'subscription_credits',
        'purchased_credits',
        'reward_credits',
        'promotional_credits',
        'allocated_credits',
        'total_credits',
        'email_credits',
        'sms_credits',
        'is_active',
        'last_transaction_at',
    ];

    protected $casts = [
        'subscription_credits' => 'decimal:2',
        'purchased_credits' => 'decimal:2',
        'reward_credits' => 'decimal:2',
        'promotional_credits' => 'decimal:2',
        'allocated_credits' => 'decimal:2',
        'total_credits' => 'decimal:2',
        'email_credits' => 'integer',
        'sms_credits' => 'integer',
        'is_active' => 'boolean',
        'last_transaction_at' => 'datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(CreditTransaction::class);
    }

    public function allocationsReceived(): HasMany
    {
        return $this->hasMany(CreditAllocation::class, 'to_wallet_id');
    }

    public function recalculateTotalCredits(): float
    {
        return round(
            (float) $this->subscription_credits
            + (float) $this->purchased_credits
            + (float) $this->reward_credits
            + (float) $this->promotional_credits
            + (float) $this->allocated_credits,
            2
        );
    }
}
