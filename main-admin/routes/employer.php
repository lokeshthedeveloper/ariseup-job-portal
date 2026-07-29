<?php

use App\Http\Controllers\Api\Employer\AuthController;
use App\Http\Controllers\Api\Employer\DashboardController as EmployerDashboardController;
use App\Http\Controllers\Api\Employee\AuthController as EmployeeAuthController;
use App\Http\Controllers\Api\Employee\DashboardController as EmployeeDashboardController;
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
        Route::get('/dashboard', EmployeeDashboardController::class)->name('dashboard');
        Route::post('/logout', [EmployeeAuthController::class, 'logout'])->name('logout');
    });
});

Route::prefix('employee')->group(function () {
    Route::post('/register', [EmployeeAuthController::class, 'register'])->name('api/employee/register');
    Route::post('/login', [EmployeeAuthController::class, 'login'])->name('api/employee/login');
    Route::get('/me', [EmployeeAuthController::class, 'me'])->middleware('auth:sanctum')->name('api/employee/me');
    Route::get('/dashboard', EmployeeDashboardController::class)->middleware('auth:sanctum')->name('api/employee/dashboard');
    Route::post('/logout', [EmployeeAuthController::class, 'logout'])->middleware('auth:sanctum')->name('api/employee/logout');
});

Route::prefix('employer')->name('api.employer.')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/login', [AuthController::class, 'login'])->name('login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me'])->name('me');
        Route::get('/dashboard', EmployerDashboardController::class)->name('dashboard');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });
});

Route::prefix('employer')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->name('api/employer/register');
    Route::post('/login', [AuthController::class, 'login'])->name('api/employer/login');
    Route::get('/me', [AuthController::class, 'me'])->middleware('auth:sanctum')->name('api/employer/me');
    Route::get('/dashboard', EmployerDashboardController::class)->middleware('auth:sanctum')->name('api/employer/dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum')->name('api/employer/logout');
});

