<?php

namespace App\Models;

use App\Support\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobPosting extends Model
{
    use BelongsToCompany;
    use HasFactory;
    use SoftDeletes;

    public const POSTING_TIERS = ['free', 'paid', 'advance', 'e_hire', 'urgent'];

    public const EMPLOYMENT_TYPES = ['full_time', 'part_time', 'internship', 'walk_in', 'freelancer', 'remote'];

    public const WORK_MODES = ['office', 'hybrid', 'remote'];

    public const SALARY_TYPES = ['annual', 'monthly', 'daily', 'hourly'];

    public const STATUSES = ['draft', 'active', 'inactive', 'closed', 'expired'];

    public const VISIBILITIES = ['tenant_only', 'shared_network'];

    public const STANDARD_BENEFITS = [
        'office_cab' => 'Office Cab / Transport',
        'food_allowance' => 'Food / Meal Allowance',
        'health_insurance' => 'Health Insurance',
        'annual_bonus' => 'Annual Performance Bonus',
        'provident_fund' => 'Provident Fund (PF)',
    ];

    protected $fillable = [
        'company_id',
        'employer_id',
        'created_by_type',
        'created_by_id',
        'display_company_name',
        'title',
        'title_hi',
        'slug',
        'job_title_id',
        'posting_tier',
        'employment_type',
        'work_mode',
        'visibility',
        'engagement_model',
        'is_featured',
        'is_urgent',
        'boost_until',
        'country_id',
        'state_id',
        'district_id',
        'city_id',
        'location_text',
        'latitude',
        'longitude',
        'exp_min_years',
        'exp_max_years',
        'salary_type',
        'salary_min',
        'salary_max',
        'currency',
        'hide_salary',
        'benefits',
        'qualification_id',
        'course_id',
        'specialization_id',
        'gender_preference',
        'job_role_id',
        'department_id',
        'department_role_id',
        'industry_id',
        'service_category_id',
        'description',
        'description_hi',
        'responsibilities',
        'eligibility',
        'tags',
        'vacancies',
        'allow_direct_call',
        'recruiter_name',
        'recruiter_phone',
        'call_timing',
        'status',
        'published_at',
        'expires_at',
        'views_count',
        'applications_count',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'is_urgent' => 'boolean',
            'boost_until' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'exp_min_years' => 'integer',
            'exp_max_years' => 'integer',
            'salary_min' => 'decimal:2',
            'salary_max' => 'decimal:2',
            'hide_salary' => 'boolean',
            'benefits' => 'array',
            'tags' => 'array',
            'vacancies' => 'integer',
            'allow_direct_call' => 'boolean',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'views_count' => 'integer',
            'applications_count' => 'integer',
        ];
    }

    public static function standardScreeningTemplates(): array
    {
        return [
            [
                'question_key' => 'current_salary',
                'question_text' => 'What is your current salary?',
                'answer_type' => 'number',
                'options' => null,
                'is_required' => false,
                'is_enabled' => false,
                'sort_order' => 1,
            ],
            [
                'question_key' => 'expected_salary',
                'question_text' => 'What is your expected salary?',
                'answer_type' => 'number',
                'options' => null,
                'is_required' => false,
                'is_enabled' => false,
                'sort_order' => 2,
            ],
            [
                'question_key' => 'notice_period',
                'question_text' => 'What is your current notice period?',
                'answer_type' => 'select',
                'options' => ['Immediate', '15 Days', '30 Days', '60 Days', '90 Days', 'Serving Notice'],
                'is_required' => false,
                'is_enabled' => false,
                'sort_order' => 3,
            ],
            [
                'question_key' => 'english_proficiency',
                'question_text' => 'Rate your English communication proficiency:',
                'answer_type' => 'select',
                'options' => ['Basic', 'Conversational', 'Fluent', 'Native'],
                'is_required' => false,
                'is_enabled' => false,
                'sort_order' => 4,
            ],
            [
                'question_key' => 'job_preference',
                'question_text' => 'What is your preferred work arrangement?',
                'answer_type' => 'select',
                'options' => ['Full-Time', 'Part-Time', 'Remote', 'Hybrid', 'Shift'],
                'is_required' => false,
                'is_enabled' => false,
                'sort_order' => 5,
            ],
            [
                'question_key' => 'willing_in_person_interview',
                'question_text' => 'Are you willing to attend an in-person interview if shortlisted?',
                'answer_type' => 'select',
                'options' => ['Yes', 'No'],
                'is_required' => false,
                'is_enabled' => false,
                'sort_order' => 6,
            ],
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function employer(): BelongsTo
    {
        return $this->belongsTo(Employer::class);
    }

    public function jobTitle(): BelongsTo
    {
        return $this->belongsTo(JobTitle::class);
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

    public function qualification(): BelongsTo
    {
        return $this->belongsTo(Education::class, 'qualification_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function specialization(): BelongsTo
    {
        return $this->belongsTo(Specialization::class);
    }

    public function jobRole(): BelongsTo
    {
        return $this->belongsTo(JobRole::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function departmentRole(): BelongsTo
    {
        return $this->belongsTo(DepartmentRole::class);
    }

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'job_posting_skills')
            ->withPivot('is_mandatory')
            ->withTimestamps();
    }

    public function languages(): BelongsToMany
    {
        return $this->belongsToMany(Language::class, 'job_posting_languages')
            ->withPivot('proficiency')
            ->withTimestamps();
    }

    public function screeningQuestions(): HasMany
    {
        return $this->hasMany(JobScreeningQuestion::class)->orderBy('sort_order')->orderBy('id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    public function engagement(): HasOne
    {
        return $this->hasOne(JobEngagement::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }
}
