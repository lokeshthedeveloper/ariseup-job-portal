<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Master\CategoryController;
use App\Http\Controllers\Api\Master\CityController;
use App\Http\Controllers\Api\Master\CountryController;
use App\Http\Controllers\Api\Master\CourseController;
use App\Http\Controllers\Api\Master\DepartmentController;
use App\Http\Controllers\Api\Master\DepartmentRoleController;
use App\Http\Controllers\Api\Master\DistrictController;
use App\Http\Controllers\Api\Master\EducationController;
use App\Http\Controllers\Api\Master\IndustryController;
use App\Http\Controllers\Api\Master\JobRoleController;
use App\Http\Controllers\Api\Master\JobTitleController;
use App\Http\Controllers\Api\Master\LanguageController;
use App\Http\Controllers\Api\Master\NoticePeriodController;
use App\Http\Controllers\Api\Master\SkillCategoryController;
use App\Http\Controllers\Api\Master\SkillController;
use App\Http\Controllers\Api\Master\SpecializationController;
use App\Http\Controllers\Api\Master\StateController;
use App\Http\Controllers\Api\Master\UniversityController;

/*
|--------------------------------------------------------------------------
| Master Data API Routes
|--------------------------------------------------------------------------
| Read endpoints (index, active, show, filter) are public for dropdowns.
| Write endpoints (store, update, toggle-status, destroy) require auth:sanctum.
*/

$registerMaster = function (string $prefix, string $controller, array $extraPublic = []): void {
    Route::prefix($prefix)->group(function () use ($controller, $extraPublic) {
        Route::get('/', [$controller, 'index']);
        Route::get('/active', [$controller, 'active']);
        foreach ($extraPublic as $uri => $method) {
            Route::get($uri, [$controller, $method]);
        }
        Route::get('/{id}', [$controller, 'show']);

        Route::middleware('auth:sanctum')->group(function () use ($controller) {
            Route::post('/', [$controller, 'store']);
            Route::put('/{id}', [$controller, 'update']);
            Route::patch('/{id}/toggle-status', [$controller, 'toggleStatus']);
            Route::delete('/{id}', [$controller, 'destroy']);
        });
    });
};

$registerMaster('skill-categories', SkillCategoryController::class);
$registerMaster('skills', SkillController::class, ['/category/{categoryId}' => 'getByCategory']);
$registerMaster('universities', UniversityController::class);
$registerMaster('educations', EducationController::class);
$registerMaster('courses', CourseController::class, ['/education/{educationId}' => 'getByEducation']);
$registerMaster('specializations', SpecializationController::class, ['/course/{courseId}' => 'getByCourse']);
$registerMaster('industries', IndustryController::class);
$registerMaster('job-titles', JobTitleController::class, ['/industry/{industryId}' => 'getByIndustry']);
$registerMaster('departments', DepartmentController::class);
$registerMaster('department-roles', DepartmentRoleController::class);
$registerMaster('job-roles', JobRoleController::class, ['/category/{categoryId}' => 'getByCategory']);
$registerMaster('countries', CountryController::class);
$registerMaster('states', StateController::class, ['/country/{countryId}' => 'getByCountry']);
$registerMaster('districts', DistrictController::class, ['/state/{stateId}' => 'getByState']);
$registerMaster('cities', CityController::class, ['/district/{districtId}' => 'getByDistrict', '/state/{stateId}' => 'getByState', '/country/{countryId}' => 'getByCountry']);
$registerMaster('languages', LanguageController::class);
$registerMaster('notice-periods', NoticePeriodController::class);
$registerMaster('categories', CategoryController::class);
