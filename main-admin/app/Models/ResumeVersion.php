<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResumeVersion extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'resume_id',
        'version_number',
        'title',
        'template_slug',
        'layout_config',
        'sections_data',
        'ats_score',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'layout_config' => 'array',
            'sections_data' => 'array',
            'ats_score' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function resume(): BelongsTo
    {
        return $this->belongsTo(Resume::class);
    }
}
