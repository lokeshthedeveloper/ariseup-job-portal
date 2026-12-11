<?php

namespace App\Providers;

use App\Models\PersonalAccessToken;
use App\Services\CompanyPortalContext;
use App\Services\FeatureAuthorizationService;
use App\Support\TenantContext;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(TenantContext::class, fn () => new TenantContext());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        Blade::if('canFeature', function (string $permissionKey) {
            $authService = app(FeatureAuthorizationService::class);

            if (request()->is('admin') || request()->is('admin/*')) {
                return $authService->actorCan(Auth::guard('admin')->user(), $permissionKey, null);
            }

            if (request()->is('company') || request()->is('company/*')) {
                $actor = CompanyPortalContext::user();
                $company = CompanyPortalContext::company();
                return $authService->actorCan($actor, $permissionKey, $company?->id);
            }

            if (Auth::guard('admin')->check()) {
                return $authService->actorCan(Auth::guard('admin')->user(), $permissionKey, null);
            }

            $actor = CompanyPortalContext::user();
            $company = CompanyPortalContext::company();

            return $authService->actorCan($actor, $permissionKey, $company?->id);
        });
    }
}
