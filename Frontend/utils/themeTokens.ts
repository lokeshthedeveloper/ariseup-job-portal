export type ThemeSlug =
  | 'default-theme'
  | 'dark-theme'
  | 'light-theme'
  | 'corporate-theme'
  | 'creative'
  | 'bold'
  | 'classic'
  | 'modern'
  | 'professional';

export interface ThemeVisualProfile {
  slug: ThemeSlug;
  isDark: boolean;
  pageBgClass: string;
  sectionBgClass: string;
  altSectionBgClass: string;
  surfaceClass: string;
  cardClass: string;
  cardHoverClass: string;
  headingClass: string;
  bodyTextClass: string;
  mutedTextClass: string;
  kickerClass: string;
  badgeClass: string;
  inputClass: string;
  primaryBtnClass: string;
  secondaryBtnClass: string;
  outlineBtnClass: string;
  dividerClass: string;
  fontClass: string;
}

const PROFILES: Record<ThemeSlug, ThemeVisualProfile> = {
  'default-theme': {
    slug: 'default-theme',
    isDark: false,
    pageBgClass: 'bg-slate-50 text-slate-900',
    sectionBgClass: 'bg-white text-slate-900',
    altSectionBgClass: 'bg-slate-50 text-slate-900',
    surfaceClass: 'bg-white border border-slate-200 rounded-xl shadow-sm',
    cardClass: 'bg-white border border-slate-200 rounded-xl shadow-xs',
    cardHoverClass: 'hover:border-primary-300 hover:shadow-md transition-all duration-200',
    headingClass: 'font-bold tracking-tight text-slate-900',
    bodyTextClass: 'text-slate-700',
    mutedTextClass: 'text-slate-500',
    kickerClass: 'text-xs font-semibold uppercase tracking-wider text-primary-600',
    badgeClass: 'bg-primary-50 text-primary-700 border border-primary-100 rounded-md',
    inputClass:
      'bg-white border border-slate-300 rounded-lg text-slate-900 placeholder-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20',
    primaryBtnClass:
      'bg-primary-600 hover:bg-primary-700 text-white rounded-lg font-semibold shadow-xs transition',
    secondaryBtnClass:
      'bg-secondary-600 hover:bg-secondary-700 text-white rounded-lg font-semibold shadow-xs transition',
    outlineBtnClass:
      'bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 rounded-lg font-semibold transition',
    dividerClass: 'border-slate-200',
    fontClass: '',
  },
  'dark-theme': {
    slug: 'dark-theme',
    isDark: true,
    pageBgClass: 'bg-slate-950 text-slate-100',
    sectionBgClass: 'bg-slate-950 text-slate-100',
    altSectionBgClass: 'bg-slate-900 text-slate-100',
    surfaceClass: 'bg-slate-900/90 border border-slate-800 rounded-2xl shadow-xl',
    cardClass: 'bg-slate-900 border border-slate-800 rounded-2xl shadow-lg',
    cardHoverClass: 'hover:border-primary-500/60 hover:bg-slate-800/80 transition-all duration-200',
    headingClass: 'font-bold tracking-tight text-white',
    bodyTextClass: 'text-slate-200',
    mutedTextClass: 'text-slate-400',
    kickerClass: 'text-xs font-bold uppercase tracking-widest text-primary-400',
    badgeClass: 'bg-primary-500/15 text-primary-300 border border-primary-500/30 rounded-full',
    inputClass:
      'bg-slate-900 border border-slate-700 rounded-xl text-white placeholder-slate-400 focus:border-primary-400 focus:ring-2 focus:ring-primary-500/30',
    primaryBtnClass:
      'bg-primary-600 hover:bg-primary-500 text-white rounded-xl font-semibold shadow-lg shadow-primary-900/30 transition',
    secondaryBtnClass:
      'bg-secondary-600 hover:bg-secondary-500 text-white rounded-xl font-semibold transition',
    outlineBtnClass:
      'bg-slate-900 border border-slate-700 hover:border-slate-500 text-slate-100 rounded-xl font-semibold transition',
    dividerClass: 'border-slate-800',
    fontClass: '',
  },
  'light-theme': {
    slug: 'light-theme',
    isDark: false,
    pageBgClass: 'bg-sky-50/40 text-slate-800',
    sectionBgClass: 'bg-white text-slate-800',
    altSectionBgClass: 'bg-slate-50/70 text-slate-800',
    surfaceClass: 'bg-white/95 border border-slate-200/70 rounded-3xl shadow-xs',
    cardClass: 'bg-white border border-slate-100 rounded-3xl shadow-xs',
    cardHoverClass:
      'hover:border-primary-200 hover:shadow-md hover:-translate-y-0.5 transition-all duration-200',
    headingClass: 'font-semibold tracking-tight text-slate-800',
    bodyTextClass: 'text-slate-600',
    mutedTextClass: 'text-slate-400',
    kickerClass: 'text-xs font-medium uppercase tracking-widest text-primary-500',
    badgeClass: 'bg-primary-50 text-primary-600 border border-primary-100 rounded-full',
    inputClass:
      'bg-slate-50/80 border border-slate-200 rounded-full text-slate-800 placeholder-slate-400 focus:bg-white focus:border-primary-400 focus:ring-2 focus:ring-primary-400/20',
    primaryBtnClass:
      'bg-primary-500 hover:bg-primary-600 text-white rounded-full font-medium shadow-xs transition',
    secondaryBtnClass:
      'bg-secondary-500 hover:bg-secondary-600 text-white rounded-full font-medium transition',
    outlineBtnClass:
      'bg-white border border-slate-200 hover:border-primary-300 text-slate-700 rounded-full font-medium transition',
    dividerClass: 'border-slate-100',
    fontClass: '',
  },
  'corporate-theme': {
    slug: 'corporate-theme',
    isDark: false,
    pageBgClass: 'bg-slate-100 text-slate-900',
    sectionBgClass: 'bg-white text-slate-900',
    altSectionBgClass: 'bg-slate-100 text-slate-900',
    surfaceClass: 'bg-white border-t-4 border-t-primary-700 border border-slate-300 rounded-sm',
    cardClass: 'bg-white border border-slate-300 rounded-sm shadow-2xs',
    cardHoverClass: 'hover:border-primary-700 hover:shadow-sm transition-all duration-150',
    headingClass: 'font-bold tracking-normal text-slate-950',
    bodyTextClass: 'text-slate-700',
    mutedTextClass: 'text-slate-500',
    kickerClass: 'text-[11px] font-bold uppercase tracking-[0.2em] text-primary-700',
    badgeClass:
      'bg-slate-100 text-slate-800 border border-slate-300 rounded-xs uppercase tracking-wide',
    inputClass:
      'bg-white border border-slate-400 rounded-xs text-slate-900 placeholder-slate-500 focus:border-primary-700 focus:ring-1 focus:ring-primary-700',
    primaryBtnClass:
      'bg-primary-700 hover:bg-primary-800 text-white rounded-xs font-semibold uppercase tracking-wide text-xs transition',
    secondaryBtnClass:
      'bg-secondary-700 hover:bg-secondary-800 text-white rounded-xs font-semibold uppercase tracking-wide text-xs transition',
    outlineBtnClass:
      'bg-white border-2 border-slate-800 hover:bg-slate-900 hover:text-white text-slate-900 rounded-xs font-semibold uppercase tracking-wide text-xs transition',
    dividerClass: 'border-slate-300',
    fontClass: '',
  },
  creative: {
    slug: 'creative',
    isDark: false,
    pageBgClass: 'bg-gradient-to-b from-primary-50/40 via-white to-secondary-50/40 text-slate-900',
    sectionBgClass: 'bg-white text-slate-900',
    altSectionBgClass: 'bg-gradient-to-br from-primary-50/70 via-white to-secondary-50/70',
    surfaceClass:
      'bg-white/95 backdrop-blur-xs border-2 border-primary-100 rounded-[2rem] shadow-lg shadow-primary-500/5',
    cardClass:
      'bg-white border-2 border-primary-100/80 rounded-[1.75rem] shadow-md shadow-primary-900/5',
    cardHoverClass:
      'hover:border-secondary-400 hover:-translate-y-1 hover:shadow-xl transition-all duration-200',
    headingClass: 'font-extrabold tracking-tight text-slate-950',
    bodyTextClass: 'text-slate-700',
    mutedTextClass: 'text-slate-500',
    kickerClass: 'text-xs font-extrabold uppercase tracking-[0.18em] text-secondary-600',
    badgeClass:
      'bg-gradient-to-r from-primary-100 to-secondary-100 text-primary-800 rounded-full font-bold',
    inputClass:
      'bg-white border-2 border-primary-100 rounded-2xl text-slate-900 placeholder-slate-400 focus:border-secondary-500 focus:ring-2 focus:ring-secondary-400/20',
    primaryBtnClass:
      'bg-gradient-to-r from-primary-600 to-secondary-600 hover:from-primary-700 hover:to-secondary-700 text-white rounded-2xl font-bold shadow-md shadow-primary-500/20 transition',
    secondaryBtnClass:
      'bg-secondary-600 hover:bg-secondary-700 text-white rounded-2xl font-bold transition',
    outlineBtnClass:
      'bg-white border-2 border-primary-400 hover:bg-primary-50 text-primary-700 rounded-2xl font-bold transition',
    dividerClass: 'border-primary-100',
    fontClass: '',
  },
  bold: {
    slug: 'bold',
    isDark: false,
    pageBgClass: 'bg-amber-50/30 text-slate-950',
    sectionBgClass: 'bg-white text-slate-950',
    altSectionBgClass: 'bg-slate-950 text-white',
    surfaceClass:
      'bg-white border-4 border-slate-950 rounded-none shadow-[6px_6px_0px_0px_rgb(var(--color-primary-600))]',
    cardClass:
      'bg-white border-4 border-slate-950 rounded-none shadow-[5px_5px_0px_0px_rgba(15,23,42,1)]',
    cardHoverClass:
      'hover:-translate-x-0.5 hover:-translate-y-0.5 hover:shadow-[8px_8px_0px_0px_rgb(var(--color-primary-600))] transition-all duration-150',
    headingClass: 'font-black uppercase tracking-tight text-slate-950',
    bodyTextClass: 'text-slate-800 font-medium',
    mutedTextClass: 'text-slate-600',
    kickerClass:
      'inline-block bg-slate-950 text-white px-2.5 py-1 text-xs font-black uppercase tracking-widest',
    badgeClass:
      'bg-primary-600 text-white border-2 border-slate-950 rounded-none font-black uppercase',
    inputClass:
      'bg-white border-4 border-slate-950 rounded-none text-slate-950 font-bold placeholder-slate-400 focus:border-primary-600 focus:outline-none',
    primaryBtnClass:
      'bg-primary-600 hover:bg-primary-700 text-white border-4 border-slate-950 rounded-none font-black uppercase tracking-wider shadow-[4px_4px_0px_0px_rgba(15,23,42,1)] hover:shadow-none transition',
    secondaryBtnClass:
      'bg-secondary-600 hover:bg-secondary-700 text-white border-4 border-slate-950 rounded-none font-black uppercase tracking-wider shadow-[4px_4px_0px_0px_rgba(15,23,42,1)] transition',
    outlineBtnClass:
      'bg-white border-4 border-slate-950 hover:bg-slate-950 hover:text-white text-slate-950 rounded-none font-black uppercase tracking-wider transition',
    dividerClass: 'border-slate-950 border-t-4',
    fontClass: '',
  },
  classic: {
    slug: 'classic',
    isDark: false,
    pageBgClass: 'bg-stone-50 text-stone-900',
    sectionBgClass: 'bg-stone-50 text-stone-900',
    altSectionBgClass: 'bg-white text-stone-900',
    surfaceClass: 'bg-white border-2 border-stone-300 rounded-md shadow-xs',
    cardClass: 'bg-white border border-stone-300 rounded-md shadow-2xs',
    cardHoverClass: 'hover:border-primary-700 hover:shadow-md transition-all duration-200',
    headingClass: 'font-serif font-bold tracking-normal text-stone-900',
    bodyTextClass: 'text-stone-700 leading-relaxed',
    mutedTextClass: 'text-stone-500',
    kickerClass: 'text-xs font-serif italic tracking-wider text-primary-700',
    badgeClass: 'bg-stone-100 text-stone-800 border border-stone-300 rounded-sm font-serif',
    inputClass:
      'bg-white border border-stone-400 rounded-md text-stone-900 placeholder-stone-400 focus:border-primary-700 focus:ring-1 focus:ring-primary-700',
    primaryBtnClass:
      'bg-primary-700 hover:bg-primary-800 text-white rounded-md font-serif font-semibold shadow-xs transition',
    secondaryBtnClass:
      'bg-secondary-700 hover:bg-secondary-800 text-white rounded-md font-serif font-semibold transition',
    outlineBtnClass:
      'bg-transparent border-2 border-stone-700 hover:bg-stone-800 hover:text-white text-stone-800 rounded-md font-serif font-semibold transition',
    dividerClass: 'border-stone-300',
    fontClass: '',
  },
  modern: {
    slug: 'modern',
    isDark: false,
    pageBgClass: 'bg-zinc-50 text-zinc-900',
    sectionBgClass: 'bg-white text-zinc-900',
    altSectionBgClass: 'bg-zinc-50 text-zinc-900',
    surfaceClass: 'bg-white border border-zinc-200/80 rounded-2xl shadow-lg shadow-zinc-200/40',
    cardClass: 'bg-white border border-zinc-200/90 rounded-2xl shadow-xs',
    cardHoverClass:
      'hover:border-primary-400 hover:shadow-lg hover:shadow-primary-500/10 hover:-translate-y-0.5 transition-all duration-200',
    headingClass: 'font-extrabold tracking-tight text-zinc-950',
    bodyTextClass: 'text-zinc-600',
    mutedTextClass: 'text-zinc-400',
    kickerClass:
      'inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-primary-600 bg-primary-50 px-3 py-1 rounded-full',
    badgeClass: 'bg-zinc-100 text-zinc-800 border border-zinc-200 rounded-full font-medium',
    inputClass:
      'bg-zinc-50 border border-zinc-200 rounded-xl text-zinc-900 placeholder-zinc-400 focus:bg-white focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20',
    primaryBtnClass:
      'bg-primary-600 hover:bg-primary-700 text-white rounded-xl font-semibold shadow-sm shadow-primary-500/25 transition',
    secondaryBtnClass:
      'bg-zinc-900 hover:bg-zinc-800 text-white rounded-xl font-semibold transition',
    outlineBtnClass:
      'bg-white border border-zinc-200 hover:border-primary-400 text-zinc-800 rounded-xl font-semibold transition',
    dividerClass: 'border-zinc-200/80',
    fontClass: '',
  },
  professional: {
    slug: 'professional',
    isDark: false,
    pageBgClass: 'bg-slate-50 text-slate-900',
    sectionBgClass: 'bg-white text-slate-900',
    altSectionBgClass: 'bg-slate-900 text-white',
    surfaceClass:
      'bg-white border border-slate-200 rounded-lg shadow-md border-l-4 border-l-primary-600',
    cardClass: 'bg-white border border-slate-200 rounded-lg shadow-xs',
    cardHoverClass: 'hover:border-primary-500 hover:shadow-md transition-all duration-200',
    headingClass: 'font-bold tracking-tight text-slate-900',
    bodyTextClass: 'text-slate-600',
    mutedTextClass: 'text-slate-500',
    kickerClass: 'text-xs font-bold uppercase tracking-[0.16em] text-secondary-700',
    badgeClass: 'bg-primary-50 text-primary-800 border border-primary-200 rounded font-semibold',
    inputClass:
      'bg-white border border-slate-300 rounded-lg text-slate-900 placeholder-slate-400 focus:border-primary-600 focus:ring-2 focus:ring-primary-600/20',
    primaryBtnClass:
      'bg-primary-700 hover:bg-primary-800 text-white rounded-lg font-semibold shadow-xs transition',
    secondaryBtnClass:
      'bg-slate-800 hover:bg-slate-900 text-white rounded-lg font-semibold transition',
    outlineBtnClass:
      'bg-white border border-slate-300 hover:border-primary-600 hover:text-primary-700 text-slate-700 rounded-lg font-semibold transition',
    dividerClass: 'border-slate-200',
    fontClass: '',
  },
};

const THEME_SLUG_ALIASES: Record<string, ThemeSlug> = {
  default: 'default-theme',
  dark: 'dark-theme',
  light: 'light-theme',
  corporate: 'corporate-theme',
};

export function normalizeThemeSlug(slug?: string | null): ThemeSlug {
  if (!slug) return 'default-theme';
  const cleaned = slug.trim().toLowerCase();
  const aliased = THEME_SLUG_ALIASES[cleaned] || cleaned;
  if (aliased in PROFILES) return aliased as ThemeSlug;
  return 'default-theme';
}

export function getThemeProfile(slug?: string | null): ThemeVisualProfile {
  return PROFILES[normalizeThemeSlug(slug)];
}

export type SectionWidthPreset =
  'inherit' | 'full' | 'fluid' | 'wide' | 'boxed' | 'standard' | 'contained' | 'narrow' | 'compact';

export type ResolvedSectionWidth = Exclude<SectionWidthPreset, 'inherit'>;

export const SECTION_WIDTH_CLASSES: Record<ResolvedSectionWidth, string> = {
  full: 'section-width-full',
  fluid: 'section-width-fluid',
  wide: 'section-width-wide',
  boxed: 'section-width-boxed',
  standard: 'section-width-standard',
  contained: 'section-width-contained',
  narrow: 'section-width-narrow',
  compact: 'section-width-compact',
};

export function resolveWidthPreset(
  layoutStructure?: string | null,
  contentWidth?: string | null,
): ResolvedSectionWidth {
  const normalizedWidth = (contentWidth || '').trim().toLowerCase();
  if (normalizedWidth && normalizedWidth !== 'inherit' && normalizedWidth !== 'auto') {
    switch (normalizedWidth) {
      case 'full':
      case 'fluid':
      case 'wide':
      case 'boxed':
      case 'standard':
      case 'contained':
      case 'narrow':
      case 'compact':
        return normalizedWidth;
    }
  }

  switch ((layoutStructure || '').trim().toLowerCase()) {
    case 'full':
      return 'full';
    case 'fluid':
      return 'fluid';
    case 'wide':
    case 'startup':
      return 'wide';
    case 'boxed':
      return 'boxed';
    case 'contained':
    case 'corporate':
      return 'contained';
    case 'narrow':
      return 'narrow';
    case 'compact':
      return 'compact';
    case 'modern':
    case 'standard':
    case 'default':
    default:
      return 'standard';
  }
}

export function getLayoutContainerClass(
  layoutStructure?: string | null,
  contentWidth?: string | null,
): string {
  return SECTION_WIDTH_CLASSES[resolveWidthPreset(layoutStructure, contentWidth)];
}

export function getSectionFrameClass(
  layoutStructure?: string | null,
  contentWidth?: string | null,
): string {
  return resolveWidthPreset(layoutStructure, contentWidth) === 'boxed' ? 'section-boxed-frame' : '';
}

export function getSectionSpacingClass(spacing?: string | null): string {
  switch (spacing) {
    case 'compact':
      return 'py-8 md:py-10';
    case 'spacious':
      return 'py-20 md:py-28';
    default:
      return 'py-12 md:py-16';
  }
}

export function getGridColumnsClass(columns?: string | number | null): string {
  switch (String(columns || '3')) {
    case '2':
      return 'grid-cols-1 md:grid-cols-2';
    case '4':
      return 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4';
    default:
      return 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3';
  }
}

export function getInputVariantClass(
  inputStyle: string | undefined,
  fallbackClass: string,
): string {
  if (inputStyle === 'pill') {
    return `${fallbackClass} !rounded-full`;
  }
  if (inputStyle === 'square') {
    return `${fallbackClass} !rounded-none`;
  }
  if (inputStyle === 'rounded') {
    return `${fallbackClass} !rounded-xl`;
  }
  return fallbackClass;
}

export function getButtonVariantClass(
  buttonStyle: string | undefined,
  themeSlug?: string | null,
): string {
  const profile = getThemeProfile(themeSlug);
  if (buttonStyle === 'pill') {
    return 'bg-primary-600 hover:bg-primary-700 text-white rounded-full font-semibold transition shadow-xs';
  }
  if (buttonStyle === 'outline') {
    return profile.outlineBtnClass;
  }
  if (buttonStyle === 'sharp') {
    return 'bg-primary-600 hover:bg-primary-700 text-white rounded-none font-bold uppercase tracking-wider transition';
  }
  if (buttonStyle === 'solid') {
    return 'bg-primary-600 hover:bg-primary-700 text-white rounded-lg font-semibold transition shadow-xs';
  }
  return profile.primaryBtnClass;
}

export function getCardVariantClass(
  cardStyle: string | undefined,
  themeSlug?: string | null,
): string {
  const profile = getThemeProfile(themeSlug);
  if (cardStyle === 'flat') {
    return profile.isDark
      ? 'bg-slate-900/60 border border-slate-800 rounded-xl shadow-none'
      : 'bg-slate-50 border border-slate-200/70 rounded-xl shadow-none';
  }
  if (cardStyle === 'bordered') {
    return profile.isDark
      ? 'bg-slate-900 border-2 border-slate-700 rounded-xl shadow-none'
      : 'bg-white border-2 border-slate-300 rounded-xl shadow-none';
  }
  if (cardStyle === 'glass') {
    return profile.isDark
      ? 'bg-slate-900/75 backdrop-blur-md border border-white/15 rounded-2xl shadow-xl'
      : 'bg-white/85 backdrop-blur-md border border-white/60 rounded-2xl shadow-lg';
  }
  if (cardStyle === 'elevated') {
    return profile.isDark
      ? 'bg-slate-900 border border-slate-800 rounded-2xl shadow-2xl'
      : 'bg-white border border-slate-100 rounded-2xl shadow-lg';
  }
  return profile.cardClass;
}

export function getFontStylesheetUrl(fontFamily?: string | null): string {
  const font = (fontFamily || 'Plus Jakarta Sans').trim();
  const families = new Set<string>([
    'Plus Jakarta Sans:wght@400;500;600;700;800',
    'Inter:wght@400;500;600;700;800',
    'Poppins:wght@400;500;600;700;800',
    'Roboto:wght@400;500;700;900',
    'Merriweather:ital,wght@0,400;0,700;1,400',
    'Playfair Display:ital,wght@0,600;0,700;1,600',
  ]);

  const knownKeys = new Set([
    'Plus Jakarta Sans',
    'Inter',
    'Poppins',
    'Roboto',
    'Merriweather',
    'Playfair Display',
  ]);

  if (!knownKeys.has(font) && font.length > 0 && font.length <= 60) {
    families.add(`${encodeURIComponent(font).replace(/%20/g, '+')}:wght@400;500;600;700`);
  }

  const query = Array.from(families)
    .map((f) => `family=${f.replace(/ /g, '+')}`)
    .join('&');

  return `https://fonts.googleapis.com/css2?${query}&display=swap`;
}

export function getHeaderPaddingClass(height?: string | null): string {
  if (height === 'compact') return 'py-2.5';
  if (height === 'tall') return 'py-6';
  return 'py-4';
}

export function getHeroPaddingClass(height?: string | null): string {
  if (height === 'compact') return 'py-12 md:py-16';
  if (height === 'tall') return 'py-28 md:py-36';
  return 'py-20 md:py-24';
}

export function getNavSizeClass(size?: string | null): string {
  if (size === 'sm') return 'text-xs';
  if (size === 'lg') return 'text-base';
  return 'text-sm';
}

export function getNavGapClass(spacing?: string | null): string {
  if (spacing === 'tight') return 'gap-3';
  if (spacing === 'relaxed') return 'gap-8';
  return 'gap-6';
}

export function getSidebarWidthClass(width?: string | null, collapsed = false): string {
  if (collapsed) return 'lg:w-16';
  if (width === 'compact') return 'lg:w-56';
  if (width === 'wide') return 'lg:w-72';
  return 'lg:w-64';
}

export function getFooterGridClass(colLayout?: string | null): string {
  if (colLayout === '2_col') return 'grid-cols-1 md:grid-cols-2';
  if (colLayout === '4_col') return 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-5';
  return 'grid-cols-1 md:grid-cols-4';
}

export function getEstimatedHeaderHeight(
  themeSlug?: string,
  headerHeight?: string | null,
  logoSize?: string | null,
): number {
  const twoRow = themeSlug === 'classic' || themeSlug === 'corporate-theme';
  let base = twoRow ? 116 : 74;
  if (headerHeight === 'compact') base = twoRow ? 102 : 62;
  if (headerHeight === 'tall') base = twoRow ? 134 : 90;
  if (logoSize === 'large') base += 14;
  return base;
}
