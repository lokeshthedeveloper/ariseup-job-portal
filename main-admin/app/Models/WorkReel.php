<?php

namespace App\Models;

use App\Support\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class WorkReel extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'author_type',
        'author_id',
        'service_category_id',
        'video_path',
        'video_url',
        'thumbnail_path',
        'caption_en',
        'caption_hi',
        'likes_count',
        'views_count',
        'status',
    ];

    protected $casts = [
        'likes_count' => 'integer',
        'views_count' => 'integer',
    ];

    public function author(): MorphTo
    {
        return $this->morphTo();
    }

    public function serviceCategory(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }
}
