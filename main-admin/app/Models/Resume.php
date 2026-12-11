<?php

namespace App\Models;

use App\Support\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Resume extends Model
{
    use BelongsToCompany;
    use SoftDeletes;

    protected $fillable = [
        'company_id',
        'employee_id',
        'employee_profile_id',
        'title',
        'template_slug',
        'layout_config',
        'sections_data',
        'cover_letter_text',
        'ats_score',
        'completeness_score',
        'ai_suggestions',
        'pdf_path',
        'docx_path',
        'views_count',
        'downloads_count',
        'is_default',
        'version_number',
    ];

    protected function casts(): array
    {
        return [
            'layout_config' => 'array',
            'sections_data' => 'array',
            'ai_suggestions' => 'array',
            'ats_score' => 'integer',
            'completeness_score' => 'integer',
            'views_count' => 'integer',
            'downloads_count' => 'integer',
            'is_default' => 'boolean',
            'version_number' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function employeeProfile(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ResumeVersion::class)->orderByDesc('version_number');
    }
}
