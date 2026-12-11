<?php

namespace App\Http\Controllers\Api\Company;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Domain;
use App\Models\TenantPage;
use App\Services\FeatureAuthorizationService;
use App\Support\CompanyResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ConfigController extends Controller
{
    public function __construct(private readonly CompanyResolver $companyResolver)
    {
    }

    /**
     * Get theme configuration for a company based on hostname/subdomain.
     */
    public function getConfig(Request $request): JsonResponse
    {
        $request->validate([
            'hostname' => 'required|string',
        ]);

        $resolved = $this->companyResolver->resolveDetailedByHostname($request->input('hostname'));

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
                'error_code' => 'PORTAL_' . strtoupper($resolved['status']),
                'message' => $messages[$resolved['status']] ?? 'Company not found or inactive',
                'data' => null,
            ], 403);
        }

        /** @var Company $company */
        $company = $resolved['company'];
        $cleanHost = str_replace('www.', '', (string) Domain::normalizeHost($request->input('hostname')));
        $cacheKey = "theme_config:{$cleanHost}";

        $config = Cache::remember($cacheKey, now()->addHours(12), function () use ($company) {
            return $this->fetchThemeConfig($company);
        });

        if (!$config) {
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
     * Clear theme configuration cache for a company.
     */
    public function clearCache(Request $request): JsonResponse
    {
        $request->validate([
            'hostname' => 'required|string',
        ]);

        $resolved = $this->companyResolver->resolveDetailedByHostname($request->input('hostname'));
        if ($resolved['company']) {
            $this->companyResolver->clearCacheForCompany($resolved['company'], [$request->input('hostname')]);
        } else {
            $normalized = Domain::normalizeHost($request->input('hostname'));
            if ($normalized) {
                $clean = str_replace('www.', '', $normalized);
                Cache::forget("tenant:host_map:{$clean}");
                Cache::forget("theme_config:{$clean}");
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Cache cleared successfully',
        ]);
    }

    private function fetchThemeConfig(Company $company): ?array
    {
        try {
            $components = [];
            $selectedComponentsData = DB::table('company_selected_components')
                ->where('company_id', $company->id)
                ->join('components', 'company_selected_components.component_id', '=', 'components.id')
                ->leftJoin('themes', 'company_selected_components.theme_id', '=', 'themes.id')
                ->where('components.status', true)
                ->select(
                    'components.slug as component_slug',
                    'company_selected_components.component_path as component_path',
                    'company_selected_components.settings as settings'
                )
                ->get();

            foreach ($selectedComponentsData as $component) {
                $components[$component->component_slug] = [
                    'slug' => $component->component_slug,
                    'component_path' => $component->component_path,
                    'settings' => $component->settings ? json_decode($component->settings, true) : null,
                ];
            }

            $selectedThemeData = DB::table('company_selected_themes')
                ->where('company_id', $company->id)
                ->join('themes', 'company_selected_themes.theme_id', '=', 'themes.id')
                ->where('themes.status', true)
                ->select('themes.id', 'themes.name', 'themes.slug')
                ->first();

            $settings = $company->tenantSetting;
            $portalMode = $company->portal_mode ?? Company::PORTAL_MODE_CORPORATE;
            $isCorporateOnly = $portalMode === Company::PORTAL_MODE_CORPORATE;
            $faviconUrl = $settings?->favicon_path
                ? (str_starts_with($settings->favicon_path, 'http') ? $settings->favicon_path : asset('storage/' . ltrim($settings->favicon_path, '/')))
                : null;

            $navPages = TenantPage::query()
                ->where('company_id', $company->id)
                ->published()
                ->where(function ($q) {
                    $q->where('show_in_header', true)->orWhere('show_in_footer', true);
                })
                ->orderBy('sort_order')
                ->orderBy('title')
                ->get(['title', 'slug', 'show_in_header', 'show_in_footer'])
                ->toArray();

            return [
                'company' => [
                    'id' => $company->id,
                    'name' => $company->name,
                    'logo' => $company->logo,
                    'logo_url' => $company->logo_url,
                    'company_email' => $company->company_email,
                    'website' => $company->website,
                    'subdomain' => $company->subdomain,
                    'primary_color' => $company->primary_color ?? '#2563eb',
                    'secondary_color' => $company->secondary_color ?? '#4f46e5',
                    'portal_mode' => $portalMode,
                    'identity_mode' => $company->identity_mode ?? Company::IDENTITY_MODE_NETWORK,
                    'allow_multiple_profiles_per_contact' => (bool) $company->allow_multiple_profiles_per_contact,
                    'require_candidate_approval' => (bool) $company->require_candidate_approval,
                    'social_media_links' => $company->social_media_links,
                ],
                'tenant_settings' => [
                    'favicon_path' => $faviconUrl,
                    'font_family' => $settings?->font_family ?? 'Plus Jakarta Sans',
                    'layout_structure' => $settings?->layout_structure ?? 'default',
                    'default_locale' => $isCorporateOnly ? 'en' : ($settings?->default_locale ?? 'en'),
                    'supported_locales' => $isCorporateOnly ? ['en'] : ($settings?->supported_locales ?? ['en', 'hi']),
                    'header_config' => $settings?->header_config,
                    'footer_config' => $settings?->footer_config,
                    'registration_form_config' => $settings?->registration_form_config,
                    'theme_page_mappings' => $settings?->theme_page_mappings,
                    'nav_pages' => $navPages,
                ],
                'theme' => $selectedThemeData ? [
                    'id' => $selectedThemeData->id,
                    'name' => $selectedThemeData->name,
                    'slug' => $selectedThemeData->slug,
                ] : [
                    'id' => 0,
                    'name' => 'Default Theme',
                    'slug' => 'default-theme',
                ],
                'enabled_features' => app(FeatureAuthorizationService::class)->getEnabledFeatureKeysForCompany($company->id),
                'components' => $components,
                'cached_at' => now()->toIso8601String(),
            ];
        } catch (\Exception $e) {
            Log::error("Error fetching theme config for company {$company->id}: " . $e->getMessage());
            return null;
        }
    }
}
