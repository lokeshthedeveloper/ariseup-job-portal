<?php

namespace App\Models;

use App\Support\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HiringPipeline extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'employer_id',
        'name',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    public function stages(): HasMany
    {
        return $this->hasMany(HiringPipelineStage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function employer(): BelongsTo
    {
        return $this->belongsTo(Employer::class);
    }
}
