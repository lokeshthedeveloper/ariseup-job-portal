<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MergeSkill extends Model
{
    protected $table = 'merge_skills';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_UNDONE = 'undone';

    protected $fillable = [
        'source_value',
        'normalized_source_value',
        'canonical_value',
        'canonical_skill_id',
        'merged_by',
        'merge_reason',
        'status',
        'candidate_count',
        'suggested_canonical_value',
        'suggested_similarity',
        'is_auto_apply',
    ];

    protected function casts(): array
    {
        return [
            'candidate_count' => 'integer',
            'suggested_similarity' => 'decimal:2',
            'is_auto_apply' => 'boolean',
        ];
    }

    public function canonicalSkill(): BelongsTo
    {
        return $this->belongsTo(Skill::class, 'canonical_skill_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(MergeSkillHistory::class, 'merge_skill_id')->orderByDesc('id');
    }
}
