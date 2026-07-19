<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Theme;
use App\Models\Component;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CompanyThemeController extends Controller
{
    /**
     * Display theme selection page
     */
    public function index()
    {
        /** @var \App\Models\Company $company */
        $company = Auth::guard('company')->user();

        if (!$company) {
            return redirect()->route('company.dashboard')
                ->with('error', 'Company profile not found.');
        }

        // Get all active themes
        $themes = Theme::where('status', true)->get();
        
        // Get all active components
        $components = Component::where('status', true)->get();

        // Get company's current theme selection
        $selectedTheme = DB::table('company_selected_themes')
            ->where('company_id', $company->id)
            ->value('theme_id');

        // Get company's current component selections
        $selectedComponents = DB::table('company_selected_components')
            ->where('company_id', $company->id)
            ->get(['component_id', 'theme_id'])
            ->keyBy('component_id')
            ->map(function ($item) {
                return $item->theme_id;
            })
            ->toArray();

        // Get company's current component settings
        $componentSettings = DB::table('company_selected_components')
            ->where('company_id', $company->id)
            ->get(['component_id', 'settings'])
            ->keyBy('component_id')
            ->map(function ($item) {
                return $item->settings ? json_decode($item->settings, true) : null;
            })
            ->toArray();

        return view('company.theme.index', compact('themes', 'components', 'selectedTheme', 'selectedComponents', 'componentSettings', 'company'));
    }

    /**
     * Update company theme and component selections
     */
    public function update(Request $request)
    {
        /** @var \App\Models\Company $company */
        $company = Auth::guard('company')->user();

        if (!$company) {
            return redirect()->route('company.dashboard')
                ->with('error', 'Company profile not found.');
        }

        $validated = $request->validate([
            'primary_color' => 'nullable|string|max:20',
            'secondary_color' => 'nullable|string|max:20',
            'components' => 'nullable|array',
            'components.*' => 'nullable', // theme IDs or null
            'component_settings' => 'nullable|array',
        ]);

        DB::beginTransaction();
        try {
            // Update company colors
            $company->primary_color = $validated['primary_color'] ?? null;
            $company->secondary_color = $validated['secondary_color'] ?? null;
            $company->save();

            // Update component selections
            DB::table('company_selected_components')
                ->where('company_id', $company->id)
                ->delete();

            $componentsInput = $validated['components'] ?? [];
            $settingsInput = $validated['component_settings'] ?? [];

            $allComponentIds = array_unique(array_merge(
                array_keys($componentsInput),
                array_keys($settingsInput)
            ));

            if (!empty($allComponentIds)) {
                $activeComponents = Component::whereIn('id', $allComponentIds)->where('status', true)->get()->keyBy('id');
                $themeIds = array_filter(array_values($componentsInput));
                $themes = !empty($themeIds) ? Theme::whereIn('id', $themeIds)->get()->keyBy('id') : collect();

                $componentData = [];

                foreach ($allComponentIds as $componentId) {
                    $component = $activeComponents->get($componentId);
                    if (!$component) {
                        continue;
                    }

                    $componentThemeId = $componentsInput[$componentId] ?? null;
                    $theme = $componentThemeId ? $themes->get($componentThemeId) : null;
                    $componentPath = $theme ? "{$theme->slug}.components.{$component->slug}" : "default-theme.components.{$component->slug}";
                    $settingsJson = isset($settingsInput[$componentId]) ? json_encode($settingsInput[$componentId]) : null;

                    $componentData[] = [
                        'company_id' => $company->id,
                        'component_id' => $componentId,
                        'theme_id' => $componentThemeId,
                        'component_path' => $componentPath,
                        'settings' => $settingsJson,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                if (!empty($componentData)) {
                    DB::table('company_selected_components')->insert($componentData);
                }
            }

            DB::commit();

            // Clear theme config cache for this company
            $this->clearThemeCache($company);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Theme and components updated successfully!'
                ]);
            }

            return redirect()->route('company.theme.index')
                ->with('success', 'Theme and components updated successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Failed to save theme selections: ' . $e->getMessage());

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to update theme selections. Please try again.'
                ], 500);
            }

            return back()->with('error', 'Failed to update theme selections. Please try again.');
        }
    }

    /**
     * Clear theme config cache for a company
     *
     * @param \App\Models\Company $company
     * @return void
     */
    private function clearThemeCache($company)
    {
        try {
            // Get all possible hostname variations for this company
            $hostnames = $this->getCompanyHostnames($company);

            foreach ($hostnames as $hostname) {
                $cacheKey = "theme_config:{$hostname}";
                Cache::forget($cacheKey);
            }
        } catch (\Exception $e) {
            \Log::error('Failed to clear theme cache for company ' . $company->id . ': ' . $e->getMessage());
        }
    }

    /**
     * Get all possible hostname variations for a company
     *
     * @param \App\Models\Company $company
     * @return array
     */
    private function getCompanyHostnames($company)
    {
        $hostnames = [];

        // Add subdomain variations
        if ($company->subdomain) {
            $host = $company->subdomain;
            $hostnames[] = $host;

            if (!str_starts_with($host, 'www.')) {
                $hostnames[] = 'www.' . $host;
            }
        }

        // Add website variations
        if ($company->website) {
            $website = $company->website;

            // Parse hostname
            $parsedHost = parse_url($website, PHP_URL_HOST);

            if (!$parsedHost) {
                $parsedHost = str_replace(['http://', 'https://'], '', $website);
                $parsedHost = rtrim($parsedHost, '/');
            }

            $hostnames[] = $parsedHost;

            if (!str_starts_with($parsedHost, 'www.')) {
                $hostnames[] = 'www.' . $parsedHost;
            }
        }

        return array_filter(array_unique($hostnames));
    }
}
