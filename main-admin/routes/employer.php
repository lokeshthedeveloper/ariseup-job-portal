<?php

use App\Http\Controllers\Api\Employer\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('employee')->name('api.employee.')->group(function () {
    Route::get('/debug', function () {
        return response()->json([
            'success' => true,
            'message' => 'Employee API routes are loaded.',
            'routes' => [
                'register' => '/api/employee/register',
                'login' => '/api/employee/login',
                'me' => '/api/employee/me',
                'dashboard' => '/api/employee/dashboard',
                'logout' => '/api/employee/logout',
            ],
        ]);
    })->name('debug');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me'])->name('me');
        Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });
});

Route::prefix('employee')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->name('api/employee/register');
    Route::post('/login', [AuthController::class, 'login'])->name('api/employee/login');
    Route::get('/me', [AuthController::class, 'me'])->middleware('auth:sanctum')->name('api/employee/me');
    Route::get('/dashboard', [AuthController::class, 'dashboard'])->middleware('auth:sanctum')->name('api/employee/dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum')->name('api/employee/logout');
});
