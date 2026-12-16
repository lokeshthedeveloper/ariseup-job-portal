<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MergeEducation extends Model
{
    protected $table = 'merge_education';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_UNDONE = 'undone';

    protected $fillable = [
        'source_value',
        'normalized_source_value',
        'canonical_value',
        'canonical_education_id',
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

    public function canonicalEducation(): BelongsTo
    {
        return $this->belongsTo(Education::class, 'canonical_education_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(MergeEducationHistory::class, 'merge_education_id')->orderByDesc('id');
    }
}
