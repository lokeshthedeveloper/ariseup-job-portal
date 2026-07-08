<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Company\AuthController as CompanyAuthController;
use App\Http\Controllers\Api\ThemeConfigController;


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

Route::prefix('frontend')->group(function () {
    Route::post('/theme-config', [ThemeConfigController::class, 'getConfig']);
});


require __DIR__ . '/employer.php';
require __DIR__ . '/master.php';
