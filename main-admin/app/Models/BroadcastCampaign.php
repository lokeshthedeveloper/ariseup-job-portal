<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BroadcastCampaign extends Model
{
    protected $fillable = [
        'company_id',
        'created_by_type',
        'created_by_id',
        'title',
        'subject',
        'message',
        'target_audience',
        'channels',
        'scheduled_at',
        'sent_at',
        'sent_count',
        'status',
    ];

    protected $casts = [
        'channels' => 'array',
        'scheduled_at' => 'datetime',
        'sent_at' => 'datetime',
        'sent_count' => 'integer',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
