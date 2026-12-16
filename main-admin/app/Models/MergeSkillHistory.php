<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MergeSkillHistory extends Model
{
    protected $table = 'merge_skills_histories';

    protected $fillable = [
        'merge_skill_id',
        'original_value',
        'canonical_value',
        'previous_canonical_value',
        'previous_status',
        'admin_id',
        'reason',
        'affected_records_count',
        'affected_snapshots',
        'is_undone',
        'undone_at',
        'undone_by',
    ];

    protected function casts(): array
    {
        return [
            'affected_records_count' => 'integer',
            'affected_snapshots' => 'array',
            'is_undone' => 'boolean',
            'undone_at' => 'datetime',
        ];
    }

    public function mergeSkill(): BelongsTo
    {
        return $this->belongsTo(MergeSkill::class, 'merge_skill_id');
    }
}
