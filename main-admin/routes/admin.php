<?php

use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BillingController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CityController;
use App\Http\Controllers\Admin\CommunicationController;
use App\Http\Controllers\Admin\CompanyController;
use App\Http\Controllers\Admin\CompanyDefaultRoleController;
use App\Http\Controllers\Admin\CountryController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\DepartmentRoleController;
use App\Http\Controllers\Admin\DistrictController;
use App\Http\Controllers\Admin\EducationController;
use App\Http\Controllers\Admin\EngagementConfigController;
use App\Http\Controllers\Admin\IndustryController;
use App\Http\Controllers\Admin\JobRoleController;
use App\Http\Controllers\Admin\JobTitleController;
use App\Http\Controllers\Admin\LanguageController;
use App\Http\Controllers\Admin\MonitoringController;
use App\Http\Controllers\Admin\NormalizationController;
use App\Http\Controllers\Admin\NoticePeriodController;
use App\Http\Controllers\Admin\OperationsController;
use App\Http\Controllers\Admin\PreferenceController;
use App\Http\Controllers\Admin\ReferralPlanController;
use App\Http\Controllers\Admin\RewardRuleController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SkillCategoryController;
use App\Http\Controllers\Admin\SkillController;
use App\Http\Controllers\Admin\SpecializationController;
use App\Http\Controllers\Admin\StateController;
use App\Http\Controllers\Admin\SubscriptionPlanController;
use App\Http\Controllers\Admin\Theme\ComponentController;
use App\Http\Controllers\Admin\Theme\ThemeController;
use App\Http\Controllers\Admin\UniversityController;
use App\Http\Controllers\Admin\WalletController as AdminWalletController;
use Illuminate\Support\Facades\Route;

// Admin Authentication Routes
Route::prefix('admin')->name('admin.')->group(function () {
    // Guest routes (not authenticated on admin guard)
    Route::middleware('guest:admin')->group(function () {
        Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [AuthController::class, 'login']);
        Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
        Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
        Route::get('/reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])->name('password.reset');
        Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
    });

    // Authenticated admin routes
    Route::middleware(['auth:admin', 'admin'])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/export', [DashboardController::class, 'exportCsv'])->name('dashboard.export')->middleware('permission:admin_dashboard.export,admin');
        Route::post('/preferences/layout', [PreferenceController::class, 'updateLayout'])->name('preferences.layout');

        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        // Company management & approval/domain routes
        Route::middleware('permission:company_management.view,admin')->group(function () {
            Route::resource('companies', CompanyController::class);
            Route::post('companies/bulk-delete', [CompanyController::class, 'bulkDelete'])->name('companies.bulk-delete');
            Route::post('companies/{company}/approve', [CompanyController::class, 'approve'])->name('companies.approve');
            Route::post('companies/{company}/reject', [CompanyController::class, 'reject'])->name('companies.reject');
            Route::post('companies/{company}/suspend', [CompanyController::class, 'suspend'])->name('companies.suspend');
            Route::post('companies/{company}/activate', [CompanyController::class, 'activate'])->name('companies.activate');
            Route::post('companies/{company}/domains', [CompanyController::class, 'addDomain'])->name('companies.domains.store');
            Route::post('companies/{company}/domains/{domain}/verify', [CompanyController::class, 'verifyDomain'])->name('companies.domains.verify');
            Route::delete('companies/{company}/domains/{domain}', [CompanyController::class, 'destroyDomain'])->name('companies.domains.destroy');
            Route::post('companies/{company}/features', [CompanyController::class, 'saveFeatureOverrides'])->name('companies.features');
            Route::post('companies/{company}/sync-roles', [CompanyController::class, 'syncDefaultRoles'])->name('companies.sync-roles');
            Route::post('companies/{company}/governance', [CompanyController::class, 'updateGovernance'])->name('companies.governance');
        });

        // Super Admin Feature-Wise RBAC Routes
        Route::middleware('permission:admin_rbac.view,admin')->group(function () {
            Route::resource('roles', RoleController::class)->except(['show']);
            Route::resource('users', AdminUserController::class)->except(['show']);
            Route::patch('users/{user}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('users.toggle-status');
        });

        Route::middleware('permission:company_default_rbac.view,admin')->group(function () {
            Route::resource('company-default-roles', CompanyDefaultRoleController::class)->except(['show']);
            Route::post('company-default-roles/sync-all', [CompanyDefaultRoleController::class, 'syncTenants'])->name('company-default-roles.sync-all');
        });

        // Subscription Plans & Assignments
        Route::middleware('permission:plans_subscriptions.view,admin')->group(function () {
            Route::resource('plans', SubscriptionPlanController::class)->except(['show']);
            Route::patch('plans/{plan}/domain-flags', [SubscriptionPlanController::class, 'updateDomainFlags'])
                ->name('plans.domain-flags')
                ->middleware('permission:plans_subscriptions.edit,admin');
            Route::post('companies/{company}/assign-plan', [SubscriptionPlanController::class, 'assignToCompany'])
                ->name('companies.assign-plan')
                ->middleware('permission:plans_subscriptions.assign,admin');

            Route::get('wallets', [AdminWalletController::class, 'index'])->name('wallets.index');
            Route::post('wallets/rules', [AdminWalletController::class, 'saveRule'])->name('wallets.rules.save')->middleware('permission:plans_subscriptions.assign,admin');
            Route::post('wallets/policies', [AdminWalletController::class, 'savePolicy'])->name('wallets.policies.save')->middleware('permission:plans_subscriptions.assign,admin');
            Route::post('wallets/adjust', [AdminWalletController::class, 'adjustWallet'])->name('wallets.adjust')->middleware('permission:plans_subscriptions.assign,admin');

            Route::get('rewards', [RewardRuleController::class, 'index'])->name('rewards.index');
            Route::post('rewards/rules', [RewardRuleController::class, 'storeRule'])->name('rewards.rules.store')->middleware('permission:plans_subscriptions.assign,admin');
            Route::delete('rewards/rules/{rule}', [RewardRuleController::class, 'destroyRule'])->name('rewards.rules.destroy')->middleware('permission:plans_subscriptions.assign,admin');

            Route::get('engagements', [EngagementConfigController::class, 'index'])->name('engagements.index');
            Route::post('engagements/configs', [EngagementConfigController::class, 'save'])->name('engagements.configs.save')->middleware('permission:plans_subscriptions.assign,admin');

            Route::get('referral-plans', [ReferralPlanController::class, 'index'])->name('referral-plans.index');
            Route::post('referral-plans', [ReferralPlanController::class, 'store'])->name('referral-plans.store')->middleware('permission:plans_subscriptions.create,admin');
            Route::delete('referral-plans/{plan}', [ReferralPlanController::class, 'destroy'])->name('referral-plans.destroy')->middleware('permission:plans_subscriptions.edit,admin');
        });

        // Transactions, Invoices & Refunds
        Route::middleware('permission:transactions_billing.view,admin')->group(function () {
            Route::get('billing', [BillingController::class, 'index'])->name('billing.index');
            Route::post('billing/gateways/stripe', [BillingController::class, 'saveStripeGateway'])->name('billing.gateways.stripe')->middleware('permission:transactions_billing.refund,admin');
            Route::post('billing/gateways/razorpay', [BillingController::class, 'saveRazorpayGateway'])->name('billing.gateways.razorpay')->middleware('permission:transactions_billing.refund,admin');
            Route::get('billing/export', [BillingController::class, 'exportCsv'])->name('billing.export')->middleware('permission:transactions_billing.export,admin');
            Route::get('billing/invoices/{invoice}/pdf', [BillingController::class, 'invoicePdf'])->name('billing.invoices.pdf');
            Route::post('billing/transactions/{transaction}/refund', [BillingController::class, 'refund'])->name('billing.refund')->middleware('permission:transactions_billing.refund,admin');
        });

        // Platform Communications (Email/SMS Templates & Broadcasts)
        Route::prefix('communications')->name('communications.')->group(function () {
            Route::get('email-templates', [CommunicationController::class, 'emailTemplates'])->name('email-templates')->middleware('permission:platform_communications.manage_email_templates,admin');
            Route::post('email-templates', [CommunicationController::class, 'storeEmailTemplate'])->name('email-templates.store')->middleware('permission:platform_communications.manage_email_templates,admin');
            Route::put('email-templates/{template}', [CommunicationController::class, 'updateEmailTemplate'])->name('email-templates.update')->middleware('permission:platform_communications.manage_email_templates,admin');

            Route::get('sms-templates', [CommunicationController::class, 'smsTemplates'])->name('sms-templates')->middleware('permission:platform_communications.manage_sms_templates,admin');
            Route::post('sms-templates', [CommunicationController::class, 'storeSmsTemplate'])->name('sms-templates.store')->middleware('permission:platform_communications.manage_sms_templates,admin');
            Route::put('sms-templates/{template}', [CommunicationController::class, 'updateSmsTemplate'])->name('sms-templates.update')->middleware('permission:platform_communications.manage_sms_templates,admin');

            Route::get('broadcasts', [CommunicationController::class, 'broadcasts'])->name('broadcasts')->middleware('permission:platform_communications.send_broadcasts,admin');
            Route::post('broadcasts', [CommunicationController::class, 'storeBroadcast'])->name('broadcasts.store')->middleware('permission:platform_communications.send_broadcasts,admin');
            Route::post('broadcasts/{campaign}/send', [CommunicationController::class, 'sendBroadcast'])->name('broadcasts.send')->middleware('permission:platform_communications.send_broadcasts,admin');
        });

        // System Operations (Activity Logs & Database Backups)
        Route::prefix('operations')->name('operations.')->group(function () {
            Route::get('activity-logs', [OperationsController::class, 'activityLogs'])->name('activity-logs')->middleware('permission:system_operations.view_activity_logs,admin');
            Route::get('backups', [OperationsController::class, 'backups'])->name('backups')->middleware('permission:system_operations.manage_backups,admin');
            Route::post('backups', [OperationsController::class, 'createBackup'])->name('backups.store')->middleware('permission:system_operations.manage_backups,admin');
            Route::get('backups/{backup}/download', [OperationsController::class, 'downloadBackup'])->name('backups.download')->middleware('permission:system_operations.manage_backups,admin');
            Route::delete('backups/{backup}', [OperationsController::class, 'destroyBackup'])->name('backups.destroy')->middleware('permission:system_operations.manage_backups,admin');
        });

        // Data Normalization & Merge Management (Education & Skills)
        Route::prefix('normalization')->name('normalization.')->middleware('permission:master_data.view,admin')->group(function () {
            Route::get('educations', [NormalizationController::class, 'educations'])->name('educations');
            Route::post('educations/merge', [NormalizationController::class, 'mergeEducation'])->name('educations.merge')->middleware('permission:master_data.edit,admin');
            Route::post('educations/{history}/undo', [NormalizationController::class, 'undoEducation'])->name('educations.undo')->middleware('permission:master_data.edit,admin');
            Route::post('educations/{merge}/reject', [NormalizationController::class, 'rejectEducation'])->name('educations.reject')->middleware('permission:master_data.edit,admin');

            Route::get('skills', [NormalizationController::class, 'skills'])->name('skills');
            Route::post('skills/merge', [NormalizationController::class, 'mergeSkill'])->name('skills.merge')->middleware('permission:master_data.edit,admin');
            Route::post('skills/{history}/undo', [NormalizationController::class, 'undoSkill'])->name('skills.undo')->middleware('permission:master_data.edit,admin');
            Route::post('skills/{merge}/reject', [NormalizationController::class, 'rejectSkill'])->name('skills.reject')->middleware('permission:master_data.edit,admin');
        });

        // Resume Parser Monitoring & Global Social/Privacy Governance
        Route::get('parser-monitoring', [NormalizationController::class, 'parserMonitoring'])->name('parser-monitoring.index')->middleware('permission:system_operations.view_activity_logs,admin');
        Route::post('parser-monitoring/{resume}/retry', [NormalizationController::class, 'retryResumeParse'])->name('parser-monitoring.retry')->middleware('permission:system_operations.view_activity_logs,admin');
        Route::post('parser-monitoring/retry-failed', [NormalizationController::class, 'retryAllFailed'])->name('parser-monitoring.retry-failed')->middleware('permission:system_operations.view_activity_logs,admin');

        Route::get('privacy-auth', [NormalizationController::class, 'privacyAndAuth'])->name('privacy-auth.index')->middleware('permission:company_management.view,admin');
        Route::post('privacy-auth', [NormalizationController::class, 'updatePrivacyAndAuth'])->name('privacy-auth.update')->middleware('permission:company_management.edit,admin');

        // Platform Cross-Tenant Monitoring
        Route::prefix('monitoring')->name('monitoring.')->group(function () {
            Route::get('employers', [MonitoringController::class, 'employers'])->name('employers')->middleware('permission:platform_monitoring.view_employers,admin');
            Route::get('employees', [MonitoringController::class, 'employees'])->name('employees')->middleware('permission:platform_monitoring.view_employees,admin');
            Route::get('jobs', [MonitoringController::class, 'jobs'])->name('jobs')->middleware('permission:platform_monitoring.view_jobs,admin');
            Route::get('referrals', [MonitoringController::class, 'referrals'])->name('referrals')->middleware('permission:platform_monitoring.view_referrals,admin');
        });

        // Master Data routes
        Route::middleware('permission:master_data.view,admin')->group(function () {
            Route::resource('skill-categories', SkillCategoryController::class);
            Route::patch('skill-categories/{skillCategory}/toggle-status', [SkillCategoryController::class, 'toggleStatus'])
                ->name('skill-categories.toggle-status');

            // Skill management routes
            Route::resource('skills', SkillController::class);
            Route::patch('skills/{skill}/toggle-status', [SkillController::class, 'toggleStatus'])
                ->name('skills.toggle-status');

            // University management routes
            Route::resource('universities', UniversityController::class);
            Route::patch('universities/{university}/toggle-status', [UniversityController::class, 'toggleStatus'])
                ->name('universities.toggle-status');

            // Education management routes
            Route::resource('educations', EducationController::class);
            Route::patch('educations/{education}/toggle-status', [EducationController::class, 'toggleStatus'])
                ->name('educations.toggle-status');

            // Course management routes
            Route::resource('courses', CourseController::class);
            Route::patch('courses/{course}/toggle-status', [CourseController::class, 'toggleStatus'])
                ->name('courses.toggle-status');

            // Specialization management routes
            Route::resource('specializations', SpecializationController::class);
            Route::patch('specializations/{specialization}/toggle-status', [SpecializationController::class, 'toggleStatus'])
                ->name('specializations.toggle-status');

            // Industry management routes
            Route::resource('industries', IndustryController::class);
            Route::patch('industries/{industry}/toggle-status', [IndustryController::class, 'toggleStatus'])
                ->name('industries.toggle-status');

            // Job Title management routes
            Route::resource('job-titles', JobTitleController::class);
            Route::patch('job-titles/{jobTitle}/toggle-status', [JobTitleController::class, 'toggleStatus'])
                ->name('job-titles.toggle-status');

            // Department management routes
            Route::resource('departments', DepartmentController::class);
            Route::patch('departments/{department}/toggle-status', [DepartmentController::class, 'toggleStatus'])
                ->name('departments.toggle-status');

            // Department Role management routes
            Route::resource('department-roles', DepartmentRoleController::class);
            Route::patch('department-roles/{departmentRole}/toggle-status', [DepartmentRoleController::class, 'toggleStatus'])
                ->name('department-roles.toggle-status');

            // Job Role management routes
            Route::resource('job-roles', JobRoleController::class);
            Route::patch('job-roles/{jobRole}/toggle-status', [JobRoleController::class, 'toggleStatus'])
                ->name('job-roles.toggle-status');

            // Country management routes
            Route::resource('countries', CountryController::class);
            Route::patch('countries/{country}/toggle-status', [CountryController::class, 'toggleStatus'])
                ->name('countries.toggle-status');

            // State management routes
            Route::resource('states', StateController::class);
            Route::patch('states/{state}/toggle-status', [StateController::class, 'toggleStatus'])
                ->name('states.toggle-status');

            // District management routes
            Route::resource('districts', DistrictController::class)->except(['show']);
            Route::patch('districts/{district}/toggle-status', [DistrictController::class, 'toggleStatus'])
                ->name('districts.toggle-status');

            // City management routes
            Route::resource('cities', CityController::class);
            Route::patch('cities/{city}/toggle-status', [CityController::class, 'toggleStatus'])
                ->name('cities.toggle-status');

            // Languages management routes
            Route::resource('languages', LanguageController::class)->except(['show']);
            Route::patch('languages/{language}/toggle-status', [LanguageController::class, 'toggleStatus'])
                ->name('languages.toggle-status');

            // Notice Periods management routes
            Route::resource('notice-periods', NoticePeriodController::class)->except(['show']);
            Route::patch('notice-periods/{noticePeriod}/toggle-status', [NoticePeriodController::class, 'toggleStatus'])
                ->name('notice-periods.toggle-status');

            Route::resource('categories', CategoryController::class)->except(['show']);
            Route::patch('categories/{category}/toggle-status', [CategoryController::class, 'toggleStatus'])
                ->name('categories.toggle-status');
        });

        // Theme & Component Master Routes (Granular permissions)
        Route::middleware('permission:theme_master.view,admin')->group(function () {
            Route::get('themes', [ThemeController::class, 'index'])->name('themes.index');
            Route::get('themes/create', [ThemeController::class, 'create'])->name('themes.create')->middleware('permission:theme_master.create,admin');
            Route::post('themes', [ThemeController::class, 'store'])->name('themes.store')->middleware('permission:theme_master.create,admin');
            Route::get('themes/{theme}/edit', [ThemeController::class, 'edit'])->name('themes.edit')->middleware('permission:theme_master.edit,admin');
            Route::put('themes/{theme}', [ThemeController::class, 'update'])->name('themes.update')->middleware('permission:theme_master.edit,admin');
            Route::patch('themes/{theme}', [ThemeController::class, 'update'])->middleware('permission:theme_master.edit,admin');
            Route::patch('themes/{theme}/toggle-status', [ThemeController::class, 'toggleStatus'])->name('themes.toggle-status')->middleware('permission:theme_master.edit,admin');
            Route::delete('themes/{theme}', [ThemeController::class, 'destroy'])->name('themes.destroy')->middleware('permission:theme_master.delete,admin');

            Route::get('components', [ComponentController::class, 'index'])->name('components.index');
            Route::get('components/create', [ComponentController::class, 'create'])->name('components.create')->middleware('permission:theme_master.create,admin');
            Route::post('components', [ComponentController::class, 'store'])->name('components.store')->middleware('permission:theme_master.create,admin');
            Route::get('components/{component}/edit', [ComponentController::class, 'edit'])->name('components.edit')->middleware('permission:theme_master.edit,admin');
            Route::put('components/{component}', [ComponentController::class, 'update'])->name('components.update')->middleware('permission:theme_master.edit,admin');
            Route::patch('components/{component}', [ComponentController::class, 'update'])->middleware('permission:theme_master.edit,admin');
            Route::patch('components/{component}/toggle-status', [ComponentController::class, 'toggleStatus'])->name('components.toggle-status')->middleware('permission:theme_master.edit,admin');
            Route::delete('components/{component}', [ComponentController::class, 'destroy'])->name('components.destroy')->middleware('permission:theme_master.delete,admin');
        });
    });
});
