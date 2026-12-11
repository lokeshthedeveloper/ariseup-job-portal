<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditRule extends Model
{
    protected $fillable = [
        'company_id',
        'operation_key',
        'credit_unit',
        'credit_cost',
        'monetary_price',
        'unlock_scope',
        'is_active',
        'metadata',
    ];

    protected $casts = [
        'credit_cost' => 'decimal:2',
        'monetary_price' => 'decimal:2',
        'is_active' => 'boolean',
        'metadata' => 'array',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
