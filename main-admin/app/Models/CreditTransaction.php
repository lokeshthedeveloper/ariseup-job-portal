<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class CreditTransaction extends Model
{
    public const TYPE_SUBSCRIPTION_CREDIT = 'subscription_credit';

    public const TYPE_CREDIT_PURCHASE = 'credit_purchase';

    public const TYPE_EMPLOYEE_ALLOCATION = 'employee_allocation';

    public const TYPE_RESUME_UNLOCK = 'resume_unlock';

    public const TYPE_RESUME_DOWNLOAD = 'resume_download';

    public const TYPE_EMAIL_USAGE = 'email_usage';

    public const TYPE_SMS_USAGE = 'sms_usage';

    public const TYPE_REFERRAL_REWARD = 'referral_reward';

    public const TYPE_CROSS_COMPANY_REWARD = 'cross_company_reward';

    public const TYPE_REFUND = 'refund';

    public const TYPE_CREDIT_EXPIRY = 'credit_expiry';

    public const TYPE_PROMOTIONAL_CREDIT = 'promotional_credit';

    public const TYPE_ADMIN_ADJUSTMENT = 'admin_adjustment';

    protected $fillable = [
        'company_id',
        'user_type',
        'user_id',
        'wallet_id',
        'transaction_type',
        'credit_unit',
        'bucket',
        'credits_added',
        'credits_deducted',
        'previous_balance',
        'new_balance',
        'related_type',
        'related_id',
        'idempotency_key',
        'reference',
        'description',
        'expires_at',
        'metadata',
    ];

    protected $casts = [
        'credits_added' => 'decimal:2',
        'credits_deducted' => 'decimal:2',
        'previous_balance' => 'decimal:2',
        'new_balance' => 'decimal:2',
        'expires_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function related(): MorphTo
    {
        return $this->morphTo();
    }
}
