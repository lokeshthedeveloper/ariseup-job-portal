<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    public const TIERS = ['basic', 'professional', 'enterprise', 'custom'];

    public const TARGET_ROLES = ['company', 'consultancy', 'employer', 'recruiter', 'referral', 'employee', 'company_user'];

    public const INTERVALS = ['monthly', 'quarterly', 'yearly', 'custom'];

    protected $attributes = [
        'allow_custom_domain' => true,
        'allow_company_subdomain' => true,
        'allow_company_admin_portal' => true,
        'allow_internal_search' => true,
        'allow_csv_import' => true,
        'allow_csv_export' => true,
        'is_active' => true,
    ];

    protected $fillable = [
        'owner_company_id',
        'name',
        'slug',
        'tier',
        'target_role',
        'description',
        'billing_interval',
        'custom_duration_days',
        'price_monthly',
        'price_quarterly',
        'price_yearly',
        'currency',
        'stripe_product_id',
        'stripe_price_monthly_id',
        'stripe_price_quarterly_id',
        'stripe_price_yearly_id',
        'max_job_posts',
        'max_employers',
        'max_sub_recruiters',
        'max_staff_accounts',
        'max_premium_jobs',
        'max_resume_downloads',
        'max_candidate_views',
        'max_approved_candidates',
        'email_credits',
        'sms_credits',
        'resume_unlock_credits',
        'referral_job_limit',
        'referral_partner_limit',
        'included_features',
        'allow_custom_domain',
        'allow_shared_pool',
        'allow_ai_features',
        'allow_gmail_import',
        'allow_csv_import',
        'allow_csv_export',
        'allow_internal_search',
        'allow_cross_company_search',
        'allow_company_subdomain',
        'allow_company_admin_portal',
        'credit_expiry_days',
        'allow_credit_rollover',
        'max_rollover_credits',
        'support_level',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'price_monthly' => 'decimal:2',
        'price_quarterly' => 'decimal:2',
        'price_yearly' => 'decimal:2',
        'custom_duration_days' => 'integer',
        'included_features' => 'array',
        'allow_custom_domain' => 'boolean',
        'allow_shared_pool' => 'boolean',
        'allow_ai_features' => 'boolean',
        'allow_gmail_import' => 'boolean',
        'allow_csv_import' => 'boolean',
        'allow_csv_export' => 'boolean',
        'allow_internal_search' => 'boolean',
        'allow_cross_company_search' => 'boolean',
        'allow_company_subdomain' => 'boolean',
        'allow_company_admin_portal' => 'boolean',
        'allow_credit_rollover' => 'boolean',
        'is_active' => 'boolean',
        'max_job_posts' => 'integer',
        'max_employers' => 'integer',
        'max_sub_recruiters' => 'integer',
        'max_staff_accounts' => 'integer',
        'max_premium_jobs' => 'integer',
        'max_resume_downloads' => 'integer',
        'max_candidate_views' => 'integer',
        'max_approved_candidates' => 'integer',
        'email_credits' => 'integer',
        'sms_credits' => 'integer',
        'resume_unlock_credits' => 'integer',
        'referral_job_limit' => 'integer',
        'referral_partner_limit' => 'integer',
        'credit_expiry_days' => 'integer',
        'max_rollover_credits' => 'integer',
        'sort_order' => 'integer',
    ];

    public function ownerCompany(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'owner_company_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'plan_id');
    }

    public function companies(): HasMany
    {
        return $this->hasMany(Company::class, 'subscription_plan_id');
    }

    public function scopePlatform($query)
    {
        return $query->whereNull('owner_company_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function priceForInterval(string $interval): float
    {
        return match ($interval) {
            'quarterly' => (float) ($this->price_quarterly > 0 ? $this->price_quarterly : ($this->price_monthly * 3)),
            'yearly' => (float) $this->price_yearly,
            default => (float) $this->price_monthly,
        };
    }

    public function stripePriceForInterval(string $interval): ?string
    {
        return match ($interval) {
            'quarterly' => $this->stripe_price_quarterly_id ?: null,
            'yearly' => $this->stripe_price_yearly_id ?: null,
            default => $this->stripe_price_monthly_id ?: null,
        };
    }

    public function durationEndsAt(CarbonInterface $startsAt, string $interval): Carbon
    {
        $base = Carbon::instance($startsAt);

        return match ($interval) {
            'quarterly' => $base->copy()->addMonths(3),
            'yearly' => $base->copy()->addYear(),
            'custom' => $base->copy()->addDays(max(1, (int) ($this->custom_duration_days ?: 30))),
            default => $base->copy()->addMonth(),
        };
    }

    public function entitlementSnapshot(): array
    {
        return [
            'max_job_posts' => $this->max_job_posts,
            'max_employers' => $this->max_employers,
            'max_sub_recruiters' => $this->max_sub_recruiters,
            'max_staff_accounts' => $this->max_staff_accounts,
            'max_premium_jobs' => $this->max_premium_jobs,
            'max_resume_downloads' => $this->max_resume_downloads,
            'max_candidate_views' => $this->max_candidate_views,
            'max_approved_candidates' => $this->max_approved_candidates,
            'email_credits' => $this->email_credits,
            'sms_credits' => $this->sms_credits,
            'resume_unlock_credits' => $this->resume_unlock_credits,
            'referral_job_limit' => $this->referral_job_limit,
            'referral_partner_limit' => $this->referral_partner_limit,
            'allow_custom_domain' => (bool) $this->allow_custom_domain,
            'allow_shared_pool' => (bool) $this->allow_shared_pool,
            'allow_ai_features' => (bool) $this->allow_ai_features,
            'allow_gmail_import' => (bool) $this->allow_gmail_import,
            'allow_csv_import' => (bool) $this->allow_csv_import,
            'allow_csv_export' => (bool) $this->allow_csv_export,
            'allow_internal_search' => (bool) $this->allow_internal_search,
            'allow_cross_company_search' => (bool) $this->allow_cross_company_search,
            'allow_company_subdomain' => (bool) $this->allow_company_subdomain,
            'allow_company_admin_portal' => (bool) $this->allow_company_admin_portal,
            'credit_expiry_days' => $this->credit_expiry_days,
            'allow_credit_rollover' => (bool) $this->allow_credit_rollover,
            'max_rollover_credits' => $this->max_rollover_credits,
        ];
    }
}
