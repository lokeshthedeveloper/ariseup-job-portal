<?php

use App\Http\Controllers\Api\Company\AuthController;
use App\Http\Controllers\Frontend\CompanyAnalyticsController;
use App\Http\Controllers\Frontend\CompanyAtsController;
use App\Http\Controllers\Frontend\CompanyBillingController;
use App\Http\Controllers\Frontend\CompanyBlogController;
use App\Http\Controllers\Frontend\CompanyCandidateSearchController;
use App\Http\Controllers\Frontend\CompanyCommunicationController;
use App\Http\Controllers\Frontend\CompanyController;
use App\Http\Controllers\Frontend\CompanyDomainController;
use App\Http\Controllers\Frontend\CompanyEmployeeController;
use App\Http\Controllers\Frontend\CompanyEmployerController;
use App\Http\Controllers\Frontend\CompanyEngagementController;
use App\Http\Controllers\Frontend\CompanyImportExportController;
use App\Http\Controllers\Frontend\CompanyJobController;
use App\Http\Controllers\Frontend\CompanyPageController;
use App\Http\Controllers\Frontend\CompanyPortalPermissionController;
use App\Http\Controllers\Frontend\CompanyPricingController;
use App\Http\Controllers\Frontend\CompanyReferralController;
use App\Http\Controllers\Frontend\CompanyResumeServiceController;
use App\Http\Controllers\Frontend\CompanyRoleController;
use App\Http\Controllers\Frontend\CompanyTeamController;
use App\Http\Controllers\Frontend\CompanyThemeController;
use App\Http\Controllers\Frontend\CompanyWalletController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Company Routes
|--------------------------------------------------------------------------
|
| Here are all routes related to company portal functionality.
| These routes are prefixed with 'company' and use the company middleware.
|
*/

// Company Registration OTP Verification Route
Route::get('/company-registration/verify-otp', [CompanyController::class, 'showVerifyOtp'])->name('company.verify-otp');

// Company Authentication Routes
Route::prefix('company')->name('company.')->group(function () {
    // Guest routes (not authenticated on company guard)
    Route::middleware('guest:company,company_user')->group(function () {
        Route::get('/login', [CompanyController::class, 'login'])->name('login');
        Route::post('/login', [CompanyController::class, 'loginSubmit'])->name('login.submit');
        Route::get('/forgot-password', [CompanyController::class, 'forgotPassword'])->name('forgot-password');
        Route::post('/forgot-password', [CompanyController::class, 'forgotPasswordSubmit'])->name('forgot-password.submit');
        Route::get('/reset-password/{token}', [CompanyController::class, 'resetPassword'])->name('reset-password');
        Route::post('/reset-password', [CompanyController::class, 'resetPasswordSubmit'])->name('reset-password.submit');
    });

    // Registration Routes (Accessible to Guest and Auth)
    Route::get('/register', [CompanyController::class, 'register'])->name('register');
    Route::post('/register', [CompanyController::class, 'registerSubmit'])->name('register.submit');

    // API-style routes moved to Web for Session Auth
    Route::post('/register-step1', [AuthController::class, 'registerStep1'])->name('register.step1');
    Route::post('/register-step2', [AuthController::class, 'registerStep2'])->name('register.step2');
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])->name('verify.otp.submit');
    Route::post('/verify-both-otps', [AuthController::class, 'verifyBothOtps'])->name('verify.both.otps');
    Route::post('/resend-otp', [AuthController::class, 'resendOtp'])->name('resend.otp');
    Route::post('/update-verification-contact', [AuthController::class, 'updateVerificationContact'])->name('verification.update-contact');

    // Location AJAX Routes (accessible to all)
    Route::get('/get-states/{country_id}', [CompanyController::class, 'getStates'])->name('get-states');
    Route::get('/get-districts/{state_id}', [CompanyController::class, 'getDistricts'])->name('get-districts');
    Route::get('/get-cities/{district_id}', [CompanyController::class, 'getCities'])->name('get-cities');

    // Protected routes (require company owner or staff authentication and verification)
    Route::middleware(['auth:company,company_user', 'is_company', 'company.verified'])->group(function () {
        // Dashboard
        Route::get('/dashboard', [CompanyController::class, 'dashboard'])->name('dashboard');

        // Profile Management
        Route::get('/profile', [CompanyController::class, 'profile'])->name('profile')->middleware('permission:company_profile.view,company');
        Route::put('/profile', [CompanyController::class, 'updateProfile'])->name('profile.update')->middleware('permission:company_profile.edit,company');

        // Domain Settings
        Route::middleware('permission:domain_settings.view,company')->group(function () {
            Route::get('/domains', [CompanyDomainController::class, 'index'])->name('domains.index');
            Route::post('/domains', [CompanyDomainController::class, 'store'])->name('domains.store')->middleware('permission:domain_settings.create,company');
            Route::post('/domains/{domain}/verify', [CompanyDomainController::class, 'verify'])->name('domains.verify')->middleware('permission:domain_settings.verify_dns,company');
            Route::post('/domains/{domain}/toggle-status', [CompanyDomainController::class, 'toggleStatus'])->name('domains.toggle-status')->middleware('permission:domain_settings.verify_dns,company');
        });

        // Theme Management
        Route::middleware('permission:theme_branding.view,company')->group(function () {
            Route::get('/theme', [CompanyThemeController::class, 'index'])->name('theme.index');
            Route::get('/website-builder', [CompanyThemeController::class, 'builder'])->name('website-builder.index');
            Route::put('/theme', [CompanyThemeController::class, 'update'])->name('theme.update')->middleware('permission:theme_branding.edit,company');
            Route::post('/theme/preview-token', [CompanyThemeController::class, 'createPreviewToken'])->name('theme.preview-token')->middleware('permission:theme_branding.edit,company');
            Route::post('/theme/favicon', [CompanyThemeController::class, 'uploadFavicon'])->name('theme.favicon')->middleware('permission:theme_branding.edit,company');
            Route::delete('/theme/favicon', [CompanyThemeController::class, 'deleteFavicon'])->name('theme.favicon.delete')->middleware('permission:theme_branding.edit,company');
            Route::post('/theme/logo', [CompanyThemeController::class, 'uploadLogo'])->name('theme.logo')->middleware('permission:theme_branding.edit,company');
            Route::delete('/theme/logo', [CompanyThemeController::class, 'deleteLogo'])->name('theme.logo.delete')->middleware('permission:theme_branding.edit,company');
            Route::post('/theme/banner', [CompanyThemeController::class, 'uploadHomeBanner'])->name('theme.banner')->middleware('permission:theme_branding.edit,company');
            Route::delete('/theme/banner', [CompanyThemeController::class, 'deleteHomeBanner'])->name('theme.banner.delete')->middleware('permission:theme_branding.edit,company');
            Route::post('/theme/section-image', [CompanyThemeController::class, 'uploadSectionImage'])->name('theme.section-image')->middleware('permission:theme_branding.edit,company');
            Route::delete('/theme/section-image', [CompanyThemeController::class, 'deleteSectionImage'])->name('theme.section-image.delete')->middleware('permission:theme_branding.edit,company');
        });

        // CMS Pages, Blogs, Pricing & Resume Writing Services
        Route::middleware('permission:cms_pages.view,company')->group(function () {
            Route::resource('pages', CompanyPageController::class)->except(['show']);
        });

        Route::middleware('permission:blogs.view,company')->group(function () {
            Route::resource('blogs', CompanyBlogController::class)->except(['show']);
        });

        Route::middleware('permission:pricing_list.view,company')->group(function () {
            Route::resource('pricing', CompanyPricingController::class)->except(['show']);
        });

        Route::middleware('permission:resume_writing_service.view,company')->group(function () {
            Route::resource('resume-services', CompanyResumeServiceController::class)->except(['show']);
            Route::patch('resume-services/orders/{order}', [CompanyResumeServiceController::class, 'updateOrder'])->name('resume-services.orders.update')->middleware('permission:resume_writing_service.manage_orders,company');
        });

        // Employers & Job Postings Management
        Route::middleware('permission:employer_management.view,company')->group(function () {
            Route::get('employers', [CompanyEmployerController::class, 'index'])->name('employers.index');
            Route::get('employers/create', [CompanyEmployerController::class, 'create'])->name('employers.create')->middleware('permission:employer_management.create,company');
            Route::post('employers', [CompanyEmployerController::class, 'store'])->name('employers.store')->middleware('permission:employer_management.create,company');
            Route::patch('employers/{employer}/verify', [CompanyEmployerController::class, 'verify'])->name('employers.verify')->middleware('permission:employer_management.approve,company');
            Route::patch('employers/{employer}/toggle-status', [CompanyEmployerController::class, 'toggleStatus'])->name('employers.toggle-status')->middleware('permission:employer_management.suspend,company');
        });

        Route::middleware('permission:job_posting.view,company')->group(function () {
            Route::get('jobs', [CompanyJobController::class, 'index'])->name('jobs.index');
            Route::get('jobs/create', [CompanyJobController::class, 'create'])->name('jobs.create')->middleware('permission:job_posting.create,company');
            Route::post('jobs', [CompanyJobController::class, 'store'])->name('jobs.store')->middleware('permission:job_posting.create,company');
            Route::get('jobs/{job}/edit', [CompanyJobController::class, 'edit'])->name('jobs.edit')->middleware('permission:job_posting.edit,company');
            Route::put('jobs/{job}', [CompanyJobController::class, 'update'])->name('jobs.update')->middleware('permission:job_posting.edit,company');
            Route::patch('jobs/{job}/toggle-status', [CompanyJobController::class, 'toggleStatus'])->name('jobs.toggle-status')->middleware('permission:job_posting.edit,company');
            Route::patch('jobs/{job}/toggle-featured', [CompanyJobController::class, 'toggleFeatured'])->name('jobs.toggle-featured')->middleware('permission:job_posting.feature_boost,company');
            Route::delete('jobs/{job}', [CompanyJobController::class, 'destroy'])->name('jobs.destroy')->middleware('permission:job_posting.delete,company');

            Route::get('engagements', [CompanyEngagementController::class, 'index'])->name('engagements.index');
            Route::post('engagements/{engagement}/payment', [CompanyEngagementController::class, 'recordPayment'])->name('engagements.payment')->middleware('permission:job_posting.edit,company');
            Route::post('engagements/{engagement}/attach-candidate', [CompanyEngagementController::class, 'attachCandidate'])->name('engagements.attach-candidate')->middleware('permission:job_posting.edit,company');
            Route::post('engagements/{engagement}/resolve-dispute', [CompanyEngagementController::class, 'resolveDispute'])->name('engagements.resolve-dispute')->middleware('permission:job_posting.edit,company');
        });

        Route::middleware('permission:employee_management.view,company')->group(function () {
            Route::get('employees', [CompanyEmployeeController::class, 'index'])->name('employees.index');
            Route::get('candidates/search', [CompanyCandidateSearchController::class, 'index'])->name('candidates.search');
            Route::get('candidates/discover', [CompanyCandidateSearchController::class, 'discover'])->name('candidates.discover');
            Route::post('candidates/{candidateId}/request-access', [CompanyCandidateSearchController::class, 'requestAccess'])->name('candidates.request-access');
            Route::get('resume-access-permissions/{permissionId}/candidate', [CompanyCandidateSearchController::class, 'viewPermissionCandidate'])->name('candidates.permission-show');
            Route::get('resume-access-permissions/{permissionId}/preview', [CompanyCandidateSearchController::class, 'previewPermissionResume'])->name('candidates.permission-preview');
            Route::post('candidates/{companyEmployeeId}/unlock', [CompanyCandidateSearchController::class, 'unlock'])->name('candidates.unlock');
            Route::post('candidates/{companyEmployeeId}/communicate', [CompanyCandidateSearchController::class, 'communicate'])->name('candidates.communicate');

            Route::get('imports', [CompanyImportExportController::class, 'index'])->name('imports.index');
            Route::get('imports/template', [CompanyImportExportController::class, 'downloadTemplate'])->name('imports.template');
            Route::post('imports/preview', [CompanyImportExportController::class, 'previewSpreadsheet'])->name('imports.preview')->middleware('permission:employee_management.edit,company');
            Route::post('imports/{batch}/confirm', [CompanyImportExportController::class, 'confirmBatch'])->name('imports.confirm')->middleware('permission:employee_management.edit,company');
            Route::post('imports/{batch}/retry', [CompanyImportExportController::class, 'retryBatch'])->name('imports.retry')->middleware('permission:employee_management.edit,company');
            Route::post('imports/items/{item}/retry', [CompanyImportExportController::class, 'retryItem'])->name('imports.items.retry')->middleware('permission:employee_management.edit,company');
            Route::get('imports/gmail/connect', [CompanyImportExportController::class, 'gmailRedirect'])->name('imports.gmail.connect')->middleware('permission:employee_management.edit,company');
            Route::get('imports/gmail/callback', [CompanyImportExportController::class, 'gmailCallback'])->name('imports.gmail.callback')->middleware('permission:employee_management.edit,company');
            Route::post('imports/gmail/preview', [CompanyImportExportController::class, 'gmailPreview'])->name('imports.gmail.preview')->middleware('permission:employee_management.edit,company');
            Route::post('imports/gmail/{connection}/disconnect', [CompanyImportExportController::class, 'gmailDisconnect'])->name('imports.gmail.disconnect')->middleware('permission:employee_management.edit,company');
            Route::post('exports/run', [CompanyImportExportController::class, 'exportCandidates'])->name('exports.run')->middleware('permission:employee_management.export,company');
            Route::get('exports/{exportLog}/download', [CompanyImportExportController::class, 'downloadExport'])->name('exports.download')->middleware('permission:employee_management.export,company');
            Route::post('exports/settings', [CompanyImportExportController::class, 'updateExportSettings'])->name('exports.settings')->middleware('permission:employee_management.edit,company');
            Route::get('employees/{membership}', [CompanyEmployeeController::class, 'show'])->name('employees.show');
            Route::get('employees/{membership}/resume-preview', [CompanyEmployeeController::class, 'previewResume'])->name('employees.resume-preview');
            Route::post('employees/{membership}/approve', [CompanyEmployeeController::class, 'approve'])->name('employees.approve')->middleware('permission:employee_management.edit,company');
            Route::post('employees/{membership}/reject', [CompanyEmployeeController::class, 'reject'])->name('employees.reject')->middleware('permission:employee_management.edit,company');
            Route::post('employees/{membership}/suspend', [CompanyEmployeeController::class, 'suspend'])->name('employees.suspend')->middleware('permission:employee_management.suspend,company');
            Route::patch('employees/{membership}/toggle-status', [CompanyEmployeeController::class, 'toggleStatus'])->name('employees.toggle-status')->middleware('permission:employee_management.suspend,company');
        });

        Route::middleware('permission:ats_pipeline.view,company')->group(function () {
            Route::get('applications', [CompanyAtsController::class, 'index'])->name('applications.index');
            Route::get('applications/{application}', [CompanyAtsController::class, 'show'])->name('applications.show');
            Route::post('applications/{application}/move-stage', [CompanyAtsController::class, 'moveStage'])->name('applications.move-stage');
            Route::post('applications/{application}/notes', [CompanyAtsController::class, 'addNote'])->name('applications.notes')->middleware('permission:ats_pipeline.rate_notes,company');
            Route::post('applications/{application}/interviews', [CompanyAtsController::class, 'scheduleInterview'])->name('applications.interviews')->middleware('permission:interviews_offers.schedule,company');
            Route::get('interviews/{interview}/ics', [CompanyAtsController::class, 'downloadInterviewIcs'])->name('interviews.ics');
            Route::post('applications/{application}/offers', [CompanyAtsController::class, 'createOffer'])->name('applications.offers')->middleware('permission:interviews_offers.send_offer,company');
        });

        Route::middleware('permission:referral_system.view,company')->group(function () {
            Route::get('referrals', [CompanyReferralController::class, 'index'])->name('referrals.index');
            Route::patch('referrals/partners/{partner}/status', [CompanyReferralController::class, 'updatePartnerStatus'])->name('referrals.partners.status')->middleware('permission:referral_system.approve_partners,company');
            Route::get('referrals/packages', [CompanyReferralController::class, 'packages'])->name('referrals.packages');
            Route::post('referrals/packages', [CompanyReferralController::class, 'storePackage'])->name('referrals.packages.store')->middleware('permission:referral_system.create_packages,company');
            Route::post('referrals/campaigns', [CompanyReferralController::class, 'storeCampaign'])->name('referrals.campaigns.store')->middleware('permission:referral_system.create_packages,company');
            Route::post('referrals/assign', [CompanyReferralController::class, 'assignJob'])->name('referrals.assign')->middleware('permission:referral_system.assign_jobs,company');
            Route::post('referrals/{referral}/withdraw', [CompanyReferralController::class, 'withdrawReferral'])->name('referrals.withdraw')->middleware('permission:referral_system.assign_jobs,company');
            Route::post('referrals/{referral}/reassign', [CompanyReferralController::class, 'reassignReferral'])->name('referrals.reassign')->middleware('permission:referral_system.assign_jobs,company');
            Route::get('referrals/payouts', [CompanyReferralController::class, 'payouts'])->name('referrals.payouts')->middleware('permission:referral_payouts.view,company');
            Route::patch('referrals/commissions/{commission}/approve', [CompanyReferralController::class, 'approveCommission'])->name('referrals.commissions.approve')->middleware('permission:referral_payouts.approve_commissions,company');
            Route::post('referrals/commissions/{commission}/pay', [CompanyReferralController::class, 'processPayout'])->name('referrals.commissions.pay')->middleware('permission:referral_payouts.process_payouts,company');
            Route::post('referrals/commissions/{commission}/clawback', [CompanyReferralController::class, 'clawbackCommission'])->name('referrals.commissions.clawback')->middleware('permission:referral_payouts.process_payouts,company');
        });

        // Company Subscription, Invoices & Sub-Packages
        Route::middleware('permission:tenant_subscriptions.view_plans,company')->group(function () {
            Route::get('subscription', [CompanyBillingController::class, 'subscription'])->name('subscription.index');
            Route::post('subscription/subscribe', [CompanyBillingController::class, 'subscribePlan'])->name('subscription.subscribe');
            Route::post('subscription/checkout', [CompanyBillingController::class, 'checkoutStripe'])->name('subscription.checkout');
            Route::get('subscription/gateway/{sessionToken}', [CompanyBillingController::class, 'showGateway'])->name('subscription.gateway');
            Route::post('subscription/gateway/{sessionToken}/redirect-stripe', [CompanyBillingController::class, 'redirectToStripe'])->name('subscription.gateway.redirect');
            Route::post('subscription/gateway/{sessionToken}/verify-razorpay', [CompanyBillingController::class, 'verifyRazorpayGateway'])->name('subscription.gateway.verify-razorpay');
            Route::post('subscription/gateway/{sessionToken}/complete', [CompanyBillingController::class, 'completeGateway'])->name('subscription.gateway.complete');
            Route::get('subscription/gateway/{sessionToken}/verify', [CompanyBillingController::class, 'verifyGatewayReturn'])->name('subscription.gateway.verify');
            Route::post('subscription/change', [CompanyBillingController::class, 'changePlan'])->name('subscription.change');
            Route::post('subscription/cancel', [CompanyBillingController::class, 'cancelSubscription'])->name('subscription.cancel');
            Route::get('subscription/invoices/{invoice}/pdf', [CompanyBillingController::class, 'downloadInvoicePdf'])->name('subscription.invoices.pdf');
            Route::post('subscription/packages', [CompanyBillingController::class, 'storeSubPackage'])->name('subscription.packages.store')->middleware('permission:tenant_subscriptions.manage_packages,company');
            Route::delete('subscription/packages/{plan}', [CompanyBillingController::class, 'destroySubPackage'])->name('subscription.packages.destroy')->middleware('permission:tenant_subscriptions.manage_packages,company');

            Route::get('wallet', [CompanyWalletController::class, 'index'])->name('wallet.index');
            Route::post('wallet/topup', [CompanyWalletController::class, 'topUp'])->name('wallet.topup');
            Route::post('wallet/allocate', [CompanyWalletController::class, 'allocate'])->name('wallet.allocate')->middleware('permission:tenant_subscriptions.manage_packages,company');
        });

        // Company Funnel & Revenue Analytics
        Route::middleware('permission:company_dashboard.view,company')->group(function () {
            Route::get('analytics', [CompanyAnalyticsController::class, 'index'])->name('analytics.index');
            Route::get('analytics/export', [CompanyAnalyticsController::class, 'exportCsv'])->name('analytics.export')->middleware('permission:company_dashboard.export,company');
        });

        // Company Email/SMS Templates & Broadcasts
        Route::middleware('permission:communications.manage_templates,company')->group(function () {
            Route::get('communications', [CompanyCommunicationController::class, 'index'])->name('communications.index');
            Route::post('communications/email-templates', [CompanyCommunicationController::class, 'storeEmailTemplate'])->name('communications.email-templates.store');
            Route::post('communications/sms-templates', [CompanyCommunicationController::class, 'storeSmsTemplate'])->name('communications.sms-templates.store');
            Route::post('communications/broadcasts', [CompanyCommunicationController::class, 'storeBroadcast'])->name('communications.broadcasts.store')->middleware('permission:communications.send_broadcasts,company');
        });

        // Company Feature-Wise RBAC, Team & Portal Permissions
        Route::middleware('permission:company_rbac.view,company')->group(function () {
            Route::resource('roles', CompanyRoleController::class)->except(['show']);
            Route::resource('team', CompanyTeamController::class)->except(['show'])->parameters(['team' => 'member']);
            Route::patch('team/{member}/toggle-status', [CompanyTeamController::class, 'toggleStatus'])->name('team.toggle-status')->middleware('permission:company_rbac.edit,company');
            Route::get('portal-permissions', [CompanyPortalPermissionController::class, 'index'])->name('portal-permissions.index');
            Route::put('portal-permissions/{scope}', [CompanyPortalPermissionController::class, 'update'])->name('portal-permissions.update')->middleware('permission:company_rbac.configure_portal_roles,company');
        });

        // Logout
        Route::post('/logout', [CompanyController::class, 'logout'])->name('logout');
    });
});
