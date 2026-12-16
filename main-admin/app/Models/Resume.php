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

    public const STATUS_PENDING = 'PENDING';

    public const STATUS_PROCESSING = 'PROCESSING';

    public const STATUS_COMPLETED = 'COMPLETED';

    public const STATUS_FAILED = 'FAILED';

    public const STATUS_RETRYING = 'RETRYING';

    protected $fillable = [
        'company_id',
        'employee_id',
        'employee_profile_id',
        'title',
        'original_filename',
        'file_type',
        'file_size',
        'template_slug',
        'layout_config',
        'sections_data',
        'cover_letter_text',
        'ats_score',
        'completeness_score',
        'ai_suggestions',
        'pdf_path',
        'docx_path',
        'original_path',
        'optimized_path',
        'preview_pdf_path',
        'file_checksum',
        'raw_text',
        'parsed_name',
        'parsed_email',
        'parsed_phone',
        'parsed_skills',
        'parsed_experience',
        'parsed_education',
        'parsed_sections',
        'parser_metadata',
        'parsing_status',
        'parsing_attempts',
        'last_parsed_at',
        'parsing_error',
        'next_retry_at',
        'views_count',
        'downloads_count',
        'is_default',
        'is_uploaded_resume',
        'version_number',
    ];

    protected function casts(): array
    {
        return [
            'layout_config' => 'array',
            'sections_data' => 'array',
            'ai_suggestions' => 'array',
            'parsed_skills' => 'array',
            'parsed_experience' => 'array',
            'parsed_education' => 'array',
            'parsed_sections' => 'array',
            'parser_metadata' => 'array',
            'file_size' => 'integer',
            'ats_score' => 'integer',
            'completeness_score' => 'integer',
            'parsing_attempts' => 'integer',
            'last_parsed_at' => 'datetime',
            'next_retry_at' => 'datetime',
            'views_count' => 'integer',
            'downloads_count' => 'integer',
            'is_default' => 'boolean',
            'is_uploaded_resume' => 'boolean',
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
