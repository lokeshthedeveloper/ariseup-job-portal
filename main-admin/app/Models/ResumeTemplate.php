<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResumeTemplate extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'category',
        'description',
        'default_layout_config',
        'preview_colors',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'default_layout_config' => 'array',
            'preview_colors' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }
}
