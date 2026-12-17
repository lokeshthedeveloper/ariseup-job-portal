<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyUser;
use App\Models\Component;
use App\Models\TenantSetting;
use App\Models\Theme;
use App\Services\CompanyPortalContext;
use App\Services\FeatureAuthorizationService;
use App\Services\ThemeConfigBuilderService;
use App\Support\CompanyResolver;
use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CompanyThemeController extends Controller
{
    public function index(FeatureAuthorizationService $authService)
    {
        $viewData = $this->buildThemeViewData($authService);

        if (! $viewData) {
            if (request()->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Company profile not found.'], 403);
            }

            return redirect()->route('company.dashboard')
                ->with('error', 'Company profile not found.');
        }

        return view('company.theme.index', $viewData);
    }

    public function builder(FeatureAuthorizationService $authService)
    {
        $viewData = $this->buildThemeViewData($authService);

        if (! $viewData) {
            if (request()->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Company profile not found.'], 403);
            }

            return redirect()->route('company.dashboard')
                ->with('error', 'Company profile not found.');
        }

        return view('company.theme.builder', $viewData);
    }

    /**
     * Load shared theme, component, branding, and permission data for both Theme Selection & Website Builder views.
     *
     * @return array<string, mixed>|null
     */
    private function buildThemeViewData(FeatureAuthorizationService $authService): ?array
    {
        $company = CompanyPortalContext::company();

        if (! $company) {
            return null;
        }

        $themes = Theme::where('status', true)->orderBy('id')->get();
        $components = Component::where('status', true)->orderBy('id')->get();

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
                'logo_size' => 'medium',
                'home_banner_pattern' => 'auto',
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

        $faviconPreviewUrl = MediaUrl::url($tenantSetting->favicon_path);
        $logoPreviewUrl = $company->logo_url;
        $homeBannerPreviewUrl = MediaUrl::url($tenantSetting->home_banner_image);

        $actor = CompanyPortalContext::user();
        $canEdit = ! ($actor instanceof CompanyUser) || $authService->actorCan($actor, 'theme_branding.edit', $company->id);
        $canManageForms = ! ($actor instanceof CompanyUser) || $authService->actorCan($actor, 'theme_branding.manage_forms', $company->id);

        $previewBaseUrl = rtrim((string) config('app.frontend_url', 'http://localhost'), '/');

        return compact(
            'themes',
            'components',
            'selectedTheme',
            'selectedComponents',
            'componentSettings',
            'tenantSetting',
            'faviconPreviewUrl',
            'logoPreviewUrl',
            'homeBannerPreviewUrl',
            'company',
            'canEdit',
            'canManageForms',
            'previewBaseUrl'
        );
    }

    public function update(Request $request, FeatureAuthorizationService $authService)
    {
        $company = CompanyPortalContext::company();

        if (! $company) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Company profile not found.'], 403);
            }

            return redirect()->route('company.dashboard')
                ->with('error', 'Company profile not found.');
        }

        $validated = $this->validateThemeRequest($request);

        $actor = CompanyPortalContext::user();
        if (
            $request->has('registration_form_config')
            && $actor instanceof CompanyUser
            && ! $authService->actorCan($actor, 'theme_branding.manage_forms', $company->id)
        ) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to customize registration form options.',
                ], 403);
            }

            return back()->with('error', 'You do not have permission to customize registration form options.');
        }

        DB::beginTransaction();
        try {
            if ($request->exists('primary_color')) {
                $company->primary_color = $validated['primary_color'] ?? null;
            }
            if ($request->exists('secondary_color')) {
                $company->secondary_color = $validated['secondary_color'] ?? null;
            }

            if ($request->exists('theme_id')) {
                $selectedThemeId = ! empty($validated['theme_id']) ? (int) $validated['theme_id'] : null;
                $company->theme_id = $selectedThemeId;

                if ($selectedThemeId) {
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
                } else {
                    DB::table('company_selected_themes')
                        ->where('company_id', $company->id)
                        ->delete();
                }
            }

            if ($company->isDirty()) {
                $company->save();
            }

            // Persist tenant layout, font, branding sizes/patterns, header/footer menus, custom forms, page mappings partially or completely
            $tenantSettingPayload = [];
            foreach (['logo_size', 'home_banner_pattern', 'font_family', 'layout_structure', 'header_config', 'footer_config', 'registration_form_config', 'theme_page_mappings'] as $settingKey) {
                if ($request->exists($settingKey)) {
                    $tenantSettingPayload[$settingKey] = $validated[$settingKey] ?? null;
                }
            }

            if (! empty($tenantSettingPayload)) {
                $existingSetting = TenantSetting::where('company_id', $company->id)->first();
                $tenantSettingPayload['logo_size'] = $tenantSettingPayload['logo_size'] ?? ($existingSetting?->logo_size ?? 'medium');
                $tenantSettingPayload['home_banner_pattern'] = $tenantSettingPayload['home_banner_pattern'] ?? ($existingSetting?->home_banner_pattern ?? 'auto');
                $tenantSettingPayload['font_family'] = $tenantSettingPayload['font_family'] ?? ($existingSetting?->font_family ?? 'Plus Jakarta Sans');
                $tenantSettingPayload['layout_structure'] = $tenantSettingPayload['layout_structure'] ?? ($existingSetting?->layout_structure ?? 'default');

                TenantSetting::updateOrCreate(
                    ['company_id' => $company->id],
                    $tenantSettingPayload
                );
            }

            $hasComponents = $request->exists('components');
            $hasSettings = $request->exists('component_settings');

            if ($hasComponents || $hasSettings) {
                $componentsInput = is_array($validated['components'] ?? null) ? $validated['components'] : [];
                $settingsInput = is_array($validated['component_settings'] ?? null) ? $validated['component_settings'] : [];

                $existingRows = DB::table('company_selected_components')
                    ->where('company_id', $company->id)
                    ->get()
                    ->keyBy('component_id');

                $allComponentIds = array_unique(array_merge(
                    array_keys($componentsInput),
                    array_keys($settingsInput)
                ));

                if (! empty($allComponentIds)) {
                    $activeComponents = Component::whereIn('id', $allComponentIds)->where('status', true)->get()->keyBy('id');
                    $themeIds = array_filter(array_map(fn ($v) => ($v !== null && $v !== '') ? (int) $v : null, array_values($componentsInput)));
                    $themes = ! empty($themeIds) ? Theme::whereIn('id', $themeIds)->where('status', true)->get()->keyBy('id') : collect();

                    foreach ($allComponentIds as $componentId) {
                        $cid = (int) $componentId;
                        $component = $activeComponents->get($cid);
                        if (! $component) {
                            continue;
                        }

                        $existingRow = $existingRows->get($cid);

                        if (array_key_exists($componentId, $componentsInput) || array_key_exists((string) $cid, $componentsInput)) {
                            $rawThemeId = $componentsInput[$componentId] ?? $componentsInput[(string) $cid] ?? null;
                            $componentThemeId = ($rawThemeId !== null && $rawThemeId !== '') ? (int) $rawThemeId : null;
                        } else {
                            $componentThemeId = $existingRow?->theme_id ? (int) $existingRow->theme_id : null;
                        }

                        $theme = $componentThemeId ? $themes->get($componentThemeId) : null;
                        if (! $theme && $componentThemeId) {
                            $theme = Theme::where('id', $componentThemeId)->where('status', true)->first();
                            if (! $theme) {
                                $componentThemeId = null;
                            }
                        }

                        $componentPath = $theme
                            ? "{$theme->slug}.components.{$component->slug}"
                            : "default-theme.components.{$component->slug}";

                        $rawSettings = $settingsInput[$componentId] ?? $settingsInput[(string) $cid] ?? null;
                        if ($rawSettings !== null && is_array($rawSettings)) {
                            $settingsJson = json_encode($this->sanitizeComponentSettings($rawSettings));
                        } else {
                            $settingsJson = $existingRow?->settings ?? null;
                        }

                        DB::table('company_selected_components')->updateOrInsert(
                            ['company_id' => $company->id, 'component_id' => $cid],
                            [
                                'theme_id' => $componentThemeId,
                                'component_path' => $componentPath,
                                'settings' => $settingsJson,
                                'created_at' => $existingRow?->created_at ?? now(),
                                'updated_at' => now(),
                            ]
                        );
                    }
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
            Log::error('Failed to save theme selections: '.$e->getMessage());

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to update theme selections. Please try again.',
                ], 500);
            }

            return back()->with('error', 'Failed to update theme selections. Please try again.');
        }
    }

    public function createPreviewToken(Request $request, ThemeConfigBuilderService $configBuilder)
    {
        $company = CompanyPortalContext::company();
        if (! $company) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validated = $this->validateThemeRequest($request);

        if (isset($validated['component_settings']) && is_array($validated['component_settings'])) {
            foreach ($validated['component_settings'] as $cid => $settings) {
                if (is_array($settings)) {
                    $validated['component_settings'][$cid] = $this->sanitizeComponentSettings($settings);
                }
            }
        }

        $token = Str::random(40);
        Cache::put("theme_preview:{$token}", [
            'company_id' => $company->id,
            'draft' => $validated,
        ], now()->addMinutes(30));

        // Also validate draft builds cleanly
        $configBuilder->buildForCompany($company, $validated);

        $previewBaseUrl = rtrim((string) config('app.frontend_url', 'http://localhost'), '/');

        return response()->json([
            'success' => true,
            'preview_token' => $token,
            'preview_url' => "{$previewBaseUrl}/?preview_token={$token}",
        ]);
    }

    public function uploadFavicon(Request $request)
    {
        $company = CompanyPortalContext::company();
        if (! $company) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'favicon' => 'required|image|mimes:png,ico,jpg,jpeg,svg|max:1024',
        ]);

        $setting = TenantSetting::firstOrCreate(['company_id' => $company->id]);

        if ($setting->favicon_path && ! str_starts_with($setting->favicon_path, 'http')) {
            Storage::disk('public')->delete($setting->favicon_path);
        }

        $path = $request->file('favicon')->store('tenants/'.$company->id.'/branding', 'public');
        $setting->update(['favicon_path' => $path]);

        $this->clearThemeCache($company);

        return response()->json([
            'success' => true,
            'message' => 'Favicon updated successfully.',
            'favicon_url' => MediaUrl::url($path),
        ]);
    }

    public function deleteFavicon()
    {
        $company = CompanyPortalContext::company();
        if (! $company) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $setting = TenantSetting::where('company_id', $company->id)->first();
        if ($setting && $setting->favicon_path) {
            if (! str_starts_with($setting->favicon_path, 'http')) {
                Storage::disk('public')->delete($setting->favicon_path);
            }
            $setting->update(['favicon_path' => null]);
            $this->clearThemeCache($company);
        }

        return response()->json([
            'success' => true,
            'message' => 'Favicon removed.',
        ]);
    }

    public function uploadLogo(Request $request)
    {
        $company = CompanyPortalContext::company();
        if (! $company) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'logo' => 'required|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
        ]);

        if ($company->logo && ! str_starts_with($company->logo, 'uploads/') && ! str_starts_with($company->logo, 'http')) {
            Storage::disk('public')->delete($company->logo);
        }

        $path = $request->file('logo')->store('companies/logos', 'public');
        $company->update(['logo' => $path]);

        $this->clearThemeCache($company);

        return response()->json([
            'success' => true,
            'message' => 'Company logo updated successfully.',
            'logo_url' => $company->fresh()->logo_url,
        ]);
    }

    public function deleteLogo()
    {
        $company = CompanyPortalContext::company();
        if (! $company) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        if ($company->logo) {
            if (! str_starts_with($company->logo, 'uploads/') && ! str_starts_with($company->logo, 'http')) {
                Storage::disk('public')->delete($company->logo);
            }
            $company->update(['logo' => null]);
            $this->clearThemeCache($company);
        }

        return response()->json([
            'success' => true,
            'message' => 'Company logo removed.',
        ]);
    }

    public function uploadHomeBanner(Request $request)
    {
        $company = CompanyPortalContext::company();
        if (! $company) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'banner' => 'required|image|mimes:jpeg,png,jpg,webp|max:4096',
        ]);

        $setting = TenantSetting::firstOrCreate(['company_id' => $company->id]);

        if ($setting->home_banner_image && ! str_starts_with($setting->home_banner_image, 'http')) {
            Storage::disk('public')->delete($setting->home_banner_image);
        }

        $path = $request->file('banner')->store('tenants/'.$company->id.'/branding', 'public');
        $setting->update(['home_banner_image' => $path]);

        $this->clearThemeCache($company);

        return response()->json([
            'success' => true,
            'message' => 'Home banner image updated successfully.',
            'home_banner_url' => MediaUrl::url($path),
        ]);
    }

    public function deleteHomeBanner()
    {
        $company = CompanyPortalContext::company();
        if (! $company) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $setting = TenantSetting::where('company_id', $company->id)->first();
        if ($setting && $setting->home_banner_image) {
            if (! str_starts_with($setting->home_banner_image, 'http')) {
                Storage::disk('public')->delete($setting->home_banner_image);
            }
            $setting->update(['home_banner_image' => null]);
            $this->clearThemeCache($company);
        }

        return response()->json([
            'success' => true,
            'message' => 'Home banner image removed.',
        ]);
    }

    public function uploadSectionImage(Request $request)
    {
        $company = CompanyPortalContext::company();
        if (! $company) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:4096'],
            'old_path' => ['nullable', 'string', 'max:500'],
        ]);

        $sectionPrefix = 'tenants/'.$company->id.'/sections/';
        $oldPath = (string) $request->input('old_path', '');
        if ($oldPath !== '') {
            $normalizedOld = ltrim(preg_replace('/^\/?storage\//', '', trim($oldPath)) ?? '', '/');
            if (str_starts_with($normalizedOld, $sectionPrefix) && ! str_contains($normalizedOld, '..')) {
                Storage::disk('public')->delete($normalizedOld);
            }
        }

        $path = $request->file('image')->store('tenants/'.$company->id.'/sections', 'public');

        return response()->json([
            'success' => true,
            'message' => 'Section image uploaded successfully.',
            'section_image_url' => MediaUrl::url($path),
            'storage_path' => $path,
        ]);
    }

    public function deleteSectionImage(Request $request)
    {
        $company = CompanyPortalContext::company();
        if (! $company) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'path' => ['nullable', 'string', 'max:500'],
        ]);

        $sectionPrefix = 'tenants/'.$company->id.'/sections/';
        $rawPath = (string) $request->input('path', '');
        if ($rawPath !== '') {
            $normalized = ltrim(preg_replace('/^\/?storage\//', '', trim($rawPath)) ?? '', '/');
            if (str_starts_with($normalized, $sectionPrefix) && ! str_contains($normalized, '..')) {
                Storage::disk('public')->delete($normalized);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Section image removed.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateThemeRequest(Request $request): array
    {
        return $request->validate([
            'theme_id' => ['nullable', 'integer', Rule::exists('themes', 'id')->where('status', true)],
            'primary_color' => ['nullable', 'string', 'max:20', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'],
            'secondary_color' => ['nullable', 'string', 'max:20', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'],
            'components' => 'nullable|array',
            'components.*' => ['nullable', 'integer', Rule::exists('themes', 'id')->where('status', true)],
            'component_settings' => 'nullable|array',
            'component_settings.*' => 'nullable|array',
            'logo_size' => 'nullable|in:small,medium,large',
            'home_banner_pattern' => 'nullable|in:auto,mesh-glow,silk-sweep,layered-ocean,dual-crest,auroral-ribbons,fluid-blobs,pearl-crest,duotone-rings,solid-minimal,floating-bubbles,hover-spotlight,parallax-waves,orbital-bokeh,prism-beams,nordic-chevrons,spiral-vortex,thin-flow,spider-web,leaf-waves,tidal-lines,prisma-fold,geometric-grid,diagonal-stripes,dot-matrix,topographic-waves',
            'font_family' => 'nullable|string|max:80',
            'layout_structure' => 'nullable|in:default,corporate,modern,startup,full,fluid,wide,boxed,standard,contained,narrow,compact',
            'header_config' => 'nullable|array',
            'footer_config' => 'nullable|array',
            'registration_form_config' => 'nullable|array',
            'theme_page_mappings' => 'nullable|array',
        ]);
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    private function sanitizeComponentSettings(array $raw): array
    {
        $allowedKeys = [
            'heading_text',
            'subheading_text',
            'button_text',
            'secondary_button_text',
            'search_placeholder',
            'location_placeholder',
            'copyright_text',
            'is_visible',
            'bg_color',
            'text_color',
            'heading_color',
            'subheading_color',
            'button_bg_color',
            'button_text_color',
            'link_color',
            'border_color',
            'font_family',
            'heading_font_size',
            'heading_weight',
            'body_font_size',
            'border_width',
            'border_style',
            'border_radius',
            'card_layout',
            'card_width',
            'card_padding',
            'card_shadow',
            'card_bg_color',
            'card_border_color',
            'card_border_width',
            'card_border_style',
            'card_border_radius',
            'section_image',
            'section_image_size',
            'section_image_fit',
            'logo_alignment',
            'header_height',
            'nav_position',
            'button_style',
            'sticky_header',
            'border_shadow',
            'column_layout',
            'show_footer_logo',
            'show_social_links',
            'orientation',
            'active_link_style',
            'hover_style',
            'font_size',
            'item_spacing',
            'mobile_menu_style',
            'text_alignment',
            'content_width',
            'media_position',
            'section_height',
            'search_position',
            'input_style',
            'search_layout',
            'form_layout',
            'card_style',
            'sidebar_position',
            'stats_layout',
            'nav_style',
            'columns',
            'icon_layout',
            'layout_mode',
            'author_layout',
            'alignment',
            'spacing',
            'filter_position',
            'show_badges',
            'show_industry_pills',
            'position',
            'sidebar_width',
            'show_role_links',
            'collapsible',
            'logo_size',
            'banner_pattern',
            'show_categories_grid',
            'show_trust_strip',
            'show_trending_tags',
            'show_secondary_cta',
            'jobs_limit',
            'companies_limit',
            'enable_slider',
            'show_header_card',
            'show_sidebar',
            'show_stats',
            'show_trend_chart',
            'show_work_mode_chart',
            'show_pipeline_funnel',
            'show_interviews',
            'show_applications',
            'show_recommended_jobs',
            'show_identity_card',
            'show_toolkit_card',
            'show_recent_jobs',
            'show_pulse',
            'show_team',
            'show_shortcuts',
        ];

        $booleanKeys = [
            'is_visible',
            'sticky_header',
            'show_footer_logo',
            'show_social_links',
            'show_badges',
            'show_industry_pills',
            'show_role_links',
            'collapsible',
            'show_categories_grid',
            'show_trust_strip',
            'show_trending_tags',
            'show_secondary_cta',
            'enable_slider',
        ];

        $visibilityToggleKeys = [
            'show_header_card',
            'show_sidebar',
            'show_stats',
            'show_trend_chart',
            'show_work_mode_chart',
            'show_pipeline_funnel',
            'show_interviews',
            'show_applications',
            'show_recommended_jobs',
            'show_identity_card',
            'show_toolkit_card',
            'show_recent_jobs',
            'show_pulse',
            'show_team',
            'show_shortcuts',
        ];

        $clean = [];
        foreach ($allowedKeys as $key) {
            if (! array_key_exists($key, $raw)) {
                continue;
            }
            $val = $raw[$key];
            if (in_array($key, $visibilityToggleKeys, true)) {
                if (is_bool($val)) {
                    $clean[$key] = $val ? 'show' : 'hide';
                } elseif (is_string($val)) {
                    $norm = strtolower(trim($val));
                    $clean[$key] = in_array($norm, ['auto', 'show', 'hide'], true) ? $norm : 'auto';
                } else {
                    $clean[$key] = 'auto';
                }
            } elseif (in_array($key, $booleanKeys, true)) {
                $clean[$key] = filter_var($val, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $val;
            } elseif (is_string($val)) {
                $trimmed = mb_substr(trim($val), 0, 500);
                if (in_array($key, ['bg_color', 'border_color', 'card_bg_color', 'card_border_color'], true) && strtolower($trimmed) === 'transparent') {
                    $clean[$key] = 'transparent';
                } elseif ($key === 'font_family') {
                    $safeFont = trim((string) preg_replace('/[^a-zA-Z0-9\s\-]/', '', $trimmed));
                    $clean[$key] = mb_substr($safeFont, 0, 100);
                } elseif (in_array($key, ['heading_font_size', 'body_font_size'], true)) {
                    $clean[$key] = preg_match('/^\d{1,3}(\.\d+)?(px|rem|em)$/i', $trimmed)
                        ? strtolower($trimmed)
                        : '';
                } elseif ($key === 'heading_weight') {
                    $clean[$key] = in_array($trimmed, ['400', '500', '600', '700', '800', '900'], true)
                        ? $trimmed
                        : '';
                } elseif (in_array($key, ['border_width', 'card_border_width'], true)) {
                    if ($trimmed === '') {
                        $clean[$key] = '';
                    } elseif (preg_match('/^(\d{1,2})(px)?$/i', $trimmed, $m)) {
                        $clean[$key] = min(24, (int) $m[1]).'px';
                    } else {
                        $clean[$key] = '';
                    }
                } elseif (in_array($key, ['border_style', 'card_border_style'], true)) {
                    $clean[$key] = in_array(strtolower($trimmed), ['solid', 'dashed', 'dotted', 'double', 'none'], true)
                        ? strtolower($trimmed)
                        : '';
                } elseif (in_array($key, ['border_radius', 'card_border_radius'], true)) {
                    $clean[$key] = preg_match('/^\d{1,3}px$/i', $trimmed)
                        ? strtolower($trimmed)
                        : '';
                } elseif ($key === 'card_shadow') {
                    $clean[$key] = in_array(strtolower($trimmed), ['none', 'sm', 'md', 'lg', 'xl'], true)
                        ? strtolower($trimmed)
                        : '';
                } elseif ($key === 'card_padding') {
                    $clean[$key] = in_array(strtolower($trimmed), ['compact', 'standard', 'spacious'], true)
                        ? strtolower($trimmed)
                        : '';
                } elseif ($key === 'card_width') {
                    $clean[$key] = in_array(strtolower($trimmed), ['full', 'wide', 'medium', 'compact'], true)
                        ? strtolower($trimmed)
                        : '';
                } elseif ($key === 'card_layout') {
                    $clean[$key] = in_array(strtolower($trimmed), ['framed', 'wide-card', 'split-card', 'open'], true)
                        ? strtolower($trimmed)
                        : '';
                } elseif ($key === 'section_image') {
                    if (
                        $trimmed === ''
                        || preg_match('/^(javascript|data|vbscript):/i', $trimmed)
                        || preg_match('/[<>"\'`;{}]/', $trimmed)
                    ) {
                        $clean[$key] = '';
                    } else {
                        $clean[$key] = $trimmed;
                    }
                } elseif ($key === 'section_image_size') {
                    $clean[$key] = in_array(strtolower($trimmed), ['sm', 'md', 'lg', 'full', 'cover', 'contain', 'backdrop'], true)
                        ? strtolower($trimmed)
                        : '';
                } elseif ($key === 'section_image_fit') {
                    $clean[$key] = in_array(strtolower($trimmed), ['cover', 'contain'], true)
                        ? strtolower($trimmed)
                        : '';
                } else {
                    $clean[$key] = $trimmed;
                }
            } elseif (
                is_int($val)
                || is_float($val)
                || (is_string($val) && is_numeric(trim($val)) && in_array($key, ['jobs_limit', 'companies_limit'], true))
            ) {
                $clean[$key] = in_array($key, ['jobs_limit', 'companies_limit'], true)
                    ? max(1, min(24, (int) $val))
                    : $val;
            }
        }

        return $clean;
    }

    private function clearThemeCache(Company $company): void
    {
        try {
            app(CompanyResolver::class)->clearCacheForCompany($company);
        } catch (\Exception $e) {
            Log::error('Failed to clear theme cache for company '.$company->id.': '.$e->getMessage());
        }
    }
}
