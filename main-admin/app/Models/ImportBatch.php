<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportBatch extends Model
{
    protected $fillable = [
        'company_id',
        'batch_uuid',
        'source',
        'initiator_type',
        'initiator_id',
        'gmail_connection_id',
        'file_path',
        'original_filename',
        'filters',
        'status',
        'total_checked',
        'eligible_count',
        'imported_count',
        'duplicate_count',
        'failed_count',
        'confirmed_at',
        'completed_at',
        'error_summary',
    ];

    protected $casts = [
        'filters' => 'array',
        'total_checked' => 'integer',
        'eligible_count' => 'integer',
        'imported_count' => 'integer',
        'duplicate_count' => 'integer',
        'failed_count' => 'integer',
        'confirmed_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function gmailConnection(): BelongsTo
    {
        return $this->belongsTo(GmailConnection::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ImportItem::class);
    }
}
