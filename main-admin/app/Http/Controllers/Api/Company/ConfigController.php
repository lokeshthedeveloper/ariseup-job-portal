<?php

namespace App\Http\Controllers\Api\Company;

use App\Http\Controllers\Controller;
use App\Support\CompanyResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ConfigController extends Controller
{
    public function __construct(private readonly CompanyResolver $companyResolver)
    {
    }

    /**
     * Get theme configuration for a company based on hostname/subdomain
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getConfig(Request $request)
    {
        $request->validate([
            'hostname' => 'required|string',
        ]);

        $hostname = $request->input('hostname');

        // Remove protocol and trailing slash if present
        $hostname = rtrim($hostname, '/');
        $hostname = parse_url($hostname, PHP_URL_HOST) ?: $hostname;

        // Try to get from Redis cache first
        $cacheKey = "theme_config:{$hostname}";

        // $config = Cache::remember($cacheKey, now()->addHours(24), function () use ($hostname) {
        //     return $this->fetchThemeConfig($hostname);
        // });

        $config = $this->fetchThemeConfig($hostname);

        if (!$config) {
            return response()->json([
                'success' => false,
                'message' => 'Company not found or inactive',
                'data' => null
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Theme configuration retrieved successfully',
            'data' => $config
        ]);
    }

    /**
     * Clear theme configuration cache for a company
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function clearCache(Request $request)
    {
        $request->validate([
            'hostname' => 'required|string',
        ]);

        $hostname = $request->input('hostname');

        // Remove protocol and trailing slash if present
        $hostname = rtrim($hostname, '/');
        $hostname = parse_url($hostname, PHP_URL_HOST) ?: $hostname;

        $cacheKey = "theme_config:{$hostname}";
        Cache::forget($cacheKey);

        return response()->json([
            'success' => true,
            'message' => 'Cache cleared successfully'
        ]);
    }

    /**
     * Fetch theme configuration from database
     * 
     * @param string $hostname
     * @return array|null
     */
    private function fetchThemeConfig(string $hostname)
    {
        try {
            $company = $this->companyResolver
                ->resolveByHostname($hostname);

            if (!$company) {
                Log::warning("Company not found for hostname: {$hostname}");
                return null;
            }

            // Get selected components with their path information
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

            // Get the main selected theme
            $selectedThemeData = DB::table('company_selected_themes')
                ->where('company_id', $company->id)
                ->join('themes', 'company_selected_themes.theme_id', '=', 'themes.id')
                ->where('themes.status', true)
                ->select('themes.id', 'themes.name', 'themes.slug')
                ->first();

            return [
                'company' => [
                    'id' => $company->id,
                    'name' => $company->name,
                    'logo' => $company->logo,
                    'website' => $company->website,
                    'subdomain' => $company->subdomain,
                    'primary_color' => $company->primary_color ?? '#2563eb',
                    'secondary_color' => $company->secondary_color ?? '#4f46e5',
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
                'components' => $components,
                'cached_at' => now()->toIso8601String(),
            ];
        } catch (\Exception $e) {
            Log::error("Error fetching theme config for {$hostname}: " . $e->getMessage());
            return null;
        }
    }
}
