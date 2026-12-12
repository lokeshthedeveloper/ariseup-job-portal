<?php

use App\Http\Controllers\Api\Company\ConfigController;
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


Route::prefix('company')->group(function () {
    Route::post('/config', [\App\Http\Controllers\Api\Company\ConfigController::class, 'getConfig']);
    Route::get('/config/preview/{token}', [\App\Http\Controllers\Api\Company\ConfigController::class, 'previewConfig']);
    Route::post('/config/clear-cache', [\App\Http\Controllers\Api\Company\ConfigController::class, 'clearCache'])
        ->middleware('throttle:30,1');
});

Route::prefix('portal')->middleware('resolve_tenant:required')->group(function () {
    Route::get('/pages', [\App\Http\Controllers\Api\Portal\ContentController::class, 'pages']);
    Route::get('/pages/{slug}', [\App\Http\Controllers\Api\Portal\ContentController::class, 'showPage']);
    Route::get('/blogs', [\App\Http\Controllers\Api\Portal\ContentController::class, 'blogs']);
    Route::get('/blogs/{slug}', [\App\Http\Controllers\Api\Portal\ContentController::class, 'showBlog']);
    Route::get('/pricing', [\App\Http\Controllers\Api\Portal\ContentController::class, 'pricing']);
    Route::get('/resume-services', [\App\Http\Controllers\Api\Portal\ContentController::class, 'resumeServices']);
    Route::post('/contact', [\App\Http\Controllers\Api\Portal\ContentController::class, 'submitContact']);

    Route::get('/jobs', [\App\Http\Controllers\Api\Portal\JobController::class, 'index']);
    Route::get('/jobs/{slug}', [\App\Http\Controllers\Api\Portal\JobController::class, 'show']);
    Route::get('/companies', [\App\Http\Controllers\Api\Portal\JobController::class, 'companies']);
    Route::get('/profiles/{slug}', [\App\Http\Controllers\Api\Portal\PublicProfileController::class, 'show']);

    Route::prefix('services')->group(function () {
        Route::get('/overview', [\App\Http\Controllers\Api\Portal\HyperlocalController::class, 'overview']);
        Route::get('/helpers', [\App\Http\Controllers\Api\Portal\HyperlocalController::class, 'helpers']);
        Route::get('/jobs', [\App\Http\Controllers\Api\Portal\HyperlocalController::class, 'jobs']);
        Route::get('/reels', [\App\Http\Controllers\Api\Portal\HyperlocalController::class, 'reels']);
        Route::post('/reels/{id}/like', [\App\Http\Controllers\Api\Portal\HyperlocalController::class, 'likeReel']);
    });
});


require __DIR__ . '/employer.php';
require __DIR__ . '/master.php';

Route::post('/webhooks/stripe', \App\Http\Controllers\Api\StripeWebhookController::class)
    ->name('api.webhooks.stripe');
