<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Subscription extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_TRIAL = 'trial';

    public const STATUS_PAST_DUE = 'past_due';

    public const STATUS_GRACE = 'grace_period';

    public const STATUS_PENDING_PAYMENT = 'pending_payment';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'company_id',
        'subscriber_type',
        'subscriber_id',
        'plan_id',
        'billing_cycle',
        'gateway',
        'stripe_subscription_id',
        'stripe_checkout_session_id',
        'razorpay_order_id',
        'razorpay_payment_id',
        'razorpay_subscription_id',
        'status',
        'starts_at',
        'ends_at',
        'grace_period_ends_at',
        'cancelled_at',
        'last_payment_failed_at',
        'failure_count',
        'auto_renew',
        'usage_counters',
        'metadata',
        'entitlement_snapshot',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'grace_period_ends_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'last_payment_failed_at' => 'datetime',
        'failure_count' => 'integer',
        'auto_renew' => 'boolean',
        'usage_counters' => 'array',
        'metadata' => 'array',
        'entitlement_snapshot' => 'array',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function subscriber(): MorphTo
    {
        return $this->morphTo();
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
