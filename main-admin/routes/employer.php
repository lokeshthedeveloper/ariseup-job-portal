<?php

use App\Http\Controllers\Api\Candidate\ResumeSharingController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\Employee\ApplicationController as EmployeeApplicationController;
use App\Http\Controllers\Api\Employee\AuthController as EmployeeAuthController;
use App\Http\Controllers\Api\Employee\DashboardController as EmployeeDashboardController;
use App\Http\Controllers\Api\Employee\ProfileController as EmployeeProfileController;
use App\Http\Controllers\Api\Employee\ResumeBuilderController as EmployeeResumeBuilderController;
use App\Http\Controllers\Api\Employee\SavedJobAndAlertController;
use App\Http\Controllers\Api\Employee\SubscriptionController as EmployeeSubscriptionController;
use App\Http\Controllers\Api\Employer\AtsController as EmployerAtsController;
use App\Http\Controllers\Api\Employer\AuthController;
use App\Http\Controllers\Api\Employer\DashboardController as EmployerDashboardController;
use App\Http\Controllers\Api\Employer\ImportExportController as EmployerImportExportController;
use App\Http\Controllers\Api\Employer\JobEngagementController as EmployerJobEngagementController;
use App\Http\Controllers\Api\Employer\JobPostingController as EmployerJobPostingController;
use App\Http\Controllers\Api\Employer\ProfileController as EmployerProfileController;
use App\Http\Controllers\Api\Employer\ResumeSearchController as EmployerResumeSearchController;
use App\Http\Controllers\Api\Employer\SharedPoolController as EmployerSharedPoolController;
use App\Http\Controllers\Api\Employer\TeamController as EmployerTeamController;
use App\Http\Controllers\Api\Employer\WalletController as EmployerWalletController;
use App\Http\Controllers\Api\Portal\ContentController;
use App\Http\Controllers\Api\Provider\HyperlocalProviderController;
use App\Http\Controllers\Api\Referral\AuthController as ReferralAuthController;
use App\Http\Controllers\Api\Referral\PartnerController as ReferralPartnerController;
use App\Http\Controllers\Api\Seeker\HyperlocalSeekerController;
use Illuminate\Support\Facades\Route;

Route::prefix('employee')
    ->name('api.employee.')
    ->middleware('resolve_tenant:required')
    ->group(function () {
        Route::post('/send-otp', [EmployeeAuthController::class, 'sendOtp'])->name('send-otp');
        Route::post('/register', [EmployeeAuthController::class, 'register'])->name('register');
        Route::post('/login', [EmployeeAuthController::class, 'login'])->name('login');
        Route::get('/discoverable-companies', [EmployeeAuthController::class, 'discoverableCompanies'])->name('discoverable-companies');

        Route::middleware(['auth:sanctum', 'tenant_token:employee'])->group(function () {
            Route::get('/me', [EmployeeAuthController::class, 'me'])->name('me');
            Route::get('/dashboard', EmployeeDashboardController::class)->name('dashboard');
            Route::post('/switch-profile', [EmployeeAuthController::class, 'switchProfile'])->name('switch-profile');
            Route::post('/logout', [EmployeeAuthController::class, 'logout'])->name('logout');

            Route::get('/profile', [EmployeeProfileController::class, 'show'])->name('profile.show');
            Route::put('/profile', [EmployeeProfileController::class, 'update'])->name('profile.update');
            Route::put('/profile/privacy', [EmployeeProfileController::class, 'updatePrivacy'])->name('profile.privacy');
            Route::post('/profile/resume', [EmployeeProfileController::class, 'uploadResume'])->name('profile.resume');
            Route::get('/profile/resume/status', [EmployeeProfileController::class, 'parseStatus'])->name('profile.resume.status');
            Route::post('/profile/resume/retry', [EmployeeProfileController::class, 'retryParse'])->name('profile.resume.retry');
            Route::get('/profile/resume/preview', [EmployeeProfileController::class, 'previewOwnResume'])->name('profile.resume.preview');
            Route::post('/profile/apply-parsed', [EmployeeProfileController::class, 'applyParsedResume'])->name('profile.apply-parsed');
            Route::post('/profiles', [EmployeeProfileController::class, 'createSecondaryProfile'])->name('profiles.create');
            Route::post('/profile/sections/{section}', [EmployeeProfileController::class, 'storeSectionItem'])->name('profile.section.store');
            Route::delete('/profile/sections/{section}/{id}', [EmployeeProfileController::class, 'destroySectionItem'])->name('profile.section.destroy');

            Route::get('/resume-templates', [EmployeeResumeBuilderController::class, 'templates'])->name('resume-templates');
            Route::get('/resume-import/template', [EmployerImportExportController::class, 'template'])->name('resume-import.template');
            Route::get('/resumes', [EmployeeResumeBuilderController::class, 'index'])->name('resumes.index');
            Route::post('/resumes', [EmployeeResumeBuilderController::class, 'store'])->name('resumes.store');
            Route::get('/resumes/{id}', [EmployeeResumeBuilderController::class, 'show'])->name('resumes.show');
            Route::put('/resumes/{id}', [EmployeeResumeBuilderController::class, 'update'])->name('resumes.update');
            Route::delete('/resumes/{id}', [EmployeeResumeBuilderController::class, 'destroy'])->name('resumes.destroy');
            Route::get('/resumes/{id}/export/pdf', [EmployeeResumeBuilderController::class, 'exportPdf'])->name('resumes.export.pdf');
            Route::get('/resumes/{id}/export/docx', [EmployeeResumeBuilderController::class, 'exportDocx'])->name('resumes.export.docx');

            Route::get('/saved-jobs', [SavedJobAndAlertController::class, 'savedJobs'])->name('saved-jobs.index');
            Route::post('/jobs/{jobId}/save', [SavedJobAndAlertController::class, 'toggleSave'])->name('saved-jobs.toggle');
            Route::post('/jobs/{jobId}/apply', [EmployeeApplicationController::class, 'apply'])->name('jobs.apply');
            Route::get('/applications', [EmployeeApplicationController::class, 'index'])->name('applications.index');
            Route::patch('/interviews/{id}/respond', [EmployeeApplicationController::class, 'respondInterview'])->name('interviews.respond');
            Route::get('/interviews/{id}/ics', [EmployeeApplicationController::class, 'downloadInterviewIcs'])->name('interviews.ics');
            Route::patch('/offers/{id}/respond', [EmployeeApplicationController::class, 'respondOffer'])->name('offers.respond');
            Route::get('/offers/{id}/pdf', [EmployeeApplicationController::class, 'downloadOfferPdf'])->name('offers.pdf');

            Route::get('/chat/conversations', [ChatController::class, 'index'])->name('chat.index');
            Route::post('/chat/open', [ChatController::class, 'open'])->name('chat.open');
            Route::get('/chat/conversations/{conversationId}/messages', [ChatController::class, 'messages'])->name('chat.messages');
            Route::post('/chat/conversations/{conversationId}/messages', [ChatController::class, 'sendMessage'])->name('chat.send');

            Route::get('/shared-requests', [EmployeeApplicationController::class, 'sharedRequests'])->name('shared-requests.index');
            Route::patch('/shared-requests/{id}/respond', [EmployeeApplicationController::class, 'respondSharedRequest'])->name('shared-requests.respond');

            Route::get('/job-alerts', [SavedJobAndAlertController::class, 'alerts'])->name('alerts.index');
            Route::post('/job-alerts', [SavedJobAndAlertController::class, 'storeAlert'])->name('alerts.store');
            Route::delete('/job-alerts/{id}', [SavedJobAndAlertController::class, 'destroyAlert'])->name('alerts.destroy');

            Route::get('/resume-service-orders', [ContentController::class, 'employeeOrders'])->name('resume-orders');
            Route::post('/resume-services/{serviceId}/order', [ContentController::class, 'createResumeOrder'])->name('resume-orders.store');

            Route::get('/subscription', [EmployeeSubscriptionController::class, 'index'])->name('subscription.index');
            Route::post('/subscription/checkout', [EmployeeSubscriptionController::class, 'checkout'])->name('subscription.checkout');
            Route::post('/subscription/verify', [EmployeeSubscriptionController::class, 'verify'])->name('subscription.verify');
            Route::post('/subscription/cancel', [EmployeeSubscriptionController::class, 'cancel'])->name('subscription.cancel');
            Route::get('/subscription/invoices/{invoiceId}/pdf', [EmployeeSubscriptionController::class, 'downloadInvoicePdf'])->name('subscription.invoices.pdf');
        });
    });

Route::prefix('candidate')
    ->name('api.candidate.')
    ->middleware(['resolve_tenant:required', 'auth:sanctum', 'tenant_token:employee'])
    ->group(function () {
        Route::get('/resume-access-requests', [ResumeSharingController::class, 'requests'])->name('resume-access-requests.index');
        Route::get('/resume-access-permissions', [ResumeSharingController::class, 'permissions'])->name('resume-access-permissions.index');
        Route::match(['post', 'patch'], '/resume-access-requests/{id}/approve', [ResumeSharingController::class, 'approve'])->name('resume-access-requests.approve');
        Route::match(['post', 'patch'], '/resume-access-requests/{id}/reject', [ResumeSharingController::class, 'reject'])->name('resume-access-requests.reject');
        Route::match(['post', 'patch'], '/resume-access-permissions/{id}/revoke', [ResumeSharingController::class, 'revoke'])->name('resume-access-permissions.revoke');
        Route::get('/privacy', [EmployeeProfileController::class, 'privacySummary'])->name('privacy.show');
        Route::put('/privacy', [EmployeeProfileController::class, 'updatePrivacy'])->name('privacy.update');
        Route::post('/account-deletion', [EmployeeProfileController::class, 'requestAccountDeletion'])->name('account-deletion');
        Route::get('/notifications', [ResumeSharingController::class, 'notifications'])->name('notifications.index');
        Route::post('/notifications/{id}/read', [ResumeSharingController::class, 'markNotificationRead'])->name('notifications.read');
        Route::get('/resumes/{id}/status', [EmployeeProfileController::class, 'parseStatus'])->name('resumes.status');
        Route::post('/resumes/{id}/retry', [EmployeeProfileController::class, 'retryParse'])->name('resumes.retry');
        Route::get('/resumes/{id}/preview', [EmployeeProfileController::class, 'previewOwnResume'])->name('resumes.preview');
    });

Route::prefix('employer')
    ->name('api.employer.')
    ->middleware('resolve_tenant:required')
    ->group(function () {
        Route::post('/send-otp', [AuthController::class, 'sendOtp'])->name('send-otp');
        Route::post('/register', [AuthController::class, 'register'])->name('register');
        Route::post('/login', [AuthController::class, 'login'])->name('login');

        Route::middleware(['auth:sanctum', 'tenant_token:employer'])->group(function () {
            Route::get('/me', [AuthController::class, 'me'])->name('me');
            Route::get('/dashboard', EmployerDashboardController::class)->name('dashboard');
            Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

            Route::get('/profile', [EmployerProfileController::class, 'show'])->name('profile.show');
            Route::put('/profile', [EmployerProfileController::class, 'update'])->name('profile.update');
            Route::post('/profile/logo', [EmployerProfileController::class, 'uploadLogo'])->name('profile.logo');

            Route::get('/team', [EmployerTeamController::class, 'index'])->name('team.index');
            Route::post('/team', [EmployerTeamController::class, 'store'])->name('team.store');
            Route::put('/team/{memberId}', [EmployerTeamController::class, 'update'])->name('team.update');
            Route::patch('/team/{memberId}/toggle-status', [EmployerTeamController::class, 'toggleStatus'])->name('team.toggle-status');
            Route::delete('/team/{memberId}', [EmployerTeamController::class, 'destroy'])->name('team.destroy');

            Route::get('/jobs/meta', [EmployerJobPostingController::class, 'meta'])->name('jobs.meta');
            Route::get('/jobs', [EmployerJobPostingController::class, 'index'])->name('jobs.index');
            Route::post('/jobs', [EmployerJobPostingController::class, 'store'])->name('jobs.store');
            Route::get('/jobs/{id}', [EmployerJobPostingController::class, 'show'])->name('jobs.show');
            Route::put('/jobs/{id}', [EmployerJobPostingController::class, 'update'])->name('jobs.update');
            Route::patch('/jobs/{id}/toggle-status', [EmployerJobPostingController::class, 'toggleStatus'])->name('jobs.toggle-status');
            Route::delete('/jobs/{id}', [EmployerJobPostingController::class, 'destroy'])->name('jobs.destroy');

            Route::get('/jobs/{id}/engagement', [EmployerJobEngagementController::class, 'show'])->name('jobs.engagement.show');
            Route::post('/jobs/{id}/engagement/payment', [EmployerJobEngagementController::class, 'pay'])->name('jobs.engagement.pay');
            Route::post('/jobs/{id}/engagement/cancel', [EmployerJobEngagementController::class, 'cancel'])->name('jobs.engagement.cancel');
            Route::post('/jobs/{id}/engagement/dispute', [EmployerJobEngagementController::class, 'dispute'])->name('jobs.engagement.dispute');

            Route::get('/ats/pipeline', [EmployerAtsController::class, 'pipeline'])->name('ats.pipeline');
            Route::put('/ats/pipeline/stages', [EmployerAtsController::class, 'updateStages'])->name('ats.pipeline.stages');
            Route::get('/ats/applications', [EmployerAtsController::class, 'index'])->name('ats.applications.index');
            Route::post('/ats/applications/bulk-move', [EmployerAtsController::class, 'bulkMove'])->name('ats.applications.bulk-move');
            Route::get('/ats/applications/{id}', [EmployerAtsController::class, 'show'])->name('ats.applications.show');
            Route::post('/ats/applications/{id}/move-stage', [EmployerAtsController::class, 'moveStage'])->name('ats.applications.move-stage');
            Route::post('/ats/applications/{id}/notes', [EmployerAtsController::class, 'addNote'])->name('ats.applications.notes');
            Route::patch('/ats/applications/{id}/rating', [EmployerAtsController::class, 'updateRating'])->name('ats.applications.rating');
            Route::post('/ats/applications/{id}/interviews', [EmployerAtsController::class, 'scheduleInterview'])->name('ats.applications.interviews');
            Route::post('/ats/interviews/{interviewId}/feedback', [EmployerAtsController::class, 'submitInterviewFeedback'])->name('ats.interviews.feedback');
            Route::post('/ats/interviews/{interviewId}/cancel', [EmployerAtsController::class, 'cancelInterview'])->name('ats.interviews.cancel');
            Route::post('/ats/interviews/{interviewId}/reschedule', [EmployerAtsController::class, 'rescheduleInterview'])->name('ats.interviews.reschedule');
            Route::get('/ats/interviews/{interviewId}/ics', [EmployerAtsController::class, 'downloadInterviewIcs'])->name('ats.interviews.ics');
            Route::post('/ats/applications/{id}/offers', [EmployerAtsController::class, 'createOffer'])->name('ats.applications.offers');
            Route::get('/ats/applications/{id}/resume-preview', [EmployerAtsController::class, 'previewResume'])->name('ats.applications.resume-preview');

            Route::get('/shared-candidates', [EmployerSharedPoolController::class, 'index'])->name('shared-candidates.index');

            Route::get('/candidates/internal', [EmployerResumeSearchController::class, 'internalSearch'])->name('candidates.internal');
            Route::get('/candidates/network', [EmployerResumeSearchController::class, 'networkSearch'])->name('candidates.network');
            Route::get('/candidates/{companyEmployeeId}/resume-preview', [EmployerResumeSearchController::class, 'previewCandidateResume'])->name('candidates.resume-preview');
            Route::post('/candidates/{companyEmployeeId}/unlock', [EmployerResumeSearchController::class, 'unlock'])->name('candidates.unlock');
            Route::post('/candidates/{companyEmployeeId}/reveal-action', [EmployerResumeSearchController::class, 'revealAction'])->name('candidates.reveal-action');
            Route::post('/candidates/{companyEmployeeId}/communicate', [EmployerResumeSearchController::class, 'communicate'])->name('candidates.communicate');

            Route::get('/wallet', [EmployerWalletController::class, 'show'])->name('wallet.show');
            Route::post('/wallet/topup', [EmployerWalletController::class, 'topUp'])->name('wallet.topup');

            Route::get('/imports/template', [EmployerImportExportController::class, 'template'])->name('imports.template');
            Route::get('/imports/batches', [EmployerImportExportController::class, 'batches'])->name('imports.batches');
            Route::post('/imports/preview', [EmployerImportExportController::class, 'previewSpreadsheet'])->name('imports.preview');
            Route::post('/imports/{batchId}/confirm', [EmployerImportExportController::class, 'confirmBatch'])->name('imports.confirm');
            Route::post('/imports/{batchId}/retry', [EmployerImportExportController::class, 'retryBatch'])->name('imports.retry');
            Route::put('/imports/items/{itemId}/retry', [EmployerImportExportController::class, 'retryItem'])->name('imports.items.retry');

            Route::get('/gmail/status', [EmployerImportExportController::class, 'gmailStatus'])->name('gmail.status');
            Route::get('/gmail/oauth-url', [EmployerImportExportController::class, 'gmailOAuthUrl'])->name('gmail.oauth-url');
            Route::post('/gmail/callback', [EmployerImportExportController::class, 'gmailCallback'])->name('gmail.callback');
            Route::post('/gmail/disconnect', [EmployerImportExportController::class, 'gmailDisconnect'])->name('gmail.disconnect');
            Route::post('/gmail/preview', [EmployerImportExportController::class, 'gmailPreview'])->name('gmail.preview');

            Route::get('/exports', [EmployerImportExportController::class, 'exports'])->name('exports.index');
            Route::post('/exports', [EmployerImportExportController::class, 'exportCandidates'])->name('exports.store');
            Route::get('/exports/{exportLogId}/download', [EmployerImportExportController::class, 'downloadExport'])->name('exports.download');
            Route::post('/shared-candidates/{companyEmployeeId}/request-reveal', [EmployerSharedPoolController::class, 'requestReveal'])->name('shared-candidates.request-reveal');

            Route::get('/chat/conversations', [ChatController::class, 'index'])->name('chat.index');
            Route::post('/chat/open', [ChatController::class, 'open'])->name('chat.open');
            Route::get('/chat/conversations/{conversationId}/messages', [ChatController::class, 'messages'])->name('chat.messages');
            Route::post('/chat/conversations/{conversationId}/messages', [ChatController::class, 'sendMessage'])->name('chat.send');
        });
    });

Route::prefix('referral')
    ->name('api.referral.')
    ->middleware('resolve_tenant:required')
    ->group(function () {
        Route::post('/register', [ReferralAuthController::class, 'register'])->name('register');
        Route::post('/login', [ReferralAuthController::class, 'login'])->name('login');

        Route::middleware(['auth:sanctum', 'tenant_token:referral'])->group(function () {
            Route::get('/me', [ReferralAuthController::class, 'me'])->name('me');
            Route::post('/kyc', [ReferralAuthController::class, 'submitKyc'])->name('kyc');
            Route::post('/logout', [ReferralAuthController::class, 'logout'])->name('logout');
            Route::get('/dashboard', [ReferralPartnerController::class, 'dashboard'])->name('dashboard');
            Route::get('/plans', [ReferralPartnerController::class, 'plans'])->name('plans');
            Route::post('/plans/subscribe', [ReferralPartnerController::class, 'subscribePlan'])->name('plans.subscribe');
            Route::get('/campaigns', [ReferralPartnerController::class, 'campaigns'])->name('campaigns');
            Route::post('/campaigns/{campaign}/accept', [ReferralPartnerController::class, 'acceptCampaign'])->name('campaigns.accept');
            Route::get('/links', [ReferralPartnerController::class, 'links'])->name('links');
            Route::post('/links', [ReferralPartnerController::class, 'storeReferral'])->name('links.store');
            Route::get('/earnings', [ReferralPartnerController::class, 'earnings'])->name('earnings');
        });
    });

Route::prefix('seeker')
    ->name('api.seeker.')
    ->middleware(['resolve_tenant:required', 'auth:sanctum', 'tenant_token:employee'])
    ->group(function () {
        Route::get('/profile', [HyperlocalSeekerController::class, 'profile'])->name('profile');
        Route::put('/profile', [HyperlocalSeekerController::class, 'upsertProfile'])->name('profile.update');
        Route::get('/picks', [HyperlocalSeekerController::class, 'picks'])->name('picks.index');
        Route::post('/jobs/{jobId}/pick', [HyperlocalSeekerController::class, 'pickJob'])->name('jobs.pick');
        Route::patch('/picks/{pickId}/status', [HyperlocalSeekerController::class, 'updatePickStatus'])->name('picks.status');
        Route::post('/picks/{pickId}/ping', [HyperlocalSeekerController::class, 'pingLocation'])->name('picks.ping');
        Route::get('/requests', [HyperlocalSeekerController::class, 'incomingRequests'])->name('requests.index');
        Route::patch('/requests/{id}/respond', [HyperlocalSeekerController::class, 'respondRequest'])->name('requests.respond');
        Route::post('/reels', [HyperlocalSeekerController::class, 'createReel'])->name('reels.store');
        Route::get('/invites', [HyperlocalSeekerController::class, 'invites'])->name('invites.index');
        Route::post('/invites', [HyperlocalSeekerController::class, 'createInvite'])->name('invites.store');
    });

Route::prefix('provider')
    ->name('api.provider.')
    ->middleware(['resolve_tenant:required', 'auth:sanctum', 'tenant_token:employer'])
    ->group(function () {
        Route::get('/dashboard', [HyperlocalProviderController::class, 'dashboard'])->name('dashboard');
        Route::post('/requests', [HyperlocalProviderController::class, 'sendContactRequest'])->name('requests.store');
        Route::post('/jobs', [HyperlocalProviderController::class, 'storeQuickJob'])->name('jobs.store');
        Route::get('/picks/{pickId}/tracking', [HyperlocalProviderController::class, 'pickTracking'])->name('picks.tracking');
    });
