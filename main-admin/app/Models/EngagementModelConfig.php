<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EngagementModelConfig extends Model
{
    protected $fillable = [
        'company_id',
        'model_key',
        'display_name',
        'default_max_interviews',
        'cancelled_count_rule',
        'rescheduled_count_rule',
        'default_fixed_fee',
        'default_success_fee_pct',
        'replacement_guarantee_days',
        'is_active',
    ];

    protected $casts = [
        'default_max_interviews' => 'integer',
        'default_fixed_fee' => 'decimal:2',
        'default_success_fee_pct' => 'decimal:2',
        'replacement_guarantee_days' => 'integer',
        'is_active' => 'boolean',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
