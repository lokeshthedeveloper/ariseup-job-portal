<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditPolicy extends Model
{
    protected $fillable = [
        'company_id',
        'policy_key',
        'deduction_order',
        'allow_rollover',
        'max_rollover_credits',
        'default_credit_expiry_days',
        'unlock_uniqueness_scope',
        'charge_subsequent_views',
        'allow_negative_balance',
    ];

    protected $casts = [
        'deduction_order' => 'array',
        'allow_rollover' => 'boolean',
        'max_rollover_credits' => 'integer',
        'default_credit_expiry_days' => 'integer',
        'charge_subsequent_views' => 'boolean',
        'allow_negative_balance' => 'boolean',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
