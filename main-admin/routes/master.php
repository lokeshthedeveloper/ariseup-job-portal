<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Master\SkillCategoryController;
use App\Http\Controllers\Api\Master\SkillController;
use App\Http\Controllers\Api\Master\UniversityController;
use App\Http\Controllers\Api\Master\EducationController;
use App\Http\Controllers\Api\Master\CourseController;
use App\Http\Controllers\Api\Master\SpecializationController;
use App\Http\Controllers\Api\Master\IndustryController;
use App\Http\Controllers\Api\Master\JobTitleController;
use App\Http\Controllers\Api\Master\DepartmentController;
use App\Http\Controllers\Api\Master\DepartmentRoleController;
use App\Http\Controllers\Api\Master\JobRoleController;
use App\Http\Controllers\Api\Master\CountryController;
use App\Http\Controllers\Api\Master\StateController;
use App\Http\Controllers\Api\Master\CityController;

/*
|--------------------------------------------------------------------------
| Skill Category Routes
|--------------------------------------------------------------------------
*/
Route::prefix('skill-categories')->group(function () {
    // Public routes
    Route::get('/', [SkillCategoryController::class, 'index']);
    Route::get('/active', [SkillCategoryController::class, 'active']);
    Route::get('/{id}', [SkillCategoryController::class, 'show']);

    // Protected routes (add authentication middleware if needed)
    // Route::middleware('auth:sanctum')->group(function () {
    Route::post('/', [SkillCategoryController::class, 'store']);
    Route::put('/{id}', [SkillCategoryController::class, 'update']);
    Route::patch('/{id}/toggle-status', [SkillCategoryController::class, 'toggleStatus']);
    Route::delete('/{id}', [SkillCategoryController::class, 'destroy']);
    // });
});

/*
|--------------------------------------------------------------------------
| Skill Routes
|--------------------------------------------------------------------------
*/
Route::prefix('skills')->group(function () {
    // Public routes
    Route::get('/', [SkillController::class, 'index']);
    Route::get('/active', [SkillController::class, 'active']);
    Route::get('/{id}', [SkillController::class, 'show']);
    Route::get('/category/{categoryId}', [SkillController::class, 'getByCategory']);

    // Protected routes (add authentication middleware if needed)
    // Route::middleware('auth:sanctum')->group(function () {
    Route::post('/', [SkillController::class, 'store']);
    Route::put('/{id}', [SkillController::class, 'update']);
    Route::patch('/{id}/toggle-status', [SkillController::class, 'toggleStatus']);
    Route::delete('/{id}', [SkillController::class, 'destroy']);
    // });
});

/*
|--------------------------------------------------------------------------
| University Routes
|--------------------------------------------------------------------------
*/
Route::prefix('universities')->group(function () {
    // Public routes
    Route::get('/', [UniversityController::class, 'index']);
    Route::get('/active', [UniversityController::class, 'active']);
    Route::get('/{id}', [UniversityController::class, 'show']);

    // Protected routes (add authentication middleware if needed)
    // Route::middleware('auth:sanctum')->group(function () {
    Route::post('/', [UniversityController::class, 'store']);
    Route::put('/{id}', [UniversityController::class, 'update']);
    Route::patch('/{id}/toggle-status', [UniversityController::class, 'toggleStatus']);
    Route::delete('/{id}', [UniversityController::class, 'destroy']);
    // });
});

/*
|--------------------------------------------------------------------------
| Education Routes
|--------------------------------------------------------------------------
*/
Route::prefix('educations')->group(function () {
    Route::get('/', [EducationController::class, 'index']);
    Route::get('/active', [EducationController::class, 'active']);
    Route::get('/{id}', [EducationController::class, 'show']);
    Route::post('/', [EducationController::class, 'store']);
    Route::put('/{id}', [EducationController::class, 'update']);
    Route::patch('/{id}/toggle-status', [EducationController::class, 'toggleStatus']);
    Route::delete('/{id}', [EducationController::class, 'destroy']);
});

/*
|--------------------------------------------------------------------------
| Course Routes
|--------------------------------------------------------------------------
*/
Route::prefix('courses')->group(function () {
    Route::get('/', [CourseController::class, 'index']);
    Route::get('/active', [CourseController::class, 'active']);
    Route::get('/{id}', [CourseController::class, 'show']);
    Route::get('/education/{educationId}', [CourseController::class, 'getByEducation']);
    Route::post('/', [CourseController::class, 'store']);
    Route::put('/{id}', [CourseController::class, 'update']);
    Route::patch('/{id}/toggle-status', [CourseController::class, 'toggleStatus']);
    Route::delete('/{id}', [CourseController::class, 'destroy']);
});

/*
|--------------------------------------------------------------------------
| Specialization Routes
|--------------------------------------------------------------------------
*/
Route::prefix('specializations')->group(function () {
    Route::get('/', [SpecializationController::class, 'index']);
    Route::get('/active', [SpecializationController::class, 'active']);
    Route::get('/{id}', [SpecializationController::class, 'show']);
    Route::get('/course/{courseId}', [SpecializationController::class, 'getByCourse']);
    Route::post('/', [SpecializationController::class, 'store']);
    Route::put('/{id}', [SpecializationController::class, 'update']);
    Route::patch('/{id}/toggle-status', [SpecializationController::class, 'toggleStatus']);
    Route::delete('/{id}', [SpecializationController::class, 'destroy']);
});

/*
|--------------------------------------------------------------------------
| Industry Routes
|--------------------------------------------------------------------------
*/
Route::prefix('industries')->group(function () {
    Route::get('/', [IndustryController::class, 'index']);
    Route::get('/active', [IndustryController::class, 'active']);
    Route::get('/{id}', [IndustryController::class, 'show']);
    Route::post('/', [IndustryController::class, 'store']);
    Route::put('/{id}', [IndustryController::class, 'update']);
    Route::patch('/{id}/toggle-status', [IndustryController::class, 'toggleStatus']);
    Route::delete('/{id}', [IndustryController::class, 'destroy']);
});

/*
|--------------------------------------------------------------------------
| Job Title Routes
|--------------------------------------------------------------------------
*/
Route::prefix('job-titles')->group(function () {
    Route::get('/', [JobTitleController::class, 'index']);
    Route::get('/active', [JobTitleController::class, 'active']);
    Route::get('/{id}', [JobTitleController::class, 'show']);
    Route::get('/industry/{industryId}', [JobTitleController::class, 'getByIndustry']);
    Route::post('/', [JobTitleController::class, 'store']);
    Route::put('/{id}', [JobTitleController::class, 'update']);
    Route::patch('/{id}/toggle-status', [JobTitleController::class, 'toggleStatus']);
    Route::delete('/{id}', [JobTitleController::class, 'destroy']);
});

/*
|--------------------------------------------------------------------------
| Department Routes
|--------------------------------------------------------------------------
*/
Route::prefix('departments')->group(function () {
    Route::get('/', [DepartmentController::class, 'index']);
    Route::get('/active', [DepartmentController::class, 'active']);
    Route::get('/{id}', [DepartmentController::class, 'show']);
    Route::post('/', [DepartmentController::class, 'store']);
    Route::put('/{id}', [DepartmentController::class, 'update']);
    Route::patch('/{id}/toggle-status', [DepartmentController::class, 'toggleStatus']);
    Route::delete('/{id}', [DepartmentController::class, 'destroy']);
});

/*
|--------------------------------------------------------------------------
| Department Role Routes
|--------------------------------------------------------------------------
*/
Route::prefix('department-roles')->group(function () {
    Route::get('/', [DepartmentRoleController::class, 'index']);
    Route::get('/active', [DepartmentRoleController::class, 'active']);
    Route::get('/{id}', [DepartmentRoleController::class, 'show']);
    Route::post('/', [DepartmentRoleController::class, 'store']);
    Route::put('/{id}', [DepartmentRoleController::class, 'update']);
    Route::patch('/{id}/toggle-status', [DepartmentRoleController::class, 'toggleStatus']);
    Route::delete('/{id}', [DepartmentRoleController::class, 'destroy']);
});

/*
|--------------------------------------------------------------------------
| Job Role Routes
|--------------------------------------------------------------------------
*/
Route::prefix('job-roles')->group(function () {
    Route::get('/', [JobRoleController::class, 'index']);
    Route::get('/active', [JobRoleController::class, 'active']);
    Route::get('/{id}', [JobRoleController::class, 'show']);
    Route::get('/category/{categoryId}', [JobRoleController::class, 'getByCategory']);
    Route::post('/', [JobRoleController::class, 'store']);
    Route::put('/{id}', [JobRoleController::class, 'update']);
    Route::patch('/{id}/toggle-status', [JobRoleController::class, 'toggleStatus']);
    Route::delete('/{id}', [JobRoleController::class, 'destroy']);
});

/*
|--------------------------------------------------------------------------
| Country Routes
|--------------------------------------------------------------------------
*/
Route::prefix('countries')->group(function () {
    Route::get('/', [CountryController::class, 'index']);
    Route::get('/active', [CountryController::class, 'active']);
    Route::get('/{id}', [CountryController::class, 'show']);
    Route::post('/', [CountryController::class, 'store']);
    Route::put('/{id}', [CountryController::class, 'update']);
    Route::patch('/{id}/toggle-status', [CountryController::class, 'toggleStatus']);
    Route::delete('/{id}', [CountryController::class, 'destroy']);
});

/*
|--------------------------------------------------------------------------
| State Routes
|--------------------------------------------------------------------------
*/
Route::prefix('states')->group(function () {
    Route::get('/', [StateController::class, 'index']);
    Route::get('/active', [StateController::class, 'active']);
    Route::get('/{id}', [StateController::class, 'show']);
    Route::get('/country/{countryId}', [StateController::class, 'getByCountry']);
    Route::post('/', [StateController::class, 'store']);
    Route::put('/{id}', [StateController::class, 'update']);
    Route::patch('/{id}/toggle-status', [StateController::class, 'toggleStatus']);
    Route::delete('/{id}', [StateController::class, 'destroy']);
});

/*
|--------------------------------------------------------------------------
| City Routes
|--------------------------------------------------------------------------
*/
Route::prefix('cities')->group(function () {
    Route::get('/', [CityController::class, 'index']);
    Route::get('/active', [CityController::class, 'active']);
    Route::get('/{id}', [CityController::class, 'show']);
    Route::get('/state/{stateId}', [CityController::class, 'getByState']);
    Route::get('/country/{countryId}', [CityController::class, 'getByCountry']);
    Route::post('/', [CityController::class, 'store']);
    Route::put('/{id}', [CityController::class, 'update']);
    Route::patch('/{id}/toggle-status', [CityController::class, 'toggleStatus']);
    Route::delete('/{id}', [CityController::class, 'destroy']);
});
