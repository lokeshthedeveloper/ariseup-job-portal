<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationStageHistory extends Model
{
    protected $fillable = [
        'job_application_id',
        'from_stage_id',
        'to_stage_id',
        'from_status',
        'to_status',
        'changed_by_type',
        'changed_by_id',
        'remarks',
        'changed_at',
    ];

    protected function casts(): array
    {
        return [
            'changed_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(JobApplication::class, 'job_application_id');
    }

    public function fromStage(): BelongsTo
    {
        return $this->belongsTo(HiringPipelineStage::class, 'from_stage_id');
    }

    public function toStage(): BelongsTo
    {
        return $this->belongsTo(HiringPipelineStage::class, 'to_stage_id');
    }
}
