<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DatabaseBackup extends Model
{
    protected $fillable = [
        'created_by_admin_id',
        'filename',
        'disk',
        'file_path',
        'size_bytes',
        'driver',
        'status',
        'notes',
    ];

    protected $casts = [
        'size_bytes' => 'integer',
    ];

    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }
}
