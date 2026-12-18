<?php

namespace App\Models;

use App\Notifications\CompanyResetPassword;
use App\Support\CompanyResolver;
use App\Support\MediaUrl;
use App\Support\Traits\HasFeatureRoles;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Company extends Authenticatable
{
    use HasApiTokens, HasFactory, HasFeatureRoles, Notifiable, SoftDeletes;

    public const APPROVAL_PENDING = 'pending';

    public const APPROVAL_APPROVED = 'approved';

    public const APPROVAL_REJECTED = 'rejected';

    public const APPROVAL_SUSPENDED = 'suspended';

    public const PORTAL_MODE_CORPORATE = 'corporate_erp';

    public const PORTAL_MODE_HYPERLOCAL = 'hyperlocal_services';

    public const PORTAL_MODE_HYBRID = 'hybrid';

    public const IDENTITY_MODE_NETWORK = 'network_profile';

    public const IDENTITY_MODE_STRICT = 'strict_isolated';

    /**
     * Supported portal account types stored on companies.company_type & employers.company_type.
     *
     * @var array<int, string>
     */
    public const ACCOUNT_TYPES = [
        'company',
        'consultancy',
        'agency',
        'startup',
        'personal',
        'institution',
    ];

    /**
     * UI metadata (labels, placeholders) keyed by account type slug.
     *
     * @return array<string, array<string, string>>
     */
    public static function accountTypeMeta(): array
    {
        return [
            'company' => [
                'label' => 'Company',
                'name_label' => 'Company Name',
                'name_placeholder' => 'Enter your company name',
                'size_label' => 'Company Size',
                'about_label' => 'About Company',
                'about_placeholder' => 'Brief description of your company (max 1000 characters)',
            ],
            'consultancy' => [
                'label' => 'Consultancy',
                'name_label' => 'Consultancy Name',
                'name_placeholder' => 'Enter your consultancy name',
                'size_label' => 'Consultancy Size',
                'about_label' => 'About Consultancy',
                'about_placeholder' => 'Brief description of your consultancy (max 1000 characters)',
            ],
            'agency' => [
                'label' => 'Recruitment Agency',
                'name_label' => 'Agency Name',
                'name_placeholder' => 'Enter your recruitment agency name',
                'size_label' => 'Agency Size',
                'about_label' => 'About Agency',
                'about_placeholder' => 'Brief description of your agency (max 1000 characters)',
            ],
            'startup' => [
                'label' => 'Startup',
                'name_label' => 'Startup Name',
                'name_placeholder' => 'Enter your startup name',
                'size_label' => 'Team Size',
                'about_label' => 'About Startup',
                'about_placeholder' => 'Brief description of your startup (max 1000 characters)',
            ],
            'personal' => [
                'label' => 'Personal / Individual Recruiter',
                'name_label' => 'Account / Brand Name',
                'name_placeholder' => 'Enter your personal or recruiter brand name',
                'size_label' => 'Team Size',
                'about_label' => 'About You',
                'about_placeholder' => 'Tell candidates about yourself or the roles you hire for (max 1000 characters)',
            ],
            'institution' => [
                'label' => 'Institute / Organization',
                'name_label' => 'Organization Name',
                'name_placeholder' => 'Enter your institute or organization name',
                'size_label' => 'Organization Size',
                'about_label' => 'About Organization',
                'about_placeholder' => 'Brief description of your organization (max 1000 characters)',
            ],
        ];
    }

    public static function accountTypesValidationRule(): string
    {
        return 'in:'.implode(',', self::ACCOUNT_TYPES);
    }

    protected $attributes = [
        'allow_subdomain_access' => true,
        'allow_company_subdomain' => true,
        'allow_custom_domain' => true,
        'allow_company_admin_portal' => true,
        'allow_sub_admin_management' => true,
        'enable_google_login' => true,
        'enable_linkedin_login' => true,
        'enable_email_password_login' => true,
        'enable_candidate_discovery' => true,
        'allow_resume_access_requests' => true,
        'allow_candidate_sharing_options' => false,
        'resume_access_duration_days' => 30,
    ];

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        // Auth / contact fields
        'contact_name',
        'email',
        'password',
        'email_verified_at',
        // Company profile fields
        'theme_id',
        'name',
        'slug',
        'company_type',
        'portal_mode',
        'identity_mode',
        'allow_multiple_profiles_per_contact',
        'require_candidate_approval',
        'phone',
        'phone_verified_at',
        'email_verified',
        'logo',
        'description',
        'industry',
        'industry_id',
        'company_size',
        'location',
        'website',
        'subdomain',
        'allow_subdomain_access',
        'allow_company_subdomain',
        'allow_custom_domain',
        'allow_company_admin_portal',
        'allow_sub_admin_management',
        'max_sub_admins',
        'enable_google_login',
        'enable_linkedin_login',
        'enable_email_password_login',
        'enable_candidate_discovery',
        'allow_resume_access_requests',
        'allow_candidate_sharing_options',
        'resume_access_duration_days',
        'primary_color',
        'secondary_color',
        'social_media_links',
        'job_categories',
        'about_us',
        'open_positions_note',
        'contact_info',
        'employee_benefits',
        'work_culture',
        'notable_clients_projects',
        'employee_reviews',
        'diversity_inclusion',
        'company_video',
        'application_process',
        'legal_information',
        'is_active',
        'approval_status',
        'subscription_plan_id',
        'subscription_status',
        'subscription_ends_at',
        'subscription_grace_ends_at',
        'razorpay_customer_id',
        'stripe_customer_id',
        'approved_at',
        'approved_by',
        'rejection_reason',
        'terms_accepted_at',
        'share_jobs_pool',
        'share_candidate_pool',
        'candidate_privacy_mode',
        'allow_candidate_export',
        'mask_exported_contacts',
        'max_monthly_exports',
        'share_referral_pool',
        'access_shared_jobs',
        'access_shared_candidates',
        'address',
        'city',
        'district',
        'state',
        'country',
        'company_email',
    ];

    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'phone_verified_at' => 'datetime',
        'approved_at' => 'datetime',
        'terms_accepted_at' => 'datetime',
        'subscription_ends_at' => 'datetime',
        'subscription_grace_ends_at' => 'datetime',
        'email_verified' => 'boolean',
        'social_media_links' => 'array',
        'job_categories' => 'array',
        'contact_info' => 'array',
        'is_active' => 'boolean',
        'allow_subdomain_access' => 'boolean',
        'allow_company_subdomain' => 'boolean',
        'allow_custom_domain' => 'boolean',
        'allow_company_admin_portal' => 'boolean',
        'allow_sub_admin_management' => 'boolean',
        'enable_google_login' => 'boolean',
        'enable_linkedin_login' => 'boolean',
        'enable_email_password_login' => 'boolean',
        'enable_candidate_discovery' => 'boolean',
        'allow_resume_access_requests' => 'boolean',
        'allow_candidate_sharing_options' => 'boolean',
        'resume_access_duration_days' => 'integer',
        'max_sub_admins' => 'integer',
        'allow_multiple_profiles_per_contact' => 'boolean',
        'require_candidate_approval' => 'boolean',
        'allow_candidate_export' => 'boolean',
        'mask_exported_contacts' => 'boolean',
        'max_monthly_exports' => 'integer',
        'share_jobs_pool' => 'boolean',
        'share_candidate_pool' => 'boolean',
        'share_referral_pool' => 'boolean',
        'access_shared_jobs' => 'boolean',
        'access_shared_candidates' => 'boolean',
        'password' => 'hashed',
    ];

    protected static function booted(): void
    {
        static::saved(function (self $company): void {
            if (class_exists(CompanyResolver::class)) {
                app(CompanyResolver::class)->clearCacheForCompany($company);
            }
        });
    }

    // -------------------------------------------------------------------------

    /**
     * Send the password reset notification.
     *
     * @param  string  $token
     * @return void
     */
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new CompanyResetPassword($token));
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    /**
     * Get the theme associated with the company.
     */
    public function theme(): BelongsTo
    {
        return $this->belongsTo(Theme::class);
    }

    /**
     * Get the selected theme for this company.
     */
    public function selectedTheme()
    {
        return $this->belongsToMany(Theme::class, 'company_selected_themes')
            ->withTimestamps();
    }

    /**
     * Get the selected components with their theme information.
     */
    public function selectedComponents()
    {
        return $this->belongsToMany(Component::class, 'company_selected_components')
            ->withPivot(['theme_id', 'component_path', 'settings'])
            ->withTimestamps();
    }

    /**
     * Employers who work under this company.
     */
    public function employers(): HasMany
    {
        return $this->hasMany(Employer::class);
    }

    public function jobPostings(): HasMany
    {
        return $this->hasMany(JobPosting::class);
    }

    /**
     * Employees who belong to this company (legacy direct FK).
     */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    /**
     * Active/linked candidate memberships via company_employee pivot.
     */
    public function memberEmployees(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'company_employee')
            ->withPivot([
                'employer_id',
                'employee_profile_id',
                'employee_code',
                'public_slug',
                'profile_visibility',
                'status',
                'terms_accepted_at',
                'share_profile_consent',
                'joined_at',
            ])
            ->withTimestamps();
    }

    public function employeeMemberships(): HasMany
    {
        return $this->hasMany(CompanyEmployee::class);
    }

    public function domains(): HasMany
    {
        return $this->hasMany(Domain::class);
    }

    public function tenantSetting(): HasOne
    {
        return $this->hasOne(TenantSetting::class);
    }

    public function industryModel(): BelongsTo
    {
        return $this->belongsTo(Industry::class, 'industry_id');
    }

    public function approvedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'approved_by');
    }

    public function socialAccounts(): MorphMany
    {
        return $this->morphMany(SocialAccount::class, 'authenticatable');
    }

    public function subscriptionPlan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function subscriptions(): MorphMany
    {
        return $this->morphMany(Subscription::class, 'subscriber');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function isApprovedAndActive(): bool
    {
        return (bool) $this->is_active && $this->approval_status === self::APPROVAL_APPROVED;
    }

    public function getLogoUrlAttribute(): ?string
    {
        return MediaUrl::url($this->logo);
    }
}
