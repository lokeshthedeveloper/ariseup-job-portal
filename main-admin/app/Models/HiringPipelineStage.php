<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HiringPipelineStage extends Model
{
    protected $fillable = [
        'hiring_pipeline_id',
        'slug',
        'name',
        'color',
        'sort_order',
        'is_terminal',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_terminal' => 'boolean',
        ];
    }

    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(HiringPipeline::class, 'hiring_pipeline_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class, 'current_stage_id');
    }
}
