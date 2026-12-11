<?php

namespace App\Models;

use App\Support\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobApplication extends Model
{
    use BelongsToCompany;
    use SoftDeletes;

    protected $fillable = [
        'company_id',
        'source_company_id',
        'job_posting_id',
        'employee_id',
        'employee_profile_id',
        'resume_id',
        'referral_id',
        'current_stage_id',
        'status',
        'screening_answers',
        'cover_note',
        'rating',
        'tags',
        'applied_at',
    ];

    protected function casts(): array
    {
        return [
            'screening_answers' => 'array',
            'tags' => 'array',
            'rating' => 'integer',
            'applied_at' => 'datetime',
        ];
    }

    public function jobPosting(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function employeeProfile(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class);
    }

    public function resume(): BelongsTo
    {
        return $this->belongsTo(Resume::class);
    }

    public function currentStage(): BelongsTo
    {
        return $this->belongsTo(HiringPipelineStage::class, 'current_stage_id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(ApplicationNote::class)->latest();
    }

    public function stageHistories(): HasMany
    {
        return $this->hasMany(ApplicationStageHistory::class)->orderByDesc('changed_at')->orderByDesc('id');
    }

    public function interviews(): HasMany
    {
        return $this->hasMany(Interview::class)->orderByDesc('scheduled_at');
    }

    public function offerLetters(): HasMany
    {
        return $this->hasMany(OfferLetter::class)->latest();
    }
}
