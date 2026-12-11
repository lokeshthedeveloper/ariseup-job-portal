<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsageTransaction extends Model
{
    protected $fillable = [
        'company_id',
        'actor_type',
        'actor_id',
        'wallet_id',
        'credit_transaction_id',
        'action',
        'subject_type',
        'subject_id',
        'credits_used',
        'credit_unit',
        'was_free_repeat',
        'metadata',
    ];

    protected $casts = [
        'credits_used' => 'decimal:2',
        'was_free_repeat' => 'boolean',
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

    public function creditTransaction(): BelongsTo
    {
        return $this->belongsTo(CreditTransaction::class);
    }
}
