<?php

use App\Http\Controllers\Api\Employer\AuthController;
use App\Http\Controllers\Employee\AuthController as EmployeeAuthController;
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

    Route::post('/register', [EmployeeAuthController::class, 'register'])->name('register');
    Route::post('/login', [EmployeeAuthController::class, 'login'])->name('login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [EmployeeAuthController::class, 'me'])->name('me');
        Route::get('/dashboard', [EmployeeAuthController::class, 'dashboard'])->name('dashboard');
        Route::post('/logout', [EmployeeAuthController::class, 'logout'])->name('logout');
    });
});

Route::prefix('employee')->group(function () {
    Route::post('/register', [EmployeeAuthController::class, 'register'])->name('api/employee/register');
    Route::post('/login', [EmployeeAuthController::class, 'login'])->name('api/employee/login');
    Route::get('/me', [EmployeeAuthController::class, 'me'])->middleware('auth:sanctum')->name('api/employee/me');
    Route::get('/dashboard', [EmployeeAuthController::class, 'dashboard'])->middleware('auth:sanctum')->name('api/employee/dashboard');
    Route::post('/logout', [EmployeeAuthController::class, 'logout'])->middleware('auth:sanctum')->name('api/employee/logout');
});
