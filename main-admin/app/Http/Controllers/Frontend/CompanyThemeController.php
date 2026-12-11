<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Component;
use App\Models\TenantSetting;
use App\Models\Theme;
use App\Services\CompanyPortalContext;
use App\Support\CompanyResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class CompanyThemeController extends Controller
{
    public function index()
    {
        $company = CompanyPortalContext::company();

        if (!$company) {
            return redirect()->route('company.dashboard')
                ->with('error', 'Company profile not found.');
        }

        $themes = Theme::where('status', true)->get();
        $components = Component::where('status', true)->get();

        $selectedTheme = DB::table('company_selected_themes')
            ->where('company_id', $company->id)
            ->value('theme_id') ?? $company->theme_id;

        $selectedComponents = DB::table('company_selected_components')
            ->where('company_id', $company->id)
            ->get(['component_id', 'theme_id'])
            ->keyBy('component_id')
            ->map(fn ($item) => $item->theme_id)
            ->toArray();

        $componentSettings = DB::table('company_selected_components')
            ->where('company_id', $company->id)
            ->get(['component_id', 'settings'])
            ->keyBy('component_id')
            ->map(fn ($item) => $item->settings ? json_decode($item->settings, true) : null)
            ->toArray();

        $tenantSetting = TenantSetting::firstOrNew(
            ['company_id' => $company->id],
            [
                'font_family' => 'Plus Jakarta Sans',
                'layout_structure' => 'default',
                'default_locale' => 'en',
                'supported_locales' => ['en'],
                'header_config' => [],
                'footer_config' => [],
                'registration_form_config' => [],
                'theme_page_mappings' => [],
            ]
        );

        $faviconPreviewUrl = $tenantSetting->favicon_path
            ? (str_starts_with($tenantSetting->favicon_path, 'http')
                ? $tenantSetting->favicon_path
                : asset('storage/' . ltrim($tenantSetting->favicon_path, '/')))
            : null;

        return view('company.theme.index', compact(
            'themes',
            'components',
            'selectedTheme',
            'selectedComponents',
            'componentSettings',
            'tenantSetting',
            'faviconPreviewUrl',
            'company'
        ));
    }

    public function update(Request $request)
    {
        $company = CompanyPortalContext::company();

        if (!$company) {
            return redirect()->route('company.dashboard')
                ->with('error', 'Company profile not found.');
        }

        $validated = $request->validate([
            'theme_id' => 'nullable|exists:themes,id',
            'primary_color' => 'nullable|string|max:20',
            'secondary_color' => 'nullable|string|max:20',
            'components' => 'nullable|array',
            'components.*' => 'nullable',
            'component_settings' => 'nullable|array',
            'font_family' => 'nullable|string|max:80',
            'layout_structure' => 'nullable|in:default,corporate,modern,startup',
            'header_config' => 'nullable|array',
            'footer_config' => 'nullable|array',
            'registration_form_config' => 'nullable|array',
            'theme_page_mappings' => 'nullable|array',
        ]);

        DB::beginTransaction();
        try {
            $company->primary_color = $validated['primary_color'] ?? null;
            $company->secondary_color = $validated['secondary_color'] ?? null;
            $company->save();

            $selectedThemeId = $validated['theme_id'] ?? null;
            $componentsInput = $validated['components'] ?? [];

            if (!$selectedThemeId && !empty($componentsInput)) {
                $themeCounts = array_count_values(array_filter(array_map(fn ($id) => $id ? (int) $id : null, $componentsInput)));
                if (!empty($themeCounts)) {
                    arsort($themeCounts);
                    $selectedThemeId = (int) array_key_first($themeCounts);
                }
            }

            if ($selectedThemeId) {
                $company->theme_id = $selectedThemeId;
                $company->save();

                $existingThemeRow = DB::table('company_selected_themes')
                    ->where('company_id', $company->id)
                    ->first();

                if ($existingThemeRow) {
                    DB::table('company_selected_themes')
                        ->where('company_id', $company->id)
                        ->update([
                            'theme_id' => $selectedThemeId,
                            'updated_at' => now(),
                        ]);
                } else {
                    DB::table('company_selected_themes')->insert([
                        'company_id' => $company->id,
                        'theme_id' => $selectedThemeId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            // Persist tenant layout, font, header/footer menus, custom forms, page mappings
            $tenantSettingPayload = [
                'font_family' => $validated['font_family'] ?? 'Plus Jakarta Sans',
                'layout_structure' => $validated['layout_structure'] ?? 'default',
            ];
            if (array_key_exists('header_config', $validated)) {
                $tenantSettingPayload['header_config'] = $validated['header_config'];
            }
            if (array_key_exists('footer_config', $validated)) {
                $tenantSettingPayload['footer_config'] = $validated['footer_config'];
            }
            if (array_key_exists('registration_form_config', $validated)) {
                $tenantSettingPayload['registration_form_config'] = $validated['registration_form_config'];
            }
            if (array_key_exists('theme_page_mappings', $validated)) {
                $tenantSettingPayload['theme_page_mappings'] = $validated['theme_page_mappings'];
            }

            TenantSetting::updateOrCreate(
                ['company_id' => $company->id],
                $tenantSettingPayload
            );

            DB::table('company_selected_components')
                ->where('company_id', $company->id)
                ->delete();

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
            $this->clearThemeCache($company);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Theme, portal settings, and component preferences updated successfully!',
                ]);
            }

            return redirect()->route('company.theme.index')
                ->with('success', 'Theme and components updated successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to save theme selections: ' . $e->getMessage());

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to update theme selections. Please try again.',
                ], 500);
            }

            return back()->with('error', 'Failed to update theme selections. Please try again.');
        }
    }

    public function uploadFavicon(Request $request)
    {
        $company = CompanyPortalContext::company();
        if (!$company) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'favicon' => 'required|image|mimes:png,ico,jpg,jpeg,svg|max:1024',
        ]);

        $setting = TenantSetting::firstOrCreate(['company_id' => $company->id]);

        if ($setting->favicon_path && !str_starts_with($setting->favicon_path, 'http')) {
            Storage::disk('public')->delete($setting->favicon_path);
        }

        $path = $request->file('favicon')->store('tenants/' . $company->id . '/branding', 'public');
        $setting->update(['favicon_path' => $path]);

        $this->clearThemeCache($company);

        return response()->json([
            'success' => true,
            'message' => 'Favicon updated successfully.',
            'favicon_url' => asset('storage/' . $path),
        ]);
    }

    private function clearThemeCache($company): void
    {
        try {
            app(CompanyResolver::class)->clearCacheForCompany($company);
        } catch (\Exception $e) {
            Log::error('Failed to clear theme cache for company ' . $company->id . ': ' . $e->getMessage());
        }
    }
}
