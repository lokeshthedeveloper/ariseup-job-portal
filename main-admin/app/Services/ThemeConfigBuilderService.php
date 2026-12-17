<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Component;
use App\Models\TenantPage;
use App\Models\Theme;
use App\Support\MediaUrl;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ThemeConfigBuilderService
{
    public const DEFAULT_PRIMARY_COLOR = '#2563eb';

    public const DEFAULT_SECONDARY_COLOR = '#4f46e5';

    public function resolveActiveThemeBySlug(?string $rawSlug): ?Theme
    {
        $slug = strtolower(trim((string) $rawSlug));
        if ($slug === '') {
            return null;
        }

        $aliases = [
            'default' => 'default-theme',
            'dark' => 'dark-theme',
            'light' => 'light-theme',
            'corporate' => 'corporate-theme',
        ];

        $normalized = $aliases[$slug] ?? $slug;

        return Theme::where('slug', $normalized)->where('status', true)->first();
    }

    /**
     * Build an ephemeral non-persisted theme config overriding all components to the given theme.
     *
     * @return array<string, mixed>|null
     */
    public function buildForThemeOverride(Company $company, Theme $theme): ?array
    {
        $activeComponentIds = Component::where('status', true)->pluck('id');
        $componentsMap = [];
        foreach ($activeComponentIds as $componentId) {
            $componentsMap[(string) $componentId] = (int) $theme->id;
        }

        return $this->buildForCompany($company, [
            'theme_id' => (int) $theme->id,
            'components' => $componentsMap,
            '_is_dev_theme_override' => true,
        ]);
    }

    /**
     * Build the full multi-tenant theme configuration for API delivery or draft live preview.
     *
     * Precedence for every active component:
     *   1. Explicit component theme (if theme exists & active) -> "<theme_slug>.components.<slug>"
     *   2. Explicit "None" override (row exists with theme_id = null) -> "default-theme.components.<slug>"
     *   3. Unmapped / newly added component -> inherits active base theme "<base_theme_slug>.components.<slug>"
     *
     * @param  array<string, mixed>|null  $draft
     */
    public function buildForCompany(Company $company, ?array $draft = null): ?array
    {
        try {
            $company->loadMissing('tenantSetting');
            $activeThemes = Theme::where('status', true)->get()->keyBy('id');
            $activeComponents = Component::where('status', true)->orderBy('id')->get();

            // Resolve base theme: draft override -> company_selected_themes -> companies.theme_id -> default-theme
            $baseTheme = null;
            if ($draft !== null && array_key_exists('theme_id', $draft)) {
                $draftThemeId = $draft['theme_id'] ? (int) $draft['theme_id'] : null;
                $baseTheme = $draftThemeId ? $activeThemes->get($draftThemeId) : null;
            } else {
                $selectedThemeId = DB::table('company_selected_themes')
                    ->where('company_id', $company->id)
                    ->value('theme_id') ?? $company->theme_id;

                if ($selectedThemeId) {
                    $baseTheme = $activeThemes->get((int) $selectedThemeId);
                }
            }

            $baseThemePayload = $baseTheme ? [
                'id' => $baseTheme->id,
                'name' => $baseTheme->name,
                'slug' => $baseTheme->slug,
            ] : [
                'id' => 0,
                'name' => 'Default',
                'slug' => 'default-theme',
            ];

            $savedRows = DB::table('company_selected_components')
                ->where('company_id', $company->id)
                ->get()
                ->keyBy('component_id');

            $draftComponents = ($draft !== null && isset($draft['components']) && is_array($draft['components']))
                ? $draft['components']
                : null;
            $draftSettings = ($draft !== null && isset($draft['component_settings']) && is_array($draft['component_settings']))
                ? $draft['component_settings']
                : null;

            $components = [];
            foreach ($activeComponents as $component) {
                $cid = (int) $component->id;
                $savedRow = $savedRows->get($cid);

                $hasExplicitMapping = $savedRow !== null;
                $selectedThemeId = $savedRow?->theme_id ? (int) $savedRow->theme_id : null;

                if ($draftComponents !== null && array_key_exists((string) $cid, $draftComponents)) {
                    $hasExplicitMapping = true;
                    $rawVal = $draftComponents[(string) $cid];
                    $selectedThemeId = ($rawVal !== null && $rawVal !== '') ? (int) $rawVal : null;
                } elseif ($draftComponents !== null && array_key_exists($cid, $draftComponents)) {
                    $hasExplicitMapping = true;
                    $rawVal = $draftComponents[$cid];
                    $selectedThemeId = ($rawVal !== null && $rawVal !== '') ? (int) $rawVal : null;
                } elseif ($draftComponents !== null) {
                    // Draft submission sent full components map where omitted key means "None" (null)
                    $hasExplicitMapping = true;
                    $selectedThemeId = null;
                }

                $resolvedTheme = $selectedThemeId ? $activeThemes->get($selectedThemeId) : null;
                $resolvedThemeSlug = null;

                if ($resolvedTheme) {
                    $resolvedThemeSlug = $resolvedTheme->slug;
                } elseif ($hasExplicitMapping && $selectedThemeId === null) {
                    // "None" explicitly selected -> base default implementation
                    $resolvedThemeSlug = 'default-theme';
                } else {
                    // Unmapped component or disabled theme -> inherit active Base Theme
                    $resolvedThemeSlug = $baseThemePayload['slug'];
                    $selectedThemeId = $baseTheme ? (int) $baseTheme->id : null;
                }

                $decodedSettings = null;
                if ($draftSettings !== null && (array_key_exists((string) $cid, $draftSettings) || array_key_exists($cid, $draftSettings))) {
                    $rawSetting = $draftSettings[(string) $cid] ?? $draftSettings[$cid];
                    $decodedSettings = is_array($rawSetting) ? $rawSetting : null;
                } elseif ($savedRow?->settings) {
                    $decodedSettings = is_array($savedRow->settings)
                        ? $savedRow->settings
                        : (json_decode((string) $savedRow->settings, true) ?: null);
                }

                if (is_array($decodedSettings) && ! empty($decodedSettings['section_image'])) {
                    $decodedSettings['section_image'] = MediaUrl::url((string) $decodedSettings['section_image']) ?? '';
                }

                // When previewing ?theme=<slug> in dev mode, avoid leaking saved flat colors
                // from the DB theme onto contrasting dark/light theme templates.
                if (! empty($draft['_is_dev_theme_override']) && is_array($decodedSettings)) {
                    $keepTransparentHeader = $component->slug === 'header'
                        && strtolower((string) ($decodedSettings['bg_color'] ?? '')) === 'transparent';
                    foreach (['bg_color', 'text_color', 'heading_color', 'subheading_color', 'button_bg_color', 'button_text_color', 'link_color', 'border_color', 'card_bg_color', 'card_border_color'] as $colorKey) {
                        if ($colorKey === 'bg_color' && $keepTransparentHeader) {
                            continue;
                        }
                        unset($decodedSettings[$colorKey]);
                    }
                }

                $components[$component->slug] = [
                    'id' => $cid,
                    'slug' => $component->slug,
                    'name' => $component->name,
                    'theme_id' => $selectedThemeId,
                    'theme_slug' => $resolvedThemeSlug,
                    'component_path' => "{$resolvedThemeSlug}.components.{$component->slug}",
                    'settings' => $decodedSettings,
                ];
            }

            $settings = $company->tenantSetting;
            $portalMode = $company->portal_mode ?? Company::PORTAL_MODE_CORPORATE;
            $isCorporateOnly = $portalMode === Company::PORTAL_MODE_CORPORATE;
            $faviconUrl = MediaUrl::url($settings?->favicon_path);
            $homeBannerUrl = MediaUrl::url($settings?->home_banner_image);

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

            $primaryColor = ($draft && ! empty($draft['primary_color']))
                ? (string) $draft['primary_color']
                : ($company->primary_color ?: self::DEFAULT_PRIMARY_COLOR);
            $secondaryColor = ($draft && ! empty($draft['secondary_color']))
                ? (string) $draft['secondary_color']
                : ($company->secondary_color ?: self::DEFAULT_SECONDARY_COLOR);

            $socialAuthService = app(SocialAuthService::class);
            $authSettings = $socialAuthService->enabledProvidersForCompany($company);

            return [
                'company' => [
                    'id' => $company->id,
                    'name' => $company->name,
                    'logo' => $company->logo,
                    'logo_url' => $company->logo_url,
                    'company_email' => $company->company_email,
                    'website' => $company->website,
                    'subdomain' => $company->subdomain,
                    'primary_color' => $primaryColor,
                    'secondary_color' => $secondaryColor,
                    'portal_mode' => $portalMode,
                    'identity_mode' => $company->identity_mode ?? Company::IDENTITY_MODE_NETWORK,
                    'allow_multiple_profiles_per_contact' => (bool) $company->allow_multiple_profiles_per_contact,
                    'require_candidate_approval' => (bool) $company->require_candidate_approval,
                    'social_media_links' => $company->social_media_links,
                ],
                'auth_settings' => $authSettings,
                'tenant_settings' => [
                    'favicon_path' => $faviconUrl,
                    'logo_size' => ($draft['logo_size'] ?? null) ?: ($settings?->logo_size ?? 'medium'),
                    'home_banner_image' => $homeBannerUrl,
                    'home_banner_pattern' => ($draft['home_banner_pattern'] ?? null) ?: ($settings?->home_banner_pattern ?? 'auto'),
                    'font_family' => ($draft['font_family'] ?? null) ?: ($settings?->font_family ?? 'Plus Jakarta Sans'),
                    'layout_structure' => ($draft['layout_structure'] ?? null) ?: ($settings?->layout_structure ?? 'default'),
                    'default_locale' => $isCorporateOnly ? 'en' : ($settings?->default_locale ?? 'en'),
                    'supported_locales' => $isCorporateOnly ? ['en'] : ($settings?->supported_locales ?? ['en', 'hi']),
                    'header_config' => ($draft !== null && array_key_exists('header_config', $draft))
                        ? $draft['header_config']
                        : $settings?->header_config,
                    'footer_config' => ($draft !== null && array_key_exists('footer_config', $draft))
                        ? $draft['footer_config']
                        : $settings?->footer_config,
                    'registration_form_config' => ($draft !== null && array_key_exists('registration_form_config', $draft))
                        ? $draft['registration_form_config']
                        : $settings?->registration_form_config,
                    'theme_page_mappings' => ($draft !== null && array_key_exists('theme_page_mappings', $draft))
                        ? $draft['theme_page_mappings']
                        : $settings?->theme_page_mappings,
                    'seo_defaults' => $settings?->seo_defaults,
                    'nav_pages' => $navPages,
                ],
                'theme' => $baseThemePayload,
                'enabled_features' => app(FeatureAuthorizationService::class)->getEnabledFeatureKeysForCompany($company->id),
                'components' => $components,
                'is_preview' => $draft !== null && empty($draft['_is_dev_theme_override']),
                'cached_at' => now()->toIso8601String(),
            ];
        } catch (\Exception $e) {
            Log::error("Error building theme config for company {$company->id}: ".$e->getMessage());

            return null;
        }
    }
}
