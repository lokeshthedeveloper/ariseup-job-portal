<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralAttributionAudit extends Model
{
    protected $fillable = [
        'company_id',
        'referral_id',
        'previous_partner_id',
        'new_partner_id',
        'event_type',
        'reason',
        'changed_by_type',
        'changed_by_id',
    ];

    public function referral(): BelongsTo
    {
        return $this->belongsTo(Referral::class);
    }
}
