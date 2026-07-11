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
            ->pluck('component_id')
            ->toArray();

        return view('company.theme.index', compact('themes', 'components', 'selectedTheme', 'selectedComponents', 'company'));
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
            'theme_id' => 'required|exists:themes,id',
            'components' => 'nullable|array',
            'components.*' => 'exists:components,id',
        ]);

        // Verify selected theme is active
        $theme = Theme::where('id', $validated['theme_id'])
            ->where('status', true)
            ->first();

        if (!$theme) {
            return back()->with('error', 'Selected theme is not available.');
        }

        DB::beginTransaction();
        try {
            // Update theme selection (delete old and insert new)
            DB::table('company_selected_themes')
                ->where('company_id', $company->id)
                ->delete();

            DB::table('company_selected_themes')->insert([
                'company_id' => $company->id,
                'theme_id' => $validated['theme_id'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Update component selections
            DB::table('company_selected_components')
                ->where('company_id', $company->id)
                ->delete();

            if (!empty($validated['components'])) {
                $componentData = [];
                // Process each component ID
                foreach ($validated['components'] as $componentId) {
                    // Verify component exists and is active
                    $component = Component::where('id', $componentId)
                        ->where('status', true)
                        ->first();

                    if ($component) {
                        $componentData[] = [
                            'company_id' => $company->id,
                            'component_id' => $componentId,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                }

                if (!empty($componentData)) {
                    DB::table('company_selected_components')->insert($componentData);
                }
            }

            DB::commit();

            // Clear theme config cache for this company
            $this->clearThemeCache($company);

            return redirect()->route('company.theme.index')
                ->with('success', 'Theme and components updated successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Failed to save theme selections: ' . $e->getMessage());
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
