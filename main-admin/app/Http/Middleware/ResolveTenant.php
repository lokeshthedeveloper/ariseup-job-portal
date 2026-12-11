<?php

namespace App\Http\Middleware;

use App\Support\CompanyResolver;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function __construct(
        private readonly CompanyResolver $companyResolver,
        private readonly TenantContext $tenantContext
    ) {
    }

    /**
     * Resolve the active tenant into TenantContext.
     * Pass `:required` to enforce an active approved tenant on the request.
     */
    public function handle(Request $request, Closure $next, string $mode = 'optional'): Response
    {
        $resolved = $this->companyResolver->resolveDetailedFromRequest($request);
        $this->tenantContext->setTenant(
            $resolved['status'] === 'active' ? $resolved['company'] : null,
            $resolved['domain'],
            $resolved['status']
        );

        if ($mode === 'required' && $resolved['status'] !== 'active') {
            if (in_array($resolved['status'], ['pending', 'rejected', 'suspended', 'domain_pending', 'subdomain_disabled', 'custom_domain_disabled'], true)) {
                $messages = [
                    'pending' => 'This company portal is pending administrator approval.',
                    'rejected' => 'This company portal registration was not approved.',
                    'suspended' => 'This company portal is currently suspended or inactive.',
                    'domain_pending' => 'This portal domain is awaiting DNS verification.',
                    'subdomain_disabled' => 'Subdomain access is currently disabled for this company.',
                    'custom_domain_disabled' => 'Custom domain access is not enabled on this company subscription.',
                ];

                return response()->json([
                    'success' => false,
                    'error_code' => 'PORTAL_' . strtoupper($resolved['status']),
                    'message' => $messages[$resolved['status']],
                    'data' => null,
                ], 403);
            }

            return response()->json([
                'success' => false,
                'error_code' => 'PORTAL_NOT_FOUND',
                'message' => 'Company not found for this domain.',
                'data' => null,
            ], 404);
        }

        return $next($request);
    }
}
