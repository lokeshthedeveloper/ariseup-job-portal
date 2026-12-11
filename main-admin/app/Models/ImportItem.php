<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportItem extends Model
{
    protected $fillable = [
        'import_batch_id',
        'company_id',
        'row_number',
        'external_ref',
        'candidate_name',
        'candidate_email',
        'candidate_phone',
        'experience_years',
        'skills_text',
        'location_text',
        'headline',
        'resume_filename',
        'resume_storage_path',
        'parsed_payload',
        'status',
        'is_duplicate',
        'error_message',
        'employee_id',
        'retry_count',
    ];

    protected $casts = [
        'parsed_payload' => 'array',
        'is_duplicate' => 'boolean',
        'row_number' => 'integer',
        'experience_years' => 'integer',
        'retry_count' => 'integer',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class, 'import_batch_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
