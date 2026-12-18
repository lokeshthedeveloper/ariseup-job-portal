<?php

namespace App\Http\Controllers\Api\Company;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Domain;
use App\Services\ThemeConfigBuilderService;
use App\Support\CompanyResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ConfigController extends Controller
{
    public function __construct(
        private readonly CompanyResolver $companyResolver,
        private readonly ThemeConfigBuilderService $configBuilder,
    ) {}

    /**
     * Get theme configuration for a company based on hostname/subdomain.
     */
    public function getConfig(Request $request): JsonResponse
    {
        $request->validate([
            'hostname' => 'required|string',
            'theme' => 'nullable|string|max:80',
        ]);

        $effectiveHostname = $this->companyResolver->resolveHostnameForRequest($request, $request->input('hostname'));
        $resolved = $this->companyResolver->resolveDetailedByHostname($effectiveHostname);

        if ($resolved['status'] === 'not_found') {
            return response()->json([
                'success' => false,
                'error_code' => 'PORTAL_NOT_FOUND',
                'message' => 'Company not found or inactive',
                'data' => null,
            ], 404);
        }

        if ($resolved['status'] !== 'active') {
            $messages = [
                'pending' => 'This portal is pending administrator approval.',
                'rejected' => 'This portal registration was not approved.',
                'suspended' => 'This portal is currently suspended or inactive.',
                'domain_pending' => 'This domain is awaiting DNS verification.',
                'subdomain_disabled' => 'Subdomain access is currently disabled for this company.',
                'custom_domain_disabled' => 'Custom domain access is not enabled on this company subscription.',
            ];

            return response()->json([
                'success' => false,
                'error_code' => 'PORTAL_'.strtoupper($resolved['status']),
                'message' => $messages[$resolved['status']] ?? 'Company not found or inactive',
                'data' => null,
            ], 403);
        }

        /** @var Company $company */
        $company = $resolved['company'];
        $cleanHost = CompanyResolver::stripLeadingWww((string) Domain::normalizeHost($effectiveHostname));
        $cacheKey = "theme_config:company:{$company->id}:{$cleanHost}";

        $config = null;
        $requestedTheme = $request->input('theme');
        if (
            is_string($requestedTheme)
            && trim($requestedTheme) !== ''
            && app()->environment(['local', 'development', 'testing'])
        ) {
            $overrideTheme = $this->configBuilder->resolveActiveThemeBySlug($requestedTheme);
            if ($overrideTheme) {
                $config = $this->configBuilder->buildForThemeOverride($company, $overrideTheme);
            }
        }

        if (! $config) {
            $config = Cache::remember($cacheKey, now()->addHours(12), function () use ($company) {
                return $this->configBuilder->buildForCompany($company);
            });
        }

        if (! $config) {
            return response()->json([
                'success' => false,
                'error_code' => 'CONFIG_LOAD_FAILED',
                'message' => 'Failed to load theme configuration',
                'data' => null,
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Theme configuration retrieved successfully',
            'data' => $config,
        ]);
    }

    /**
     * Return a temporary tenant-scoped draft configuration for Company Dashboard live preview.
     */
    public function previewConfig(string $token): JsonResponse
    {
        $cleanToken = preg_replace('/[^A-Za-z0-9_-]/', '', $token) ?: '';
        if ($cleanToken === '') {
            return response()->json([
                'success' => false,
                'error_code' => 'PREVIEW_NOT_FOUND',
                'message' => 'Invalid theme preview token.',
                'data' => null,
            ], 404);
        }

        $cached = Cache::get("theme_preview:{$cleanToken}");
        if (! is_array($cached) || empty($cached['company_id'])) {
            return response()->json([
                'success' => false,
                'error_code' => 'PREVIEW_EXPIRED',
                'message' => 'Theme preview session expired. Refresh from Company Dashboard.',
                'data' => null,
            ], 404);
        }

        $company = Company::find((int) $cached['company_id']);
        if (! $company) {
            return response()->json([
                'success' => false,
                'error_code' => 'PORTAL_NOT_FOUND',
                'message' => 'Company not found.',
                'data' => null,
            ], 404);
        }

        $draft = isset($cached['draft']) && is_array($cached['draft']) ? $cached['draft'] : [];
        $config = $this->configBuilder->buildForCompany($company, $draft);

        if (! $config) {
            return response()->json([
                'success' => false,
                'error_code' => 'CONFIG_LOAD_FAILED',
                'message' => 'Failed to build preview configuration.',
                'data' => null,
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Theme preview configuration retrieved successfully',
            'data' => $config,
        ]);
    }

    /**
     * Clear theme configuration cache for a company.
     */
    public function clearCache(Request $request): JsonResponse
    {
        if (! $this->canClearCache($request)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized cache invalidation request.',
            ], 403);
        }

        $request->validate([
            'hostname' => 'required|string',
            'theme' => 'nullable|string|max:80',
        ]);

        $effectiveHostname = $this->companyResolver->resolveHostnameForRequest($request, $request->input('hostname'));
        $resolved = $this->companyResolver->resolveDetailedByHostname($effectiveHostname);
        if ($resolved['company']) {
            $this->companyResolver->clearCacheForCompany($resolved['company'], [$effectiveHostname]);
        } else {
            $normalized = Domain::normalizeHost($effectiveHostname);
            if ($normalized) {
                $clean = CompanyResolver::stripLeadingWww($normalized);
                Cache::forget("tenant:host_map:{$clean}");
                Cache::forget("theme_config:{$clean}");
                if (! empty($resolved['company']?->id)) {
                    Cache::forget("theme_config:company:{$resolved['company']->id}:{$clean}");
                }
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Cache cleared successfully',
        ]);
    }

    private function canClearCache(Request $request): bool
    {
        if (app()->environment('testing')) {
            return true;
        }

        $configuredSecret = (string) config('app.internal_proxy_secret', '');
        $providedSecret = (string) $request->header('X-Internal-Proxy-Secret', '');
        if ($configuredSecret !== '' && $providedSecret !== '' && hash_equals($configuredSecret, $providedSecret)) {
            return true;
        }

        return (bool) (
            $request->user('company')
            || $request->user('company_user')
            || $request->user('admin')
        );
    }
}
