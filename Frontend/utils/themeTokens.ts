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

export type WorkspaceNavMode =
  | 'left-rail'
  | 'obsidian-command'
  | 'floating-topbar'
  | 'enterprise-tabs'
  | 'studio-tabs'
  | 'brutalist-blocks'
  | 'editorial-masthead'
  | 'compact-rail'
  | 'executive-dock';

export type ViewAllVariant =
  | 'arrow-link'
  | 'terminal-glow'
  | 'pastel-pill'
  | 'square-registry'
  | 'gradient-pill'
  | 'brutalist-block'
  | 'serif-underline'
  | 'mono-chip'
  | 'outlined-btn';

export interface ThemeVisualProfile {
  slug: ThemeSlug;
  identityName: string;
  isDark: boolean;
  workspaceNavMode: WorkspaceNavMode;
  layoutDensity: 'airy' | 'balanced' | 'compact' | 'editorial';
  viewAllVariant: ViewAllVariant;
  viewAllClass: string;
  pageBgClass: string;
  sectionBgClass: string;
  altSectionBgClass: string;
  surfaceClass: string;
  cardClass: string;
  cardHoverClass: string;
  subPanelClass: string;
  modalSurfaceClass: string;
  dropdownSurfaceClass: string;
  tableWrapClass: string;
  tableHeaderClass: string;
  tableRowClass: string;
  headingClass: string;
  bodyTextClass: string;
  mutedTextClass: string;
  kickerClass: string;
  badgeClass: string;
  codeChipClass: string;
  inputClass: string;
  selectClass: string;
  textareaClass: string;
  pillInputClass: string;
  checkboxClass: string;
  dropzoneClass: string;
  otpBoxClass: string;
  spotlightCardClass: string;
  primaryBtnClass: string;
  secondaryBtnClass: string;
  outlineBtnClass: string;
  ghostBtnClass: string;
  dangerBtnClass: string;
  iconBtnClass: string;
  tabActiveClass: string;
  tabInactiveClass: string;
  navActiveClass: string;
  navInactiveClass: string;
  statusSuccessClass: string;
  statusWarningClass: string;
  statusDangerClass: string;
  statusInfoClass: string;
  statusNeutralClass: string;
  bannerSuccessClass: string;
  bannerErrorClass: string;
  bannerWarningClass: string;
  bannerInfoClass: string;
  skeletonClass: string;
  dividerClass: string;
  motionClass: string;
  fontClass: string;
}

const PROFILES: Record<ThemeSlug, ThemeVisualProfile> = {
  'default-theme': {
    slug: 'default-theme',
    identityName: 'Minimal Modern',
    isDark: false,
    workspaceNavMode: 'left-rail',
    layoutDensity: 'balanced',
    viewAllVariant: 'arrow-link',
    viewAllClass:
      'inline-flex items-center gap-1.5 text-sm font-semibold text-primary-600 hover:text-primary-700 group transition-colors duration-150',
    pageBgClass: 'bg-slate-50 text-slate-900',
    sectionBgClass: 'bg-white text-slate-900',
    altSectionBgClass: 'bg-slate-50 text-slate-900',
    surfaceClass: 'bg-white border border-slate-200 rounded-xl shadow-xs',
    cardClass: 'bg-white border border-slate-200/90 rounded-xl shadow-2xs',
    cardHoverClass:
      'hover:border-primary-300 hover:shadow-md hover:-translate-y-0.5 transition-all duration-200',
    subPanelClass: 'bg-slate-50/90 border border-slate-200/80 rounded-lg text-slate-800',
    modalSurfaceClass: 'bg-white border border-slate-200 rounded-2xl shadow-2xl text-slate-900',
    dropdownSurfaceClass: 'bg-white border border-slate-200 rounded-xl shadow-lg text-slate-700',
    tableWrapClass: 'bg-white border border-slate-200 rounded-xl overflow-hidden shadow-2xs',
    tableHeaderClass:
      'bg-slate-50 border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500',
    tableRowClass: 'border-b border-slate-100 hover:bg-slate-50/80 transition-colors duration-150',
    headingClass: 'font-bold tracking-tight text-slate-900',
    bodyTextClass: 'text-slate-700',
    mutedTextClass: 'text-slate-500',
    kickerClass: 'text-xs font-semibold uppercase tracking-wider text-primary-600',
    badgeClass: 'bg-primary-50 text-primary-700 border border-primary-100 rounded-md',
    codeChipClass:
      'font-mono text-xs bg-slate-100 text-slate-700 border border-slate-200 px-2 py-0.5 rounded-md',
    inputClass:
      'bg-white border border-slate-300 rounded-lg text-slate-900 placeholder-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 outline-none transition',
    selectClass:
      'bg-white border border-slate-300 rounded-lg text-slate-900 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 outline-none transition',
    textareaClass:
      'bg-white border border-slate-300 rounded-lg text-slate-900 placeholder-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 outline-none transition',
    pillInputClass:
      'bg-white border border-slate-300 rounded-full text-slate-900 placeholder-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 outline-none transition',
    checkboxClass: 'rounded border-slate-300 text-primary-600 focus:ring-primary-500',
    dropzoneClass:
      'border-2 border-dashed border-slate-300 bg-slate-50/70 hover:border-primary-500 hover:bg-primary-50/30 rounded-xl transition-colors',
    otpBoxClass:
      'w-11 h-12 sm:w-12 sm:h-14 text-center text-lg font-bold bg-white border border-slate-300 rounded-xl text-slate-900 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 outline-none transition',
    spotlightCardClass:
      'bg-gradient-to-br from-primary-600 to-secondary-700 text-white rounded-2xl shadow-lg shadow-primary-900/15',
    primaryBtnClass:
      'bg-primary-600 hover:bg-primary-700 text-white rounded-lg font-semibold shadow-xs transition-all duration-150 cursor-pointer',
    secondaryBtnClass:
      'bg-secondary-600 hover:bg-secondary-700 text-white rounded-lg font-semibold shadow-xs transition-all duration-150 cursor-pointer',
    outlineBtnClass:
      'bg-white border border-slate-300 hover:bg-slate-50 hover:border-slate-400 text-slate-700 rounded-lg font-semibold transition-all duration-150 cursor-pointer',
    ghostBtnClass:
      'bg-transparent hover:bg-slate-100 text-slate-700 rounded-lg font-semibold transition-colors duration-150 cursor-pointer',
    dangerBtnClass:
      'bg-rose-600 hover:bg-rose-700 text-white rounded-lg font-semibold transition-colors duration-150 cursor-pointer',
    iconBtnClass:
      'p-2 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-primary-600 transition cursor-pointer',
    tabActiveClass:
      'bg-primary-600 text-white border border-primary-600 rounded-lg font-semibold shadow-2xs',
    tabInactiveClass:
      'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50 rounded-lg font-semibold',
    navActiveClass:
      'bg-primary-50 text-primary-700 border border-primary-200 rounded-lg font-semibold',
    navInactiveClass:
      'text-slate-600 hover:bg-slate-100 hover:text-slate-900 rounded-lg font-medium',
    statusSuccessClass: 'bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-full',
    statusWarningClass: 'bg-amber-50 text-amber-800 border border-amber-200 rounded-full',
    statusDangerClass: 'bg-rose-50 text-rose-700 border border-rose-200 rounded-full',
    statusInfoClass: 'bg-sky-50 text-sky-700 border border-sky-200 rounded-full',
    statusNeutralClass: 'bg-slate-100 text-slate-700 border border-slate-200 rounded-full',
    bannerSuccessClass:
      'rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 px-4 py-3 text-sm font-medium',
    bannerErrorClass:
      'rounded-xl border border-rose-200 bg-rose-50 text-rose-700 px-4 py-3 text-sm font-medium',
    bannerWarningClass:
      'rounded-xl border border-amber-200 bg-amber-50 text-amber-900 px-4 py-3 text-sm font-medium',
    bannerInfoClass:
      'rounded-xl border border-primary-200 bg-primary-50 text-primary-800 px-4 py-3 text-sm font-medium',
    skeletonClass: 'bg-slate-200/80 rounded-lg animate-pulse',
    dividerClass: 'border-slate-200',
    motionClass: 'transition-all duration-150 ease-out',
    fontClass: '',
  },
  'dark-theme': {
    slug: 'dark-theme',
    identityName: 'Dark Command',
    isDark: true,
    workspaceNavMode: 'obsidian-command',
    layoutDensity: 'balanced',
    viewAllVariant: 'terminal-glow',
    viewAllClass:
      'inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-primary-500/15 border border-primary-500/35 text-xs font-mono font-semibold text-primary-300 hover:bg-primary-500/25 hover:border-primary-400 transition-all duration-200',
    pageBgClass: 'bg-slate-950 text-slate-100',
    sectionBgClass: 'bg-slate-950 text-slate-100',
    altSectionBgClass: 'bg-slate-900 text-slate-100',
    surfaceClass: 'bg-slate-900/95 border border-slate-800 rounded-2xl shadow-xl shadow-black/40',
    cardClass: 'bg-slate-900 border border-slate-800 rounded-2xl shadow-lg shadow-black/30',
    cardHoverClass:
      'hover:border-primary-500/60 hover:bg-slate-900 hover:shadow-primary-950/50 transition-all duration-200',
    subPanelClass: 'bg-slate-950/90 border border-slate-800 rounded-xl text-slate-200',
    modalSurfaceClass:
      'bg-slate-900 border border-slate-700 rounded-2xl shadow-2xl shadow-black/70 text-slate-100',
    dropdownSurfaceClass:
      'bg-slate-900 border border-slate-700 rounded-xl shadow-2xl text-slate-200',
    tableWrapClass: 'bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-xl',
    tableHeaderClass:
      'bg-slate-950/80 border-b border-slate-800 text-xs font-mono uppercase tracking-wider text-slate-400',
    tableRowClass:
      'border-b border-slate-800/80 hover:bg-slate-800/60 transition-colors duration-150',
    headingClass: 'font-bold tracking-tight text-white',
    bodyTextClass: 'text-slate-200',
    mutedTextClass: 'text-slate-400',
    kickerClass: 'text-xs font-mono font-bold uppercase tracking-widest text-primary-400',
    badgeClass: 'bg-primary-500/15 text-primary-300 border border-primary-500/30 rounded-full',
    codeChipClass:
      'font-mono text-xs bg-slate-950 text-primary-300 border border-slate-700 px-2.5 py-0.5 rounded-lg',
    inputClass:
      'bg-slate-950 border border-slate-700 rounded-xl text-white placeholder-slate-500 focus:border-primary-400 focus:ring-2 focus:ring-primary-500/30 outline-none transition',
    selectClass:
      'bg-slate-950 border border-slate-700 rounded-xl text-white focus:border-primary-400 focus:ring-2 focus:ring-primary-500/30 outline-none transition',
    textareaClass:
      'bg-slate-950 border border-slate-700 rounded-xl text-white placeholder-slate-500 focus:border-primary-400 focus:ring-2 focus:ring-primary-500/30 outline-none transition',
    pillInputClass:
      'bg-slate-950 border border-slate-700 rounded-full text-white placeholder-slate-500 focus:border-primary-400 focus:ring-2 focus:ring-primary-500/30 outline-none transition',
    checkboxClass: 'rounded border-slate-600 bg-slate-950 text-primary-500 focus:ring-primary-500',
    dropzoneClass:
      'border-2 border-dashed border-slate-700 bg-slate-950/70 hover:border-primary-400 hover:bg-slate-900 rounded-2xl transition-colors',
    otpBoxClass:
      'w-11 h-12 sm:w-12 sm:h-14 text-center text-lg font-mono font-bold bg-slate-950 border border-slate-700 rounded-xl text-primary-300 focus:border-primary-400 focus:ring-2 focus:ring-primary-500/30 outline-none transition',
    spotlightCardClass:
      'bg-gradient-to-br from-slate-900 via-primary-950/80 to-slate-950 border border-primary-500/40 text-white rounded-2xl shadow-xl shadow-black/40',
    primaryBtnClass:
      'bg-primary-600 hover:bg-primary-500 text-white rounded-xl font-semibold shadow-lg shadow-primary-900/40 transition-all duration-200 cursor-pointer',
    secondaryBtnClass:
      'bg-secondary-600 hover:bg-secondary-500 text-white rounded-xl font-semibold transition-all duration-200 cursor-pointer',
    outlineBtnClass:
      'bg-slate-900 border border-slate-700 hover:border-primary-400 hover:text-white text-slate-200 rounded-xl font-semibold transition-all duration-200 cursor-pointer',
    ghostBtnClass:
      'bg-transparent hover:bg-slate-800 text-slate-300 hover:text-white rounded-xl font-semibold transition-colors duration-200 cursor-pointer',
    dangerBtnClass:
      'bg-rose-600/90 hover:bg-rose-500 text-white rounded-xl font-semibold transition-colors duration-200 cursor-pointer',
    iconBtnClass:
      'p-2 rounded-xl border border-slate-700 bg-slate-900 text-slate-300 hover:border-primary-500 hover:text-white transition cursor-pointer',
    tabActiveClass:
      'bg-primary-600 text-white border border-primary-500 rounded-xl font-semibold shadow-md shadow-primary-950/50',
    tabInactiveClass:
      'bg-slate-900 text-slate-300 border border-slate-800 hover:border-slate-600 rounded-xl font-semibold',
    navActiveClass:
      'bg-primary-500/20 text-primary-300 border border-primary-500/40 rounded-xl font-semibold shadow-sm',
    navInactiveClass:
      'text-slate-300 hover:bg-slate-800/80 hover:text-white border border-transparent rounded-xl font-medium',
    statusSuccessClass:
      'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30 rounded-full',
    statusWarningClass: 'bg-amber-500/15 text-amber-300 border border-amber-500/30 rounded-full',
    statusDangerClass: 'bg-rose-500/15 text-rose-300 border border-rose-500/30 rounded-full',
    statusInfoClass: 'bg-sky-500/15 text-sky-300 border border-sky-500/30 rounded-full',
    statusNeutralClass: 'bg-slate-800 text-slate-300 border border-slate-700 rounded-full',
    bannerSuccessClass:
      'rounded-xl border border-emerald-500/35 bg-emerald-950/70 text-emerald-200 px-4 py-3 text-sm font-medium',
    bannerErrorClass:
      'rounded-xl border border-rose-500/40 bg-rose-950/70 text-rose-200 px-4 py-3 text-sm font-medium',
    bannerWarningClass:
      'rounded-xl border border-amber-500/40 bg-amber-950/70 text-amber-200 px-4 py-3 text-sm font-medium',
    bannerInfoClass:
      'rounded-xl border border-primary-500/40 bg-primary-950/70 text-primary-200 px-4 py-3 text-sm font-medium',
    skeletonClass: 'bg-slate-800 rounded-xl animate-pulse',
    dividerClass: 'border-slate-800',
    motionClass: 'transition-all duration-200 ease-out',
    fontClass: '',
  },
  'light-theme': {
    slug: 'light-theme',
    identityName: 'Glass Airy',
    isDark: false,
    workspaceNavMode: 'floating-topbar',
    layoutDensity: 'airy',
    viewAllVariant: 'pastel-pill',
    viewAllClass:
      'inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full bg-primary-50/90 hover:bg-primary-600 text-primary-700 hover:text-white text-xs font-semibold border border-primary-100 transition-all duration-200',
    pageBgClass: 'bg-gradient-to-br from-sky-50/80 via-slate-50/40 to-indigo-50/60 text-slate-800',
    sectionBgClass: 'bg-white/85 backdrop-blur-md text-slate-800',
    altSectionBgClass: 'bg-sky-50/40 text-slate-800',
    surfaceClass:
      'bg-white/90 backdrop-blur-xl border border-white/80 ring-1 ring-slate-200/70 rounded-3xl shadow-sm',
    cardClass: 'bg-white/95 backdrop-blur-md border border-slate-200/70 rounded-3xl shadow-xs',
    cardHoverClass:
      'hover:border-primary-200 hover:shadow-lg hover:shadow-sky-500/10 hover:-translate-y-0.5 transition-all duration-200',
    subPanelClass: 'bg-sky-50/60 border border-sky-100/90 rounded-2xl text-slate-700',
    modalSurfaceClass:
      'bg-white/95 backdrop-blur-xl border border-sky-100 rounded-3xl shadow-2xl text-slate-800',
    dropdownSurfaceClass:
      'bg-white/95 backdrop-blur-xl border border-slate-200/70 rounded-2xl shadow-xl text-slate-700',
    tableWrapClass:
      'bg-white/90 backdrop-blur-md border border-slate-200/70 rounded-3xl overflow-hidden shadow-xs',
    tableHeaderClass:
      'bg-sky-50/50 border-b border-slate-100 text-xs font-semibold uppercase tracking-wider text-slate-500',
    tableRowClass: 'border-b border-slate-100/80 hover:bg-sky-50/40 transition-colors duration-150',
    headingClass: 'font-semibold tracking-tight text-slate-800',
    bodyTextClass: 'text-slate-600',
    mutedTextClass: 'text-slate-400',
    kickerClass: 'text-xs font-semibold uppercase tracking-widest text-primary-500',
    badgeClass: 'bg-primary-50 text-primary-600 border border-primary-100 rounded-full',
    codeChipClass:
      'font-mono text-xs bg-sky-50 text-primary-700 border border-sky-100 px-2.5 py-0.5 rounded-full',
    inputClass:
      'bg-white/90 border border-slate-200 rounded-full text-slate-800 placeholder-slate-400 focus:bg-white focus:border-primary-400 focus:ring-2 focus:ring-primary-400/20 outline-none transition',
    selectClass:
      'bg-white/90 border border-slate-200 rounded-full text-slate-800 focus:bg-white focus:border-primary-400 focus:ring-2 focus:ring-primary-400/20 outline-none transition',
    textareaClass:
      'bg-white/90 border border-slate-200 rounded-2xl text-slate-800 placeholder-slate-400 focus:bg-white focus:border-primary-400 focus:ring-2 focus:ring-primary-400/20 outline-none transition',
    pillInputClass:
      'bg-white/95 border border-slate-200 rounded-full text-slate-800 placeholder-slate-400 focus:bg-white focus:border-primary-400 focus:ring-2 focus:ring-primary-400/20 outline-none transition',
    checkboxClass: 'rounded-full border-slate-300 text-primary-500 focus:ring-primary-400',
    dropzoneClass:
      'border-2 border-dashed border-sky-200 bg-sky-50/50 hover:border-primary-400 hover:bg-sky-50 rounded-3xl transition-colors',
    otpBoxClass:
      'w-11 h-12 sm:w-12 sm:h-14 text-center text-lg font-semibold bg-white border border-slate-200 rounded-2xl text-slate-800 focus:border-primary-400 focus:ring-2 focus:ring-primary-400/20 shadow-xs outline-none transition',
    spotlightCardClass:
      'bg-gradient-to-br from-primary-500 via-primary-600 to-secondary-500 text-white rounded-3xl shadow-lg shadow-primary-500/20',
    primaryBtnClass:
      'bg-primary-500 hover:bg-primary-600 text-white rounded-full font-medium shadow-sm shadow-primary-500/20 transition-all duration-200 cursor-pointer',
    secondaryBtnClass:
      'bg-secondary-500 hover:bg-secondary-600 text-white rounded-full font-medium transition-all duration-200 cursor-pointer',
    outlineBtnClass:
      'bg-white/90 border border-slate-200 hover:border-primary-300 hover:bg-sky-50/40 text-slate-700 rounded-full font-medium transition-all duration-200 cursor-pointer',
    ghostBtnClass:
      'bg-transparent hover:bg-sky-50 text-slate-600 hover:text-primary-600 rounded-full font-medium transition cursor-pointer',
    dangerBtnClass:
      'bg-rose-500 hover:bg-rose-600 text-white rounded-full font-medium transition cursor-pointer',
    iconBtnClass:
      'p-2 rounded-full border border-slate-200 bg-white/90 text-slate-600 hover:text-primary-600 hover:border-primary-300 transition cursor-pointer',
    tabActiveClass:
      'bg-primary-500 text-white rounded-full font-medium shadow-sm shadow-primary-500/25',
    tabInactiveClass:
      'bg-white/80 text-slate-600 border border-slate-200/80 hover:bg-sky-50 rounded-full font-medium',
    navActiveClass: 'bg-primary-500 text-white rounded-full font-medium shadow-xs',
    navInactiveClass:
      'bg-white/70 text-slate-600 hover:bg-white hover:text-primary-600 border border-slate-200/60 rounded-full font-medium',
    statusSuccessClass: 'bg-emerald-50 text-emerald-700 border border-emerald-100 rounded-full',
    statusWarningClass: 'bg-amber-50 text-amber-700 border border-amber-100 rounded-full',
    statusDangerClass: 'bg-rose-50 text-rose-700 border border-rose-100 rounded-full',
    statusInfoClass: 'bg-sky-50 text-sky-700 border border-sky-100 rounded-full',
    statusNeutralClass: 'bg-slate-100/80 text-slate-600 border border-slate-200 rounded-full',
    bannerSuccessClass:
      'rounded-3xl border border-emerald-200/80 bg-emerald-50/90 text-emerald-800 px-5 py-3.5 text-sm font-medium',
    bannerErrorClass:
      'rounded-3xl border border-rose-200/80 bg-rose-50/90 text-rose-700 px-5 py-3.5 text-sm font-medium',
    bannerWarningClass:
      'rounded-3xl border border-amber-200/80 bg-amber-50/90 text-amber-900 px-5 py-3.5 text-sm font-medium',
    bannerInfoClass:
      'rounded-3xl border border-sky-200/80 bg-sky-50/90 text-sky-800 px-5 py-3.5 text-sm font-medium',
    skeletonClass: 'bg-sky-100/80 rounded-2xl animate-pulse',
    dividerClass: 'border-slate-100',
    motionClass: 'transition-all duration-200 ease-out',
    fontClass: '',
  },
  'corporate-theme': {
    slug: 'corporate-theme',
    identityName: 'Elegant Corporate',
    isDark: false,
    workspaceNavMode: 'enterprise-tabs',
    layoutDensity: 'compact',
    viewAllVariant: 'square-registry',
    viewAllClass:
      'inline-flex items-center gap-2 px-3 py-1.5 border border-slate-800 text-slate-900 hover:bg-slate-900 hover:text-white text-[11px] font-bold uppercase tracking-widest rounded-xs transition-colors duration-150',
    pageBgClass: 'bg-slate-100 text-slate-900',
    sectionBgClass: 'bg-white text-slate-900',
    altSectionBgClass: 'bg-slate-100 text-slate-900',
    surfaceClass: 'bg-white border-t-4 border-t-primary-700 border border-slate-300 rounded-xs',
    cardClass: 'bg-white border border-slate-300 rounded-xs shadow-2xs',
    cardHoverClass: 'hover:border-primary-700 hover:shadow-sm transition-all duration-150',
    subPanelClass: 'bg-slate-50 border border-slate-300 rounded-xs text-slate-800',
    modalSurfaceClass:
      'bg-white border-t-4 border-t-primary-700 border border-slate-400 rounded-xs shadow-2xl text-slate-900',
    dropdownSurfaceClass: 'bg-white border border-slate-300 rounded-xs shadow-lg text-slate-800',
    tableWrapClass: 'bg-white border border-slate-300 rounded-xs overflow-hidden',
    tableHeaderClass:
      'bg-slate-100 border-b-2 border-slate-300 text-[11px] font-bold uppercase tracking-wider text-slate-700',
    tableRowClass: 'border-b border-slate-200 hover:bg-slate-50 transition-colors duration-100',
    headingClass: 'font-bold tracking-normal text-slate-950',
    bodyTextClass: 'text-slate-700',
    mutedTextClass: 'text-slate-500',
    kickerClass: 'text-[11px] font-bold uppercase tracking-[0.2em] text-primary-700',
    badgeClass:
      'bg-slate-100 text-slate-800 border border-slate-300 rounded-xs uppercase tracking-wide',
    codeChipClass:
      'font-mono text-[11px] bg-slate-100 text-slate-800 border border-slate-300 px-2 py-0.5 rounded-xs',
    inputClass:
      'bg-white border border-slate-400 rounded-xs text-slate-900 placeholder-slate-500 focus:border-primary-700 focus:ring-1 focus:ring-primary-700 outline-none transition',
    selectClass:
      'bg-white border border-slate-400 rounded-xs text-slate-900 focus:border-primary-700 focus:ring-1 focus:ring-primary-700 outline-none transition',
    textareaClass:
      'bg-white border border-slate-400 rounded-xs text-slate-900 placeholder-slate-500 focus:border-primary-700 focus:ring-1 focus:ring-primary-700 outline-none transition',
    pillInputClass:
      'bg-white border border-slate-400 rounded-xs text-slate-900 placeholder-slate-500 focus:border-primary-700 focus:ring-1 focus:ring-primary-700 outline-none transition',
    checkboxClass: 'rounded-xs border-slate-400 text-primary-700 focus:ring-primary-700',
    dropzoneClass:
      'border-2 border-dashed border-slate-400 bg-slate-50 hover:border-primary-700 hover:bg-white rounded-xs transition-colors',
    otpBoxClass:
      'w-11 h-12 sm:w-12 sm:h-14 text-center text-lg font-mono font-bold bg-white border border-slate-400 rounded-xs text-slate-950 focus:border-primary-700 focus:ring-1 focus:ring-primary-700 outline-none transition',
    spotlightCardClass:
      'bg-slate-900 border border-slate-800 border-t-4 border-t-primary-500 text-white rounded-xs shadow-sm',
    primaryBtnClass:
      'bg-primary-700 hover:bg-primary-800 text-white rounded-xs font-semibold uppercase tracking-wide text-xs transition-colors duration-150 cursor-pointer',
    secondaryBtnClass:
      'bg-secondary-700 hover:bg-secondary-800 text-white rounded-xs font-semibold uppercase tracking-wide text-xs transition-colors duration-150 cursor-pointer',
    outlineBtnClass:
      'bg-white border-2 border-slate-800 hover:bg-slate-900 hover:text-white text-slate-900 rounded-xs font-semibold uppercase tracking-wide text-xs transition-colors duration-150 cursor-pointer',
    ghostBtnClass:
      'bg-transparent hover:bg-slate-200/70 text-slate-800 rounded-xs font-semibold uppercase tracking-wide text-xs transition cursor-pointer',
    dangerBtnClass:
      'bg-rose-700 hover:bg-rose-800 text-white rounded-xs font-semibold uppercase tracking-wide text-xs transition cursor-pointer',
    iconBtnClass:
      'p-2 rounded-xs border border-slate-400 bg-white text-slate-800 hover:border-primary-700 hover:text-primary-700 transition cursor-pointer',
    tabActiveClass:
      'bg-slate-900 text-white border border-slate-900 rounded-xs font-bold uppercase tracking-wider text-xs',
    tabInactiveClass:
      'bg-white text-slate-700 border border-slate-300 hover:border-slate-500 rounded-xs font-bold uppercase tracking-wider text-xs',
    navActiveClass:
      'border-b-2 border-primary-700 text-primary-800 bg-primary-50/60 font-bold uppercase tracking-wider text-xs',
    navInactiveClass:
      'border-b-2 border-transparent text-slate-600 hover:text-slate-950 hover:border-slate-400 font-semibold uppercase tracking-wider text-xs',
    statusSuccessClass: 'bg-emerald-50 text-emerald-800 border border-emerald-300 rounded-xs',
    statusWarningClass: 'bg-amber-50 text-amber-900 border border-amber-300 rounded-xs',
    statusDangerClass: 'bg-rose-50 text-rose-800 border border-rose-300 rounded-xs',
    statusInfoClass: 'bg-sky-50 text-sky-800 border border-sky-300 rounded-xs',
    statusNeutralClass: 'bg-slate-100 text-slate-800 border border-slate-300 rounded-xs',
    bannerSuccessClass:
      'rounded-xs border-l-4 border-l-emerald-700 border border-emerald-300 bg-emerald-50 text-emerald-900 px-4 py-3 text-sm font-medium',
    bannerErrorClass:
      'rounded-xs border-l-4 border-l-rose-700 border border-rose-300 bg-rose-50 text-rose-900 px-4 py-3 text-sm font-medium',
    bannerWarningClass:
      'rounded-xs border-l-4 border-l-amber-600 border border-amber-300 bg-amber-50 text-amber-900 px-4 py-3 text-sm font-medium',
    bannerInfoClass:
      'rounded-xs border-l-4 border-l-primary-700 border border-slate-300 bg-slate-50 text-slate-900 px-4 py-3 text-sm font-medium',
    skeletonClass: 'bg-slate-200 rounded-xs animate-pulse',
    dividerClass: 'border-slate-300',
    motionClass: 'transition-colors duration-150 ease-out',
    fontClass: '',
  },
  creative: {
    slug: 'creative',
    identityName: 'Creative Startup',
    isDark: false,
    workspaceNavMode: 'studio-tabs',
    layoutDensity: 'airy',
    viewAllVariant: 'gradient-pill',
    viewAllClass:
      'inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full bg-gradient-to-r from-primary-600 to-secondary-600 text-white text-xs font-extrabold shadow-sm shadow-primary-500/20 hover:shadow-md hover:-translate-y-0.5 transition-all duration-200',
    pageBgClass: 'bg-gradient-to-br from-primary-50/60 via-white to-secondary-50/50 text-slate-900',
    sectionBgClass: 'bg-white text-slate-900',
    altSectionBgClass: 'bg-gradient-to-br from-primary-50/70 via-white to-secondary-50/70',
    surfaceClass:
      'bg-white/95 backdrop-blur-xs border-2 border-primary-100 rounded-[2rem] shadow-lg shadow-primary-500/5',
    cardClass:
      'bg-white border-2 border-primary-100/80 rounded-[1.75rem] shadow-md shadow-primary-900/5',
    cardHoverClass:
      'hover:border-secondary-400 hover:-translate-y-1 hover:shadow-xl transition-all duration-200',
    subPanelClass:
      'bg-gradient-to-br from-primary-50/70 to-secondary-50/70 border border-primary-100 rounded-2xl text-slate-800',
    modalSurfaceClass:
      'bg-white border-2 border-primary-200 rounded-[2rem] shadow-2xl text-slate-900',
    dropdownSurfaceClass:
      'bg-white border-2 border-primary-100 rounded-2xl shadow-xl text-slate-700',
    tableWrapClass:
      'bg-white border-2 border-primary-100/80 rounded-[1.75rem] overflow-hidden shadow-md',
    tableHeaderClass:
      'bg-gradient-to-r from-primary-50/80 to-secondary-50/80 border-b border-primary-100 text-xs font-extrabold uppercase tracking-wider text-primary-800',
    tableRowClass:
      'border-b border-primary-50 hover:bg-primary-50/30 transition-colors duration-150',
    headingClass: 'font-extrabold tracking-tight text-slate-950',
    bodyTextClass: 'text-slate-700',
    mutedTextClass: 'text-slate-500',
    kickerClass: 'text-xs font-extrabold uppercase tracking-[0.18em] text-secondary-600',
    badgeClass:
      'bg-gradient-to-r from-primary-100 to-secondary-100 text-primary-800 rounded-full font-bold',
    codeChipClass:
      'font-mono text-xs bg-primary-50 text-secondary-700 border border-primary-200 px-2.5 py-0.5 rounded-full',
    inputClass:
      'bg-white border-2 border-primary-100 rounded-2xl text-slate-900 placeholder-slate-400 focus:border-secondary-500 focus:ring-2 focus:ring-secondary-400/20 outline-none transition',
    selectClass:
      'bg-white border-2 border-primary-100 rounded-2xl text-slate-900 focus:border-secondary-500 focus:ring-2 focus:ring-secondary-400/20 outline-none transition',
    textareaClass:
      'bg-white border-2 border-primary-100 rounded-2xl text-slate-900 placeholder-slate-400 focus:border-secondary-500 focus:ring-2 focus:ring-secondary-400/20 outline-none transition',
    pillInputClass:
      'bg-white border-2 border-primary-100 rounded-full text-slate-900 placeholder-slate-400 focus:border-secondary-500 focus:ring-2 focus:ring-secondary-400/20 outline-none transition',
    checkboxClass: 'rounded-md border-primary-300 text-secondary-600 focus:ring-secondary-500',
    dropzoneClass:
      'border-2 border-dashed border-primary-300 bg-gradient-to-br from-primary-50/60 to-secondary-50/40 hover:border-secondary-500 rounded-[1.5rem] transition-colors',
    otpBoxClass:
      'w-11 h-12 sm:w-12 sm:h-14 text-center text-lg font-extrabold bg-white border-2 border-primary-200 rounded-2xl text-slate-950 focus:border-secondary-500 focus:ring-2 focus:ring-secondary-400/20 outline-none transition',
    spotlightCardClass:
      'bg-gradient-to-br from-primary-600 via-secondary-600 to-slate-900 text-white rounded-[1.75rem] shadow-xl shadow-primary-500/20',
    primaryBtnClass:
      'bg-gradient-to-r from-primary-600 to-secondary-600 hover:from-primary-700 hover:to-secondary-700 text-white rounded-2xl font-bold shadow-md shadow-primary-500/25 hover:-translate-y-0.5 transition-all duration-200 cursor-pointer',
    secondaryBtnClass:
      'bg-secondary-600 hover:bg-secondary-700 text-white rounded-2xl font-bold transition-all duration-200 cursor-pointer',
    outlineBtnClass:
      'bg-white border-2 border-primary-300 hover:border-secondary-500 hover:bg-primary-50/70 text-primary-700 rounded-2xl font-bold transition-all duration-200 cursor-pointer',
    ghostBtnClass:
      'bg-transparent hover:bg-primary-50 text-primary-700 rounded-2xl font-bold transition cursor-pointer',
    dangerBtnClass:
      'bg-rose-600 hover:bg-rose-700 text-white rounded-2xl font-bold transition cursor-pointer',
    iconBtnClass:
      'p-2.5 rounded-2xl bg-primary-50 text-primary-700 hover:bg-secondary-600 hover:text-white transition cursor-pointer',
    tabActiveClass:
      'bg-gradient-to-r from-primary-600 to-secondary-600 text-white rounded-2xl font-bold shadow-md shadow-primary-500/20',
    tabInactiveClass:
      'bg-white text-slate-700 border-2 border-primary-100 hover:border-primary-300 rounded-2xl font-bold',
    navActiveClass:
      'bg-gradient-to-r from-primary-600 to-secondary-600 text-white rounded-2xl font-bold shadow-sm',
    navInactiveClass:
      'bg-white border-2 border-primary-100 text-slate-700 hover:border-secondary-300 rounded-2xl font-bold',
    statusSuccessClass: 'bg-emerald-100 text-emerald-800 rounded-full font-bold',
    statusWarningClass: 'bg-amber-100 text-amber-800 rounded-full font-bold',
    statusDangerClass: 'bg-rose-100 text-rose-800 rounded-full font-bold',
    statusInfoClass: 'bg-indigo-100 text-indigo-800 rounded-full font-bold',
    statusNeutralClass: 'bg-slate-100 text-slate-700 rounded-full font-bold',
    bannerSuccessClass:
      'rounded-2xl border-2 border-emerald-200 bg-emerald-50 text-emerald-800 px-4 py-3 text-sm font-semibold',
    bannerErrorClass:
      'rounded-2xl border-2 border-rose-200 bg-rose-50 text-rose-700 px-4 py-3 text-sm font-semibold',
    bannerWarningClass:
      'rounded-2xl border-2 border-amber-200 bg-amber-50 text-amber-900 px-4 py-3 text-sm font-semibold',
    bannerInfoClass:
      'rounded-2xl border-2 border-primary-200 bg-primary-50 text-primary-800 px-4 py-3 text-sm font-semibold',
    skeletonClass: 'bg-primary-100/60 rounded-2xl animate-pulse',
    dividerClass: 'border-primary-100',
    motionClass: 'transition-all duration-200 ease-out',
    fontClass: '',
  },
  bold: {
    slug: 'bold',
    identityName: 'Brutalist Impact',
    isDark: false,
    workspaceNavMode: 'brutalist-blocks',
    layoutDensity: 'balanced',
    viewAllVariant: 'brutalist-block',
    viewAllClass:
      'inline-flex items-center gap-2 px-3.5 py-1.5 bg-amber-300 hover:bg-slate-950 text-slate-950 hover:text-amber-300 border-2 border-slate-950 shadow-[3px_3px_0px_0px_rgba(15,23,42,1)] hover:shadow-none text-xs font-black uppercase tracking-wider transition-all duration-100',
    pageBgClass: 'bg-amber-50/40 text-slate-950',
    sectionBgClass: 'bg-white text-slate-950',
    altSectionBgClass: 'bg-slate-950 text-white',
    surfaceClass:
      'bg-white border-4 border-slate-950 rounded-none shadow-[6px_6px_0px_0px_rgb(var(--color-primary-600))]',
    cardClass:
      'bg-white border-4 border-slate-950 rounded-none shadow-[5px_5px_0px_0px_rgba(15,23,42,1)]',
    cardHoverClass:
      'hover:-translate-x-0.5 hover:-translate-y-0.5 hover:shadow-[8px_8px_0px_0px_rgb(var(--color-primary-600))] transition-all duration-150',
    subPanelClass: 'bg-amber-50 border-2 border-slate-950 rounded-none text-slate-950',
    modalSurfaceClass:
      'bg-white border-4 border-slate-950 rounded-none shadow-[10px_10px_0px_0px_rgba(15,23,42,1)] text-slate-950',
    dropdownSurfaceClass:
      'bg-white border-4 border-slate-950 rounded-none shadow-[6px_6px_0px_0px_rgba(15,23,42,1)] text-slate-950',
    tableWrapClass:
      'bg-white border-4 border-slate-950 rounded-none overflow-hidden shadow-[6px_6px_0px_0px_rgba(15,23,42,1)]',
    tableHeaderClass:
      'bg-amber-300 border-b-4 border-slate-950 text-xs font-black uppercase tracking-widest text-slate-950',
    tableRowClass:
      'border-b-2 border-slate-950 hover:bg-amber-50/70 transition-colors duration-100',
    headingClass: 'font-black uppercase tracking-tight text-slate-950',
    bodyTextClass: 'text-slate-800 font-medium',
    mutedTextClass: 'text-slate-600',
    kickerClass:
      'inline-block bg-slate-950 text-amber-300 px-2.5 py-1 text-xs font-black uppercase tracking-widest',
    badgeClass:
      'bg-primary-600 text-white border-2 border-slate-950 rounded-none font-black uppercase',
    codeChipClass:
      'font-mono text-xs bg-slate-950 text-amber-300 border-2 border-slate-950 px-2 py-0.5 font-bold',
    inputClass:
      'bg-white border-4 border-slate-950 rounded-none text-slate-950 font-bold placeholder-slate-400 focus:border-primary-600 outline-none',
    selectClass:
      'bg-white border-4 border-slate-950 rounded-none text-slate-950 font-bold focus:border-primary-600 outline-none',
    textareaClass:
      'bg-white border-4 border-slate-950 rounded-none text-slate-950 font-bold placeholder-slate-400 focus:border-primary-600 outline-none',
    pillInputClass:
      'bg-white border-4 border-slate-950 rounded-none text-slate-950 font-bold placeholder-slate-400 focus:border-primary-600 outline-none',
    checkboxClass: 'rounded-none border-2 border-slate-950 text-slate-950 focus:ring-0',
    dropzoneClass:
      'border-4 border-dashed border-slate-950 bg-amber-50/80 hover:bg-amber-200/70 rounded-none transition-colors',
    otpBoxClass:
      'w-11 h-12 sm:w-12 sm:h-14 text-center text-xl font-black bg-white border-4 border-slate-950 rounded-none text-slate-950 shadow-[3px_3px_0px_0px_rgba(15,23,42,1)] focus:bg-amber-200 outline-none transition',
    spotlightCardClass:
      'bg-amber-300 text-slate-950 border-4 border-slate-950 rounded-none shadow-[6px_6px_0px_0px_rgba(15,23,42,1)]',
    primaryBtnClass:
      'bg-primary-600 hover:bg-primary-700 text-white border-4 border-slate-950 rounded-none font-black uppercase tracking-wider shadow-[4px_4px_0px_0px_rgba(15,23,42,1)] hover:translate-x-0.5 hover:translate-y-0.5 hover:shadow-none transition-all duration-100 cursor-pointer',
    secondaryBtnClass:
      'bg-secondary-600 hover:bg-secondary-700 text-white border-4 border-slate-950 rounded-none font-black uppercase tracking-wider shadow-[4px_4px_0px_0px_rgba(15,23,42,1)] hover:translate-x-0.5 hover:translate-y-0.5 hover:shadow-none transition-all duration-100 cursor-pointer',
    outlineBtnClass:
      'bg-white border-4 border-slate-950 hover:bg-slate-950 hover:text-amber-300 text-slate-950 rounded-none font-black uppercase tracking-wider transition-colors duration-100 cursor-pointer',
    ghostBtnClass:
      'bg-transparent hover:bg-amber-200 text-slate-950 rounded-none font-black uppercase tracking-wider transition cursor-pointer',
    dangerBtnClass:
      'bg-rose-600 hover:bg-rose-700 text-white border-4 border-slate-950 rounded-none font-black uppercase tracking-wider transition cursor-pointer',
    iconBtnClass:
      'p-2 border-4 border-slate-950 rounded-none bg-amber-300 text-slate-950 hover:bg-slate-950 hover:text-amber-300 transition cursor-pointer',
    tabActiveClass:
      'bg-slate-950 text-amber-300 border-4 border-slate-950 rounded-none font-black uppercase tracking-wider',
    tabInactiveClass:
      'bg-white text-slate-950 border-4 border-slate-950 hover:bg-amber-200 rounded-none font-black uppercase tracking-wider',
    navActiveClass:
      'bg-amber-300 text-slate-950 border-4 border-slate-950 shadow-[3px_3px_0px_0px_rgba(15,23,42,1)] font-black uppercase tracking-wider text-xs',
    navInactiveClass:
      'bg-white text-slate-950 border-4 border-slate-950 hover:bg-slate-950 hover:text-white font-black uppercase tracking-wider text-xs',
    statusSuccessClass:
      'bg-emerald-300 text-slate-950 border-2 border-slate-950 rounded-none font-black uppercase',
    statusWarningClass:
      'bg-amber-300 text-slate-950 border-2 border-slate-950 rounded-none font-black uppercase',
    statusDangerClass:
      'bg-rose-500 text-white border-2 border-slate-950 rounded-none font-black uppercase',
    statusInfoClass:
      'bg-sky-300 text-slate-950 border-2 border-slate-950 rounded-none font-black uppercase',
    statusNeutralClass:
      'bg-slate-200 text-slate-950 border-2 border-slate-950 rounded-none font-black uppercase',
    bannerSuccessClass:
      'border-4 border-slate-950 bg-emerald-200 text-slate-950 px-4 py-3 text-sm font-black uppercase',
    bannerErrorClass:
      'border-4 border-slate-950 bg-rose-200 text-slate-950 px-4 py-3 text-sm font-black uppercase',
    bannerWarningClass:
      'border-4 border-slate-950 bg-amber-300 text-slate-950 px-4 py-3 text-sm font-black uppercase',
    bannerInfoClass:
      'border-4 border-slate-950 bg-sky-200 text-slate-950 px-4 py-3 text-sm font-black uppercase',
    skeletonClass: 'bg-slate-200 border-2 border-slate-950 animate-pulse',
    dividerClass: 'border-slate-950',
    motionClass: 'transition-all duration-100',
    fontClass: '',
  },
  classic: {
    slug: 'classic',
    identityName: 'Editorial Classic',
    isDark: false,
    workspaceNavMode: 'editorial-masthead',
    layoutDensity: 'editorial',
    viewAllVariant: 'serif-underline',
    viewAllClass:
      'inline-flex items-center gap-1.5 font-serif italic text-sm font-semibold text-primary-800 underline underline-offset-4 decoration-stone-400 hover:decoration-primary-700 transition',
    pageBgClass: 'bg-stone-50 text-stone-900',
    sectionBgClass: 'bg-stone-50 text-stone-900',
    altSectionBgClass: 'bg-white text-stone-900',
    surfaceClass: 'bg-white border-2 border-stone-300 rounded-md shadow-xs',
    cardClass: 'bg-white border border-stone-300 rounded-md shadow-2xs',
    cardHoverClass: 'hover:border-primary-700 hover:shadow-md transition-all duration-200',
    subPanelClass: 'bg-stone-50 border border-stone-200 rounded text-stone-800',
    modalSurfaceClass: 'bg-white border-2 border-stone-400 rounded-md shadow-2xl text-stone-900',
    dropdownSurfaceClass: 'bg-white border border-stone-300 rounded-md shadow-lg text-stone-800',
    tableWrapClass: 'bg-white border border-stone-300 rounded-md overflow-hidden shadow-2xs',
    tableHeaderClass:
      'bg-stone-100 border-b-2 border-stone-300 font-serif text-xs uppercase tracking-wider text-stone-700',
    tableRowClass: 'border-b border-stone-200 hover:bg-stone-50 transition-colors duration-150',
    headingClass: 'font-serif font-bold tracking-normal text-stone-900',
    bodyTextClass: 'text-stone-700 leading-relaxed',
    mutedTextClass: 'text-stone-500',
    kickerClass: 'text-xs font-serif italic tracking-wider text-primary-700',
    badgeClass: 'bg-stone-100 text-stone-800 border border-stone-300 rounded-sm font-serif',
    codeChipClass:
      'font-mono text-xs bg-stone-100 text-stone-800 border border-stone-300 px-2 py-0.5 rounded-sm',
    inputClass:
      'bg-white border border-stone-400 rounded-md text-stone-900 placeholder-stone-400 focus:border-primary-700 focus:ring-1 focus:ring-primary-700 outline-none transition font-sans',
    selectClass:
      'bg-white border border-stone-400 rounded-md text-stone-900 focus:border-primary-700 focus:ring-1 focus:ring-primary-700 outline-none transition font-sans',
    textareaClass:
      'bg-white border border-stone-400 rounded-md text-stone-900 placeholder-stone-400 focus:border-primary-700 focus:ring-1 focus:ring-primary-700 outline-none transition font-sans',
    pillInputClass:
      'bg-white border border-stone-300 rounded-full text-stone-900 placeholder-stone-400 focus:border-primary-700 focus:ring-2 focus:ring-primary-700/15 outline-none transition font-sans',
    checkboxClass: 'rounded-sm border-stone-400 text-primary-700 focus:ring-primary-700',
    dropzoneClass:
      'border-2 border-dashed border-stone-300 bg-stone-50 hover:border-primary-700 hover:bg-stone-100/70 rounded-md transition-colors',
    otpBoxClass:
      'w-11 h-12 sm:w-12 sm:h-14 text-center text-lg font-serif font-bold bg-white border-2 border-stone-300 rounded-md text-stone-900 focus:border-primary-700 outline-none transition',
    spotlightCardClass:
      'bg-stone-900 text-stone-50 border-b-4 border-b-primary-600 rounded-md shadow-sm',
    primaryBtnClass:
      'bg-primary-700 hover:bg-primary-800 text-white rounded-md font-serif font-semibold shadow-xs transition-colors duration-150 cursor-pointer',
    secondaryBtnClass:
      'bg-secondary-700 hover:bg-secondary-800 text-white rounded-md font-serif font-semibold transition-colors duration-150 cursor-pointer',
    outlineBtnClass:
      'bg-transparent border-2 border-stone-700 hover:bg-stone-800 hover:text-white text-stone-800 rounded-md font-serif font-semibold transition-colors duration-150 cursor-pointer',
    ghostBtnClass:
      'bg-transparent hover:bg-stone-200/70 text-stone-800 rounded-md font-serif font-semibold transition cursor-pointer',
    dangerBtnClass:
      'bg-rose-700 hover:bg-rose-800 text-white rounded-md font-serif font-semibold transition cursor-pointer',
    iconBtnClass:
      'p-2 rounded-md border border-stone-300 bg-white text-stone-700 hover:border-primary-700 hover:text-primary-800 transition cursor-pointer',
    tabActiveClass:
      'bg-stone-900 text-stone-50 border border-stone-900 rounded-md font-serif font-semibold',
    tabInactiveClass:
      'bg-white text-stone-700 border border-stone-300 hover:border-stone-500 rounded-md font-serif font-semibold',
    navActiveClass: 'border-b-2 border-primary-700 text-primary-800 font-serif font-bold',
    navInactiveClass:
      'border-b-2 border-transparent text-stone-600 hover:text-stone-900 hover:border-stone-400 font-serif font-medium',
    statusSuccessClass:
      'bg-emerald-50 text-emerald-800 border border-emerald-300 rounded-sm font-sans',
    statusWarningClass: 'bg-amber-50 text-amber-900 border border-amber-300 rounded-sm font-sans',
    statusDangerClass: 'bg-rose-50 text-rose-800 border border-rose-300 rounded-sm font-sans',
    statusInfoClass: 'bg-stone-100 text-stone-800 border border-stone-300 rounded-sm font-sans',
    statusNeutralClass: 'bg-stone-100 text-stone-700 border border-stone-300 rounded-sm font-sans',
    bannerSuccessClass:
      'rounded-md border border-emerald-300 bg-emerald-50 text-emerald-900 px-4 py-3 text-sm font-serif',
    bannerErrorClass:
      'rounded-md border border-rose-300 bg-rose-50 text-rose-900 px-4 py-3 text-sm font-serif',
    bannerWarningClass:
      'rounded-md border border-amber-300 bg-amber-50 text-amber-900 px-4 py-3 text-sm font-serif',
    bannerInfoClass:
      'rounded-md border border-stone-300 bg-stone-100 text-stone-900 px-4 py-3 text-sm font-serif',
    skeletonClass: 'bg-stone-200 rounded-md animate-pulse',
    dividerClass: 'border-stone-300',
    motionClass: 'transition-all duration-200 ease-out',
    fontClass: '',
  },
  modern: {
    slug: 'modern',
    identityName: 'Compact Productivity',
    isDark: false,
    workspaceNavMode: 'compact-rail',
    layoutDensity: 'compact',
    viewAllVariant: 'mono-chip',
    viewAllClass:
      'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-zinc-950 hover:bg-primary-600 text-white font-mono text-[11px] font-bold uppercase tracking-wider transition-colors duration-150',
    pageBgClass: 'bg-zinc-50 text-zinc-900',
    sectionBgClass: 'bg-white text-zinc-900',
    altSectionBgClass: 'bg-zinc-50 text-zinc-900',
    surfaceClass: 'bg-white border border-zinc-200/90 rounded-2xl shadow-sm shadow-zinc-200/40',
    cardClass: 'bg-white border border-zinc-200/90 rounded-2xl shadow-2xs',
    cardHoverClass: 'hover:border-zinc-900 hover:shadow-md transition-all duration-150',
    subPanelClass: 'bg-zinc-50 border border-zinc-200 rounded-xl text-zinc-800',
    modalSurfaceClass: 'bg-white border border-zinc-300 rounded-2xl shadow-2xl text-zinc-900',
    dropdownSurfaceClass: 'bg-white border border-zinc-200 rounded-xl shadow-lg text-zinc-800',
    tableWrapClass: 'bg-white border border-zinc-200 rounded-2xl overflow-hidden',
    tableHeaderClass:
      'bg-zinc-50 border-b border-zinc-200 font-mono text-[11px] font-bold uppercase tracking-wider text-zinc-500',
    tableRowClass: 'border-b border-zinc-100 hover:bg-zinc-50 transition-colors duration-100',
    headingClass: 'font-extrabold tracking-tight text-zinc-950',
    bodyTextClass: 'text-zinc-600',
    mutedTextClass: 'text-zinc-400',
    kickerClass:
      'inline-flex items-center gap-1.5 text-[11px] font-mono font-bold uppercase tracking-wider text-primary-600 bg-primary-50 px-2.5 py-0.5 rounded-full',
    badgeClass: 'bg-zinc-100 text-zinc-800 border border-zinc-200 rounded-full font-medium',
    codeChipClass:
      'font-mono text-xs bg-zinc-100 text-zinc-900 border border-zinc-200 px-2 py-0.5 rounded-md',
    inputClass:
      'bg-zinc-50 border border-zinc-200 rounded-xl text-zinc-900 placeholder-zinc-400 focus:bg-white focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10 outline-none transition',
    selectClass:
      'bg-zinc-50 border border-zinc-200 rounded-xl text-zinc-900 focus:bg-white focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10 outline-none transition',
    textareaClass:
      'bg-zinc-50 border border-zinc-200 rounded-xl text-zinc-900 placeholder-zinc-400 focus:bg-white focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10 outline-none transition',
    pillInputClass:
      'bg-zinc-50 border border-zinc-200 rounded-full text-zinc-900 placeholder-zinc-400 focus:bg-white focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10 outline-none transition',
    checkboxClass: 'rounded border-zinc-300 text-zinc-900 focus:ring-zinc-900',
    dropzoneClass:
      'border-2 border-dashed border-zinc-300 bg-zinc-50/70 hover:border-zinc-950 hover:bg-zinc-100/70 rounded-2xl transition-colors',
    otpBoxClass:
      'w-11 h-12 sm:w-12 sm:h-14 text-center text-lg font-bold bg-white border border-zinc-300 rounded-xl text-zinc-950 focus:border-zinc-950 focus:ring-2 focus:ring-zinc-900/15 outline-none transition',
    spotlightCardClass: 'bg-zinc-950 text-white rounded-2xl border border-zinc-800 shadow-lg',
    primaryBtnClass:
      'bg-zinc-950 hover:bg-primary-600 text-white rounded-xl font-semibold shadow-xs transition-colors duration-150 cursor-pointer',
    secondaryBtnClass:
      'bg-primary-600 hover:bg-primary-700 text-white rounded-xl font-semibold transition-colors duration-150 cursor-pointer',
    outlineBtnClass:
      'bg-white border border-zinc-200 hover:border-zinc-900 text-zinc-800 rounded-xl font-semibold transition-colors duration-150 cursor-pointer',
    ghostBtnClass:
      'bg-transparent hover:bg-zinc-100 text-zinc-700 hover:text-zinc-950 rounded-xl font-medium transition cursor-pointer',
    dangerBtnClass:
      'bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-semibold transition cursor-pointer',
    iconBtnClass:
      'p-2 rounded-xl border border-zinc-200 bg-white text-zinc-700 hover:border-zinc-900 transition cursor-pointer',
    tabActiveClass: 'bg-zinc-950 text-white border border-zinc-950 rounded-xl font-semibold',
    tabInactiveClass:
      'bg-white text-zinc-600 border border-zinc-200 hover:border-zinc-400 rounded-xl font-semibold',
    navActiveClass: 'bg-zinc-950 text-white rounded-xl font-semibold shadow-2xs',
    navInactiveClass: 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950 rounded-xl font-medium',
    statusSuccessClass:
      'bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-md font-mono',
    statusWarningClass: 'bg-amber-50 text-amber-800 border border-amber-200 rounded-md font-mono',
    statusDangerClass: 'bg-rose-50 text-rose-700 border border-rose-200 rounded-md font-mono',
    statusInfoClass: 'bg-zinc-100 text-zinc-800 border border-zinc-300 rounded-md font-mono',
    statusNeutralClass: 'bg-zinc-100 text-zinc-600 border border-zinc-200 rounded-md font-mono',
    bannerSuccessClass:
      'rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 px-4 py-3 text-sm font-medium',
    bannerErrorClass:
      'rounded-xl border border-rose-200 bg-rose-50 text-rose-700 px-4 py-3 text-sm font-medium',
    bannerWarningClass:
      'rounded-xl border border-amber-200 bg-amber-50 text-amber-900 px-4 py-3 text-sm font-medium',
    bannerInfoClass:
      'rounded-xl border border-zinc-200 bg-zinc-100 text-zinc-800 px-4 py-3 text-sm font-medium',
    skeletonClass: 'bg-zinc-200 rounded-xl animate-pulse',
    dividerClass: 'border-zinc-200/80',
    motionClass: 'transition-all duration-150 ease-out',
    fontClass: '',
  },
  professional: {
    slug: 'professional',
    identityName: 'Enterprise Professional',
    isDark: false,
    workspaceNavMode: 'executive-dock',
    layoutDensity: 'balanced',
    viewAllVariant: 'outlined-btn',
    viewAllClass:
      'inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:border-primary-600 hover:text-primary-700 text-slate-700 text-xs font-semibold shadow-2xs transition-colors duration-150',
    pageBgClass: 'bg-slate-50 text-slate-900',
    sectionBgClass: 'bg-white text-slate-900',
    altSectionBgClass: 'bg-slate-900 text-white',
    surfaceClass:
      'bg-white border border-slate-200 rounded-lg shadow-sm border-l-4 border-l-primary-600',
    cardClass: 'bg-white border border-slate-200 rounded-lg shadow-xs',
    cardHoverClass: 'hover:border-primary-500 hover:shadow-md transition-all duration-200',
    subPanelClass: 'bg-slate-50 border border-slate-200 rounded-lg text-slate-800',
    modalSurfaceClass:
      'bg-white border border-slate-200 rounded-lg border-t-4 border-t-primary-600 shadow-2xl text-slate-900',
    dropdownSurfaceClass: 'bg-white border border-slate-200 rounded-lg shadow-xl text-slate-700',
    tableWrapClass: 'bg-white border border-slate-200 rounded-lg overflow-hidden shadow-xs',
    tableHeaderClass: 'bg-slate-900 text-slate-200 text-xs font-semibold uppercase tracking-wider',
    tableRowClass: 'border-b border-slate-200 hover:bg-slate-50 transition-colors duration-150',
    headingClass: 'font-bold tracking-tight text-slate-900',
    bodyTextClass: 'text-slate-600',
    mutedTextClass: 'text-slate-500',
    kickerClass: 'text-xs font-bold uppercase tracking-[0.16em] text-secondary-700',
    badgeClass: 'bg-primary-50 text-primary-800 border border-primary-200 rounded font-semibold',
    codeChipClass:
      'font-mono text-xs bg-slate-100 text-slate-800 border border-slate-200 px-2 py-0.5 rounded',
    inputClass:
      'bg-white border border-slate-300 rounded-lg text-slate-900 placeholder-slate-400 focus:border-primary-600 focus:ring-2 focus:ring-primary-600/20 outline-none transition',
    selectClass:
      'bg-white border border-slate-300 rounded-lg text-slate-900 focus:border-primary-600 focus:ring-2 focus:ring-primary-600/20 outline-none transition',
    textareaClass:
      'bg-white border border-slate-300 rounded-lg text-slate-900 placeholder-slate-400 focus:border-primary-600 focus:ring-2 focus:ring-primary-600/20 outline-none transition',
    pillInputClass:
      'bg-white border border-slate-300 rounded-full text-slate-900 placeholder-slate-400 focus:border-primary-600 focus:ring-2 focus:ring-primary-600/20 outline-none transition',
    checkboxClass: 'rounded border-slate-300 text-primary-700 focus:ring-primary-600',
    dropzoneClass:
      'border-2 border-dashed border-slate-300 bg-slate-50 hover:border-primary-600 hover:bg-primary-50/30 rounded-lg transition-colors',
    otpBoxClass:
      'w-11 h-12 sm:w-12 sm:h-14 text-center text-lg font-bold bg-white border border-slate-300 rounded-lg text-slate-900 focus:border-primary-600 focus:ring-2 focus:ring-primary-600/20 outline-none transition',
    spotlightCardClass:
      'bg-slate-900 text-white border-l-4 border-l-primary-500 rounded-lg shadow-md',
    primaryBtnClass:
      'bg-primary-700 hover:bg-primary-800 text-white rounded-lg font-semibold shadow-xs transition-colors duration-150 cursor-pointer',
    secondaryBtnClass:
      'bg-slate-800 hover:bg-slate-900 text-white rounded-lg font-semibold transition-colors duration-150 cursor-pointer',
    outlineBtnClass:
      'bg-white border border-slate-300 hover:border-primary-600 hover:text-primary-700 text-slate-700 rounded-lg font-semibold transition-colors duration-150 cursor-pointer',
    ghostBtnClass:
      'bg-transparent hover:bg-slate-100 text-slate-700 rounded-lg font-semibold transition cursor-pointer',
    dangerBtnClass:
      'bg-rose-700 hover:bg-rose-800 text-white rounded-lg font-semibold transition cursor-pointer',
    iconBtnClass:
      'p-2 rounded-lg border border-slate-300 bg-white text-slate-700 hover:border-primary-600 hover:text-primary-700 transition cursor-pointer',
    tabActiveClass: 'bg-slate-900 text-white border border-slate-900 rounded-lg font-semibold',
    tabInactiveClass:
      'bg-white text-slate-700 border border-slate-300 hover:border-primary-500 rounded-lg font-semibold',
    navActiveClass:
      'bg-primary-600 text-white border-l-4 border-l-white rounded-r-lg font-semibold',
    navInactiveClass:
      'text-slate-300 hover:bg-slate-800 hover:text-white border-l-4 border-l-transparent rounded-r-lg font-medium',
    statusSuccessClass: 'bg-emerald-50 text-emerald-800 border border-emerald-200 rounded',
    statusWarningClass: 'bg-amber-50 text-amber-800 border border-amber-200 rounded',
    statusDangerClass: 'bg-rose-50 text-rose-800 border border-rose-200 rounded',
    statusInfoClass: 'bg-sky-50 text-sky-800 border border-sky-200 rounded',
    statusNeutralClass: 'bg-slate-100 text-slate-700 border border-slate-200 rounded',
    bannerSuccessClass:
      'rounded-lg border-l-4 border-l-emerald-600 border border-emerald-200 bg-emerald-50 text-emerald-900 px-4 py-3 text-sm font-medium',
    bannerErrorClass:
      'rounded-lg border-l-4 border-l-rose-600 border border-rose-200 bg-rose-50 text-rose-900 px-4 py-3 text-sm font-medium',
    bannerWarningClass:
      'rounded-lg border-l-4 border-l-amber-500 border border-amber-200 bg-amber-50 text-amber-900 px-4 py-3 text-sm font-medium',
    bannerInfoClass:
      'rounded-lg border-l-4 border-l-primary-600 border border-slate-200 bg-slate-50 text-slate-800 px-4 py-3 text-sm font-medium',
    skeletonClass: 'bg-slate-200 rounded-lg animate-pulse',
    dividerClass: 'border-slate-200',
    motionClass: 'transition-all duration-150 ease-out',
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

const FONT_GOOGLE_SPECS: Record<string, string> = {
  'Plus Jakarta Sans': 'Plus Jakarta Sans:wght@400;500;600;700;800',
  Inter: 'Inter:wght@400;500;600;700;800',
  Poppins: 'Poppins:wght@400;500;600;700;800',
  Roboto: 'Roboto:wght@400;500;700;900',
  'DM Sans': 'DM Sans:wght@400;500;600;700;800',
  Outfit: 'Outfit:wght@400;500;600;700;800',
  Merriweather: 'Merriweather:ital,wght@0,400;0,700;1,400',
  'Playfair Display': 'Playfair Display:ital,wght@0,600;0,700;1,600',
  Lora: 'Lora:ital,wght@0,400;0,600;0,700;1,400',
};

const SERIF_FONT_SET = new Set(['Merriweather', 'Playfair Display', 'Lora']);

export function resolveCssFontFamily(fontFamily?: string | null): string {
  const clean = String(fontFamily || '')
    .replace(/["\\;\n\r{}]/g, '')
    .trim();
  if (!clean) return '';
  if (SERIF_FONT_SET.has(clean)) {
    return `"${clean}", Georgia, Cambria, serif`;
  }
  return `"${clean}", "Plus Jakarta Sans", "Inter", system-ui, -apple-system, sans-serif`;
}

export function getFontStylesheetUrl(fontFamilies?: string | string[] | null): string {
  const inputList = Array.isArray(fontFamilies)
    ? fontFamilies
    : fontFamilies
      ? [fontFamilies]
      : ['Plus Jakarta Sans'];

  const families = new Set<string>([
    FONT_GOOGLE_SPECS['Plus Jakarta Sans'],
    FONT_GOOGLE_SPECS.Inter,
    FONT_GOOGLE_SPECS.Poppins,
    FONT_GOOGLE_SPECS.Roboto,
    FONT_GOOGLE_SPECS['DM Sans'],
    FONT_GOOGLE_SPECS.Outfit,
    FONT_GOOGLE_SPECS.Merriweather,
    FONT_GOOGLE_SPECS['Playfair Display'],
    FONT_GOOGLE_SPECS.Lora,
  ]);

  for (const rawFont of inputList) {
    const font = String(rawFont || '').trim();
    if (!font) continue;
    const knownSpec = FONT_GOOGLE_SPECS[font];
    if (knownSpec) {
      families.add(knownSpec);
    } else if (font.length <= 60) {
      families.add(`${encodeURIComponent(font).replace(/%20/g, '+')}:wght@400;500;600;700`);
    }
  }

  const query = Array.from(families)
    .map((f) => `family=${f.replace(/ /g, '+')}`)
    .join('&');

  return `https://fonts.googleapis.com/css2?${query}&display=swap`;
}

export function getSectionImageClass(
  size?: string | null,
  variant: 'media' | 'auth' = 'media',
): string {
  if (size === 'sm')
    return variant === 'auth'
      ? 'h-32 sm:h-40 w-full object-cover'
      : 'h-44 md:h-48 w-full object-cover';
  if (size === 'md')
    return variant === 'auth'
      ? 'h-44 sm:h-52 w-full object-cover'
      : 'h-56 md:h-64 w-full object-cover';
  if (size === 'lg')
    return variant === 'auth'
      ? 'h-60 sm:h-72 w-full object-cover'
      : 'h-72 md:h-96 w-full object-cover';
  if (size === 'full') return 'w-full h-auto max-h-[34rem] object-cover';
  if (size === 'contain') return 'w-full max-h-80 object-contain';
  return variant === 'auth' ? 'h-44 sm:h-52 w-full object-cover' : 'w-full max-h-80 object-cover';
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
