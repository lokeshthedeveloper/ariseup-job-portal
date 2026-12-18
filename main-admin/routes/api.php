<?php

use App\Http\Controllers\Api\Admin\NormalizationAndPrivacyController;
use App\Http\Controllers\Api\Company\ConfigController;
use App\Http\Controllers\Api\Company\ResumeDiscoveryController;
use App\Http\Controllers\Api\Portal\ContentController;
use App\Http\Controllers\Api\Portal\HyperlocalController;
use App\Http\Controllers\Api\Portal\JobController;
use App\Http\Controllers\Api\Portal\PublicProfileController;
use App\Http\Controllers\Api\RazorpayWebhookController;
use App\Http\Controllers\Api\StripeWebhookController;
use App\Http\Controllers\Auth\SocialAuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

/*
|--------------------------------------------------------------------------
| Frontend Theme Configuration Routes
|--------------------------------------------------------------------------
| Routes for white-label multi-tenant theme configuration
*/

Route::prefix('auth')->name('api.auth.')->group(function () {
    Route::get('/providers', [SocialAuthController::class, 'providers'])->name('providers');
    Route::get('/{provider}/redirect', [SocialAuthController::class, 'redirect'])->name('social.redirect');
    Route::get('/{provider}/callback', [SocialAuthController::class, 'callback'])->name('social.callback');
    Route::post('/social/exchange', [SocialAuthController::class, 'exchange'])->name('social.exchange');
    Route::post('/social/verify-link', [SocialAuthController::class, 'verifyLink'])->name('social.verify-link');
});

Route::prefix('company')->group(function () {
    Route::post('/config', [ConfigController::class, 'getConfig']);
    Route::get('/config/preview/{token}', [ConfigController::class, 'previewConfig']);
    Route::post('/config/clear-cache', [ConfigController::class, 'clearCache'])
        ->middleware('throttle:30,1');

    Route::middleware(['resolve_tenant:required', 'auth:sanctum,company', 'tenant_token:employer,company'])
        ->name('api.company.')
        ->group(function () {
            Route::get('/candidates/discover', [ResumeDiscoveryController::class, 'discover'])->name('candidates.discover');
            Route::post('/candidates/{id}/request-resume-access', [ResumeDiscoveryController::class, 'requestAccess'])->name('candidates.request-resume-access');
            Route::get('/resume-access-requests', [ResumeDiscoveryController::class, 'accessRequests'])->name('resume-access-requests.index');
            Route::get('/resume-access-permissions/{id}/candidate', [ResumeDiscoveryController::class, 'viewCandidateProfile'])->name('resume-access-permissions.candidate');
            Route::get('/resume-access-permissions/{id}/preview', [ResumeDiscoveryController::class, 'previewResume'])->name('resume-access-permissions.preview');
            Route::get('/resume-access-permissions/{id}/download', [ResumeDiscoveryController::class, 'downloadResume'])->name('resume-access-permissions.download');
            Route::get('/notifications', [ResumeDiscoveryController::class, 'notifications'])->name('notifications.index');
            Route::post('/notifications/{id}/read', [ResumeDiscoveryController::class, 'markNotificationRead'])->name('notifications.read');
        });
});

Route::prefix('admin')
    ->name('api.admin.')
    ->middleware(['auth:admin,sanctum'])
    ->group(function () {
        Route::get('/normalization/educations', [NormalizationAndPrivacyController::class, 'educations'])->name('normalization.educations');
        Route::post('/normalization/educations/preview', [NormalizationAndPrivacyController::class, 'previewEducationMerge'])->name('normalization.educations.preview');
        Route::post('/normalization/educations/merge', [NormalizationAndPrivacyController::class, 'mergeEducation'])->name('normalization.educations.merge');
        Route::post('/normalization/educations/{id}/undo', [NormalizationAndPrivacyController::class, 'undoEducationMerge'])->name('normalization.educations.undo');
        Route::post('/normalization/educations/{id}/reject', [NormalizationAndPrivacyController::class, 'rejectEducation'])->name('normalization.educations.reject');

        Route::get('/normalization/skills', [NormalizationAndPrivacyController::class, 'skills'])->name('normalization.skills');
        Route::post('/normalization/skills/preview', [NormalizationAndPrivacyController::class, 'previewSkillMerge'])->name('normalization.skills.preview');
        Route::post('/normalization/skills/merge', [NormalizationAndPrivacyController::class, 'mergeSkill'])->name('normalization.skills.merge');
        Route::post('/normalization/skills/{id}/undo', [NormalizationAndPrivacyController::class, 'undoSkillMerge'])->name('normalization.skills.undo');
        Route::post('/normalization/skills/{id}/reject', [NormalizationAndPrivacyController::class, 'rejectSkill'])->name('normalization.skills.reject');

        Route::get('/parser-monitoring', [NormalizationAndPrivacyController::class, 'parserMonitoring'])->name('parser-monitoring');
        Route::post('/resumes/retry-failed', [NormalizationAndPrivacyController::class, 'retryAllFailed'])->name('resumes.retry-failed');
        Route::post('/resumes/{id}/retry-parse', [NormalizationAndPrivacyController::class, 'retryResumeParse'])->name('resumes.retry-parse');

        Route::get('/settings/privacy-and-auth', [NormalizationAndPrivacyController::class, 'getPrivacyAndAuthSettings'])->name('settings.privacy-auth.show');
        Route::put('/settings/privacy-and-auth', [NormalizationAndPrivacyController::class, 'updatePrivacyAndAuthSettings'])->name('settings.privacy-auth.update');
    });

Route::prefix('portal')->middleware('resolve_tenant:required')->group(function () {
    Route::get('/pages', [ContentController::class, 'pages']);
    Route::get('/pages/{slug}', [ContentController::class, 'showPage']);
    Route::get('/blogs', [ContentController::class, 'blogs']);
    Route::get('/blogs/{slug}', [ContentController::class, 'showBlog']);
    Route::get('/pricing', [ContentController::class, 'pricing']);
    Route::get('/resume-services', [ContentController::class, 'resumeServices']);
    Route::post('/contact', [ContentController::class, 'submitContact']);

    Route::get('/jobs', [JobController::class, 'index']);
    Route::get('/jobs/{slug}', [JobController::class, 'show']);
    Route::get('/companies', [JobController::class, 'companies']);
    Route::get('/profiles/{slug}', [PublicProfileController::class, 'show']);
    Route::get('/profiles/{slug}/resume', [PublicProfileController::class, 'downloadResume']);

    Route::prefix('services')->group(function () {
        Route::get('/overview', [HyperlocalController::class, 'overview']);
        Route::get('/helpers', [HyperlocalController::class, 'helpers']);
        Route::get('/jobs', [HyperlocalController::class, 'jobs']);
        Route::get('/reels', [HyperlocalController::class, 'reels']);
        Route::post('/reels/{id}/like', [HyperlocalController::class, 'likeReel']);
    });
});

require __DIR__.'/employer.php';
require __DIR__.'/master.php';

Route::post('/webhooks/stripe', StripeWebhookController::class)
    ->name('api.webhooks.stripe');

Route::post('/webhooks/razorpay', RazorpayWebhookController::class)
    ->name('api.webhooks.razorpay');
