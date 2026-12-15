import { computed } from 'vue';
import { useThemeConfig } from './useThemeConfig';
import type { ComponentSettings, SectionWidthPreset } from '~/types/theme';
import {
  buildHomeBannerAppearance,
  buildTransparentHeaderAppearance,
  getLogoSizeTokens,
  isColorDark,
  type LogoSize,
} from '~/utils/themePatterns';
import { getLayoutContainerClass, getSectionFrameClass } from '~/utils/themeTokens';

export interface ComponentDefaults {
  heading_text?: string;
  subheading_text?: string;
  button_text?: string;
  secondary_button_text?: string;
  search_placeholder?: string;
  location_placeholder?: string;
  copyright_text?: string;
  is_visible?: boolean;
  bg_color?: string;
  text_color?: string;
  heading_color?: string;
  subheading_color?: string;
  button_bg_color?: string;
  button_text_color?: string;
  link_color?: string;
}

const SLUG_ALIASES: Record<string, string[]> = {
  'hero-section': ['hero-section', 'hero', 'slider'],
  hero: ['hero-section', 'hero', 'slider'],
  'employee-login': ['employee-login', 'employeelogin', 'employee_login'],
  'employee-registration': [
    'employee-registration',
    'employeeregistration',
    'employee_registration',
  ],
  'employee-dashboard': ['employee-dashboard', 'employeedashboard', 'employee_dashboard'],
};

const nonEmpty = (val?: string | null): string => {
  if (typeof val !== 'string') return '';
  return val.trim();
};

export function useComponentSettings(slug: string, defaults: ComponentDefaults = {}) {
  const {
    themeConfig,
    getComponentThemeSlug,
    isComponentVisible,
    primaryColor,
    secondaryColor,
    logoSize: globalLogoSize,
    layoutStructure,
    homeBannerImage,
    homeBannerPattern,
  } = useThemeConfig();

  const route = useRoute();
  const isHeaderScrolled = useState<boolean>('portalHeaderScrolled', () => false);

  const findComponentBySlug = (targetSlug: string) => {
    const components = themeConfig.value?.components;
    if (!components) return null;
    const aliases = SLUG_ALIASES[targetSlug] || [targetSlug];
    for (const alias of aliases) {
      if (components[alias]) return components[alias];
    }
    return null;
  };

  const componentObj = computed(() => findComponentBySlug(slug));

  const resolvedThemeSlug = computed(() => getComponentThemeSlug(slug));

  const rawSettings = computed<ComponentSettings | null>(() => {
    return componentObj.value?.settings || null;
  });

  const isVisible = computed<boolean>(() => {
    const rawVis = rawSettings.value?.is_visible as unknown;
    if (rawVis === false || rawVis === 0 || rawVis === '0' || rawVis === 'false') {
      return false;
    }
    if (rawVis === true || rawVis === 1 || rawVis === '1' || rawVis === 'true') {
      return true;
    }
    return defaults.is_visible ?? true;
  });

  const headingText = computed<string>(() => {
    return nonEmpty(rawSettings.value?.heading_text) || defaults.heading_text || '';
  });

  const subheadingText = computed<string>(() => {
    return nonEmpty(rawSettings.value?.subheading_text) || defaults.subheading_text || '';
  });

  const buttonText = computed<string>(() => {
    return nonEmpty(rawSettings.value?.button_text) || defaults.button_text || '';
  });

  const secondaryButtonText = computed<string>(() => {
    return (
      nonEmpty(rawSettings.value?.secondary_button_text) || defaults.secondary_button_text || ''
    );
  });

  const searchPlaceholder = computed<string>(() => {
    return (
      nonEmpty(rawSettings.value?.search_placeholder) ||
      defaults.search_placeholder ||
      'Job title, keywords, or company'
    );
  });

  const locationPlaceholder = computed<string>(() => {
    return (
      nonEmpty(rawSettings.value?.location_placeholder) ||
      defaults.location_placeholder ||
      'City, state, or remote'
    );
  });

  const copyrightText = computed<string>(() => {
    return nonEmpty(rawSettings.value?.copyright_text) || defaults.copyright_text || '';
  });

  // Only emit inline colors when explicitly configured in rawSettings so we never clobber theme gradients/dark mode
  const bgColor = computed<string>(() => nonEmpty(rawSettings.value?.bg_color));
  const hasCustomBg = computed<boolean>(
    () => Boolean(bgColor.value) && bgColor.value.toLowerCase() !== 'transparent',
  );
  const customBgIsLight = computed<boolean>(
    () => hasCustomBg.value && isColorDark(bgColor.value) === false,
  );
  const customBgIsDark = computed<boolean>(
    () => hasCustomBg.value && isColorDark(bgColor.value) === true,
  );
  const textColor = computed<string>(() => nonEmpty(rawSettings.value?.text_color));
  const headingColor = computed<string>(() => nonEmpty(rawSettings.value?.heading_color));
  const subheadingColor = computed<string>(() => nonEmpty(rawSettings.value?.subheading_color));
  const buttonBgColor = computed<string>(() => nonEmpty(rawSettings.value?.button_bg_color));
  const buttonTextColor = computed<string>(() => nonEmpty(rawSettings.value?.button_text_color));
  const linkColor = computed<string>(() => nonEmpty(rawSettings.value?.link_color));

  const isTransparentHeader = computed<boolean>(
    () => slug === 'header' && bgColor.value.toLowerCase() === 'transparent',
  );

  const isStickyEnabled = computed<boolean>(() => {
    const headerCfgSticky = themeConfig.value?.tenant_settings?.header_config?.sticky_header;
    const compSticky = rawSettings.value?.sticky_header;
    if (headerCfgSticky === false || compSticky === false) {
      return false;
    }
    if (typeof compSticky === 'boolean') return compSticky;
    if (typeof headerCfgSticky === 'boolean') return headerCfgSticky;
    return true;
  });

  const isHeroMergedHeader = computed<boolean>(() => {
    if ((route?.path || '/') !== '/') return false;
    const headerRaw = findComponentBySlug('header')?.settings || null;
    const headerVis =
      headerRaw && typeof headerRaw.is_visible === 'boolean' ? headerRaw.is_visible : true;
    if (!headerVis || nonEmpty(headerRaw?.bg_color).toLowerCase() !== 'transparent') {
      return false;
    }
    return (
      isComponentVisible('hero-section', true) &&
      isComponentVisible('hero', true) &&
      isComponentVisible('slider', true)
    );
  });

  const isDirectHeroOverlay = computed<boolean>(() => {
    if (!isHeroMergedHeader.value) return false;
    const hasSidebar = isComponentVisible('sidebar', true);
    const hasNav = isComponentVisible('navigation', true);
    return !hasSidebar && !hasNav;
  });

  const heroHeaderAppearance = computed(() => {
    if (!isTransparentHeader.value) return null;
    const heroObj = findComponentBySlug('hero-section');
    const heroSettings = heroObj?.settings || null;
    const heroThemeSlug = getComponentThemeSlug('hero-section');
    const heroPattern = nonEmpty(heroSettings?.banner_pattern);
    const effectivePattern =
      heroPattern && heroPattern !== 'auto' ? heroPattern : homeBannerPattern.value || 'auto';

    return buildTransparentHeaderAppearance({
      bannerImageUrl: homeBannerImage.value,
      pattern: effectivePattern,
      themeSlug: heroThemeSlug,
      primaryColor: primaryColor.value,
      secondaryColor: secondaryColor.value,
      customBgColor: nonEmpty(heroSettings?.bg_color),
    });
  });

  const headerSurfaceDark = computed<boolean>(() => {
    if (slug !== 'header') return false;
    if (isTransparentHeader.value && heroHeaderAppearance.value) {
      return heroHeaderAppearance.value.isDarkSurface;
    }
    if (bgColor.value) {
      const detected = isColorDark(bgColor.value);
      if (detected !== null) return detected;
    }
    return resolvedThemeSlug.value === 'dark-theme';
  });

  const containerStyle = computed(() => {
    const style: Record<string, string> = {};
    if (slug === 'header' && isDirectHeroOverlay.value && !isHeaderScrolled.value) {
      style.background = 'transparent';
      style.backgroundColor = 'transparent';
      style.backgroundImage = 'none';
    } else if (isTransparentHeader.value && heroHeaderAppearance.value) {
      Object.assign(style, heroHeaderAppearance.value.style);
      if (isDirectHeroOverlay.value && isHeaderScrolled.value) {
        style.backdropFilter = 'blur(12px)';
      }
    } else if (bgColor.value) {
      style.background = bgColor.value;
      if (!bgColor.value.includes('gradient')) {
        style.backgroundImage = 'none';
      }
    }
    if (textColor.value) {
      style.color = textColor.value;
    }
    return style;
  });

  const headingStyle = computed(() => {
    const style: Record<string, string> = {};
    if (headingColor.value) style.color = headingColor.value;
    return style;
  });

  const subheadingStyle = computed(() => {
    const style: Record<string, string> = {};
    if (subheadingColor.value) {
      style.color = subheadingColor.value;
    } else if (textColor.value) {
      style.color = textColor.value;
    }
    return style;
  });

  const linkStyle = computed(() => {
    const style: Record<string, string> = {};
    if (linkColor.value) style.color = linkColor.value;
    return style;
  });

  const buttonStyle = computed(() => {
    const style: Record<string, string> = {};
    if (buttonBgColor.value) {
      style.background = buttonBgColor.value;
      if (!buttonBgColor.value.includes('gradient')) {
        style.backgroundImage = 'none';
      }
      style.borderColor = buttonBgColor.value;
    }
    if (buttonTextColor.value) style.color = buttonTextColor.value;
    return style;
  });

  // Structural & layout customization getters
  const logoAlignment = computed<'left' | 'center'>(() =>
    rawSettings.value?.logo_alignment === 'center' ? 'center' : 'left',
  );
  const headerHeight = computed<'compact' | 'standard' | 'tall'>(
    () => (rawSettings.value?.header_height as any) || 'standard',
  );
  const navPosition = computed<'left' | 'center' | 'right'>(
    () => (rawSettings.value?.nav_position as any) || 'center',
  );
  const buttonStyleVariant = computed(() => rawSettings.value?.button_style || undefined);
  const borderShadow = computed<'none' | 'border' | 'shadow'>(
    () => (rawSettings.value?.border_shadow as any) || 'border',
  );
  const columnLayout = computed<'2_col' | '3_col' | '4_col'>(
    () => (rawSettings.value?.column_layout as any) || '3_col',
  );
  const showFooterLogo = computed<boolean>(() => rawSettings.value?.show_footer_logo !== false);
  const showSocialLinks = computed<boolean>(() => rawSettings.value?.show_social_links !== false);
  const orientation = computed<'horizontal' | 'vertical'>(() =>
    rawSettings.value?.orientation === 'vertical' ? 'vertical' : 'horizontal',
  );
  const activeLinkStyle = computed<'underline' | 'pill' | 'bar'>(
    () => (rawSettings.value?.active_link_style as any) || 'underline',
  );
  const hoverStyle = computed<'color' | 'bg' | 'lift'>(
    () => (rawSettings.value?.hover_style as any) || 'color',
  );
  const fontSize = computed<'sm' | 'md' | 'lg'>(
    () => (rawSettings.value?.font_size as any) || 'md',
  );
  const itemSpacing = computed<'tight' | 'normal' | 'relaxed'>(
    () => (rawSettings.value?.item_spacing as any) || 'normal',
  );
  const mobileMenuStyle = computed<'drawer' | 'dropdown' | 'fullscreen'>(
    () => (rawSettings.value?.mobile_menu_style as any) || 'dropdown',
  );
  const headerTextAlignment = computed<'' | 'left' | 'center'>(() => {
    const val = rawSettings.value?.text_alignment;
    return val === 'left' || val === 'center' ? val : '';
  });
  const textAlignment = computed<'left' | 'center'>(() =>
    headerTextAlignment.value === 'center' ? 'center' : 'left',
  );
  const isHeaderCentered = (defaultCentered = false): boolean => {
    if (headerTextAlignment.value === 'center') return true;
    if (headerTextAlignment.value === 'left') return false;
    return defaultCentered;
  };
  const sectionHeaderAlignClass = (defaultCentered = false, extra = 'max-w-2xl'): string =>
    isHeaderCentered(defaultCentered) ? `text-center ${extra} mx-auto` : `text-left ${extra}`;
  const splitHeaderWrapClass = (defaultCentered = false): string =>
    isHeaderCentered(defaultCentered)
      ? 'flex flex-col items-center text-center gap-3'
      : 'flex flex-col sm:flex-row sm:items-end justify-between gap-4 text-left';
  const contentWidth = computed<SectionWidthPreset>(
    () => (rawSettings.value?.content_width as SectionWidthPreset) || '',
  );
  const containerClass = computed<string>(() =>
    getLayoutContainerClass(layoutStructure.value, contentWidth.value),
  );
  const sectionFrameClass = computed<string>(() =>
    getSectionFrameClass(layoutStructure.value, contentWidth.value),
  );
  const mediaPosition = computed<'left' | 'right' | 'background' | 'none'>(
    () => (rawSettings.value?.media_position as any) || 'right',
  );
  const sectionHeight = computed<'compact' | 'standard' | 'tall'>(
    () => (rawSettings.value?.section_height as any) || 'standard',
  );
  const searchPosition = computed<'bottom' | 'top' | 'inline' | 'right'>(
    () => (rawSettings.value?.search_position as any) || 'bottom',
  );
  const inputStyle = computed(() => rawSettings.value?.input_style || undefined);
  const searchLayout = computed<
    'row' | 'stacked' | 'filter_matrix' | 'tabbed_explorer' | 'split_assistant' | 'compact_strip'
  >(() => (rawSettings.value?.search_layout as any) || 'filter_matrix');
  const formLayout = computed<'split' | 'centered' | 'wide'>(
    () => (rawSettings.value?.form_layout as any) || 'split',
  );
  const cardStyle = computed(() => rawSettings.value?.card_style || undefined);
  const rawSidebarPosition = computed<'left' | 'right' | 'top' | null>(
    () => (rawSettings.value?.sidebar_position as any) || null,
  );
  const sidebarPosition = computed<'left' | 'right' | 'top'>(
    () => rawSidebarPosition.value || 'left',
  );
  const statsLayout = computed<'grid_4' | 'grid_2' | 'compact_strip'>(
    () => (rawSettings.value?.stats_layout as any) || 'grid_4',
  );
  const navStyle = computed<'pills' | 'tabs' | 'list'>(
    () => (rawSettings.value?.nav_style as any) || 'pills',
  );
  const columns = computed<string>(() => String(rawSettings.value?.columns || '3'));
  const iconLayout = computed<'top' | 'left' | 'numbered'>(
    () => (rawSettings.value?.icon_layout as any) || 'top',
  );
  const layoutMode = computed<'grid' | 'list' | 'compact' | 'featured_slider'>(
    () => (rawSettings.value?.layout_mode as any) || 'grid',
  );
  const authorLayout = computed<'bottom' | 'top_badge' | 'side'>(
    () => (rawSettings.value?.author_layout as any) || 'bottom',
  );
  const alignment = computed<'left' | 'center' | 'split'>(
    () => (rawSettings.value?.alignment as any) || 'center',
  );
  const spacing = computed<'compact' | 'standard' | 'spacious'>(
    () => (rawSettings.value?.spacing as any) || 'standard',
  );
  const filterPosition = computed<'top' | 'left'>(() =>
    rawSettings.value?.filter_position === 'left' ? 'left' : 'top',
  );
  const showBadges = computed<boolean>(() => rawSettings.value?.show_badges !== false);
  const showIndustryPills = computed<boolean>(
    () => rawSettings.value?.show_industry_pills !== false,
  );
  const sidebarWidth = computed<'compact' | 'standard' | 'wide'>(
    () => (rawSettings.value?.sidebar_width as any) || 'standard',
  );
  const showRoleLinks = computed<boolean>(() => rawSettings.value?.show_role_links !== false);
  const collapsible = computed<boolean>(() => rawSettings.value?.collapsible !== false);
  const logoSize = computed<LogoSize>(() => {
    const raw = rawSettings.value?.logo_size;
    if (raw === 'small' || raw === 'medium' || raw === 'large') return raw;
    return globalLogoSize.value;
  });
  const logoSizeTokens = computed(() => getLogoSizeTokens(logoSize.value));
  const bannerPattern = computed<string>(() => {
    const raw = nonEmpty(rawSettings.value?.banner_pattern);
    if (raw && raw !== 'auto') return raw;
    return homeBannerPattern.value || 'auto';
  });
  const bannerAppearance = computed(() =>
    buildHomeBannerAppearance({
      bannerImageUrl: homeBannerImage.value,
      pattern: bannerPattern.value,
      themeSlug: resolvedThemeSlug.value,
      primaryColor: primaryColor.value,
      secondaryColor: secondaryColor.value,
      customBgColor: bgColor.value,
    }),
  );
  const showCategoriesGrid = computed<boolean>(
    () => rawSettings.value?.show_categories_grid !== false,
  );
  const showTrustStrip = computed<boolean>(() => rawSettings.value?.show_trust_strip !== false);
  const showTrendingTags = computed<boolean>(() => rawSettings.value?.show_trending_tags !== false);
  const showSecondaryCta = computed<boolean>(() => rawSettings.value?.show_secondary_cta !== false);
  const jobsLimit = computed<number>(() => {
    const parsed = Number(rawSettings.value?.jobs_limit);
    if (!Number.isFinite(parsed) || parsed < 1) return 6;
    return Math.min(24, Math.round(parsed));
  });
  const companiesLimit = computed<number>(() => {
    const parsed = Number(rawSettings.value?.companies_limit);
    if (!Number.isFinite(parsed) || parsed < 1) return 8;
    return Math.min(24, Math.round(parsed));
  });
  const enableSlider = computed<boolean>(
    () =>
      rawSettings.value?.enable_slider === true ||
      rawSettings.value?.layout_mode === 'featured_slider',
  );

  const isSectionShown = (key: string, autoDefault = true): boolean => {
    const val = rawSettings.value?.[key];
    if (val === 'show' || val === true) return true;
    if (val === 'hide' || val === false) return false;
    return autoDefault;
  };

  return {
    settings: rawSettings,
    isSectionShown,
    resolvedThemeSlug,
    isVisible,
    headingText,
    subheadingText,
    buttonText,
    secondaryButtonText,
    searchPlaceholder,
    locationPlaceholder,
    copyrightText,
    bgColor,
    hasCustomBg,
    customBgIsLight,
    customBgIsDark,
    textColor,
    headingColor,
    subheadingColor,
    buttonBgColor,
    buttonTextColor,
    linkColor,
    containerStyle,
    headingStyle,
    subheadingStyle,
    linkStyle,
    buttonStyle,
    logoAlignment,
    headerHeight,
    navPosition,
    buttonStyleVariant,
    borderShadow,
    columnLayout,
    showFooterLogo,
    showSocialLinks,
    orientation,
    activeLinkStyle,
    hoverStyle,
    fontSize,
    itemSpacing,
    mobileMenuStyle,
    textAlignment,
    headerTextAlignment,
    isHeaderCentered,
    sectionHeaderAlignClass,
    splitHeaderWrapClass,
    contentWidth,
    containerClass,
    sectionFrameClass,
    mediaPosition,
    sectionHeight,
    searchPosition,
    inputStyle,
    searchLayout,
    formLayout,
    cardStyle,
    rawSidebarPosition,
    sidebarPosition,
    statsLayout,
    navStyle,
    columns,
    iconLayout,
    layoutMode,
    authorLayout,
    alignment,
    spacing,
    filterPosition,
    showBadges,
    showIndustryPills,
    sidebarWidth,
    showRoleLinks,
    collapsible,
    logoSize,
    logoSizeTokens,
    bannerPattern,
    homeBannerImage,
    bannerAppearance,
    showCategoriesGrid,
    showTrustStrip,
    showTrendingTags,
    showSecondaryCta,
    jobsLimit,
    companiesLimit,
    enableSlider,
    isTransparentHeader,
    isHeroMergedHeader,
    isDirectHeroOverlay,
    isStickyEnabled,
    isHeaderScrolled,
    headerSurfaceDark,
  };
}
