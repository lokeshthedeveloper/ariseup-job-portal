<?php

namespace App\Models;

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

class Employee extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;
    use HasFeatureRoles;
    use Notifiable;
    use SoftDeletes;

    /**
     * The table associated with the model.
     */
    protected $table = 'employees';

    protected $fillable = [
        'employer_id',
        'company_id',
        'fullname',
        'first_name',
        'last_name',
        'email',
        'password',
        'mobile_number',
        'email_verified_at',
        'phone_verified_at',
        'terms_accepted_at',
        'is_active',
        'is_premium',
        'razorpay_customer_id',
        'stripe_customer_id',
        'subscription_plan_id',
        'subscription_status',
        'subscription_ends_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'subscription_ends_at' => 'datetime',
            'is_active' => 'boolean',
            'is_premium' => 'boolean',
        ];
    }

    /**
     * The employer this employee belongs to.
     */
    public function employer(): BelongsTo
    {
        return $this->belongsTo(Employer::class);
    }

    /**
     * Primary/initial company where the employee registered.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_employee')
            ->withPivot([
                'employer_id',
                'employee_profile_id',
                'membership_role',
                'employee_code',
                'public_slug',
                'profile_visibility',
                'status',
                'approval_status',
                'approved_at',
                'rejected_at',
                'suspended_at',
                'terms_accepted_at',
                'share_profile_consent',
                'joined_at',
            ])
            ->withTimestamps();
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(CompanyEmployee::class);
    }

    public function profile(): HasOne
    {
        return $this->hasOne(EmployeeProfile::class, 'employee_id');
    }

    public function profiles(): HasMany
    {
        return $this->hasMany(EmployeeProfile::class, 'account_employee_id');
    }

    public function socialAccounts(): MorphMany
    {
        return $this->morphMany(SocialAccount::class, 'authenticatable');
    }

    public function resumes(): HasMany
    {
        return $this->hasMany(Resume::class, 'employee_id')
            ->withoutGlobalScope('company_tenant');
    }

    public function subscriptionPlan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function subscriptions(): MorphMany
    {
        return $this->morphMany(Subscription::class, 'subscriber');
    }

    public function privacyConsents(): HasMany
    {
        return $this->hasMany(CandidatePrivacyConsent::class, 'candidate_id');
    }

    public function resumeAccessRequests(): HasMany
    {
        return $this->hasMany(ResumeAccessRequest::class, 'candidate_id');
    }

    public function resumeAccessPermissions(): HasMany
    {
        return $this->hasMany(ResumeAccessPermission::class, 'candidate_id');
    }

    public function hasUploadedResume(): bool
    {
        if ($this->resumes()->where('is_uploaded_resume', true)->exists()) {
            return true;
        }

        return $this->profile()->where(function ($q) {
            $q->whereNotNull('resume_file_path')
                ->orWhereNotNull('resume_uploaded_at');
        })->exists() || $this->profiles()->where(function ($q) {
            $q->whereNotNull('resume_file_path')
                ->orWhereNotNull('resume_uploaded_at');
        })->exists();
    }

    /**
     * Scope employees joined to a specific tenant company.
     */
    public function scopeForCompany($query, int $companyId)
    {
        return $query->whereHas('memberships', function ($q) use ($companyId) {
            $q->where('company_id', $companyId)
                ->where('status', CompanyEmployee::STATUS_ACTIVE)
                ->where('approval_status', CompanyEmployee::APPROVAL_APPROVED);
        });
    }
}
