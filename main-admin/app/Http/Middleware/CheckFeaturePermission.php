<?php

namespace App\Http\Middleware;

use App\Services\CompanyPortalContext;
use App\Services\FeatureAuthorizationService;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckFeaturePermission
{
    public function __construct(
        private readonly FeatureAuthorizationService $authService,
        private readonly TenantContext $tenantContext,
    ) {}

    public function handle(Request $request, Closure $next, string $permissionKey, ?string $guardHint = null): Response
    {
        [$actor, $companyId] = $this->resolveActorAndCompany($request, $guardHint);

        if (! $actor) {
            return $this->deny($request, 401, 'Authentication required.');
        }

        if (! $this->authService->actorCan($actor, $permissionKey, $companyId)) {
            return $this->deny($request, 403, 'You do not have permission for this feature/action.');
        }

        return $next($request);
    }

    private function resolveActorAndCompany(Request $request, ?string $guardHint): array
    {
        $tenantCompanyId = $this->tenantContext->id();

        if ($guardHint === 'admin' || ($guardHint === null && Auth::guard('admin')->check())) {
            return [Auth::guard('admin')->user(), null];
        }

        if ($guardHint === 'company' || ($guardHint === null && (Auth::guard('company')->check() || Auth::guard('company_user')->check()))) {
            $actor = CompanyPortalContext::user();
            $company = CompanyPortalContext::company();

            return [$actor, $company?->id];
        }

        if ($guardHint === 'sanctum' && $request->user('sanctum')) {
            $actor = $request->user('sanctum');

            return [$actor, $tenantCompanyId ?? ($actor->company_id ?? null)];
        }

        if ($request->user()) {
            $actor = $request->user();

            return [$actor, $tenantCompanyId ?? ($actor->company_id ?? null)];
        }

        return [null, $tenantCompanyId];
    }

    private function deny(Request $request, int $status, string $message): Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => false,
                'error_code' => $status === 401 ? 'UNAUTHENTICATED' : 'FEATURE_FORBIDDEN',
                'message' => $message,
            ], $status);
        }

        abort($status, $message);
    }
}
