<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeProfile extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'employee_id',
        'account_employee_id',
        'company_id',
        'headline',
        'summary',
        'gender',
        'date_of_birth',
        'marital_status',
        'category_id',
        'contact_address',
        'address_line',
        'pincode',
        'city_id',
        'mail_city',
        'state_id',
        'district_id',
        'country_id',
        'total_experience_years',
        'total_experience_months',
        'current_ctc',
        'expected_ctc',
        'currency',
        'notice_period_id',
        'industry_id',
        'department_id',
        'department_role_id',
        'job_role_id',
        'work_status',
        'availability_status',
        'is_mobile_verified',
        'is_email_verified',
        'is_premium',
        'is_active',
        'profile_completion_score',
        'resume_strength_score',
        'public_slug',
        'is_public_profile',
        'profile_visibility',
        'sharing_consent',
        'privacy_mode',
        'selected_discovery_company_ids',
        'allow_email_reveal',
        'allow_mobile_reveal',
        'allow_resume_download',
        'allow_source_company_visibility',
        'notify_on_resume_access',
        'notify_on_access_requests',
        'public_layout',
        'public_privacy_settings',
        'qr_code_token',
        'resume_file_name',
        'resume_file_format',
        'resume_file_path',
        'resume_uploaded_at',
        'parsed_resume_data',
        'photo_url',
        'search_skills',
        'last_active_at',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'total_experience_years' => 'integer',
        'total_experience_months' => 'integer',
        'current_ctc' => 'decimal:2',
        'expected_ctc' => 'decimal:2',
        'is_mobile_verified' => 'boolean',
        'is_email_verified' => 'boolean',
        'is_premium' => 'boolean',
        'is_active' => 'boolean',
        'is_public_profile' => 'boolean',
        'sharing_consent' => 'boolean',
        'allow_email_reveal' => 'boolean',
        'allow_mobile_reveal' => 'boolean',
        'allow_resume_download' => 'boolean',
        'allow_source_company_visibility' => 'boolean',
        'notify_on_resume_access' => 'boolean',
        'notify_on_access_requests' => 'boolean',
        'selected_discovery_company_ids' => 'array',
        'resume_uploaded_at' => 'datetime',
        'profile_completion_score' => 'integer',
        'resume_strength_score' => 'integer',
        'public_privacy_settings' => 'array',
        'parsed_resume_data' => 'array',
        'last_active_at' => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function accountEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'account_employee_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(CompanyEmployee::class, 'employee_profile_id');
    }

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function jobRole(): BelongsTo
    {
        return $this->belongsTo(JobRole::class);
    }

    public function noticePeriod(): BelongsTo
    {
        return $this->belongsTo(NoticePeriod::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function resumes(): HasMany
    {
        return $this->hasMany(Resume::class, 'employee_profile_id');
    }

    public function skills(): HasMany
    {
        return $this->hasMany(EmployeeSkill::class, 'employee_profile_id');
    }

    /**
     * Compute profile completion percentage dynamically from populated fields.
     */
    public function calculateCompletionScore(): int
    {
        $fields = [
            ! empty($this->headline),
            ! empty($this->summary),
            ! empty($this->contact_address) || ! empty($this->address_line),
            ! empty($this->city_id),
            ! empty($this->industry_id),
            ! empty($this->job_role_id) || ! empty($this->department_id),
            ! empty($this->resume_file_path) || ! empty($this->resume_file_name),
            ! empty($this->search_skills),
            $this->is_email_verified,
            $this->is_mobile_verified,
        ];

        $filled = count(array_filter($fields));

        return (int) round(($filled / count($fields)) * 100);
    }
}
