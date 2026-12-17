import type { ThemeSlug } from './themeTokens';

export type LogoSize = 'small' | 'medium' | 'large';

export type HomePatternKey =
  | 'auto'
  | 'mesh-glow'
  | 'silk-sweep'
  | 'layered-ocean'
  | 'dual-crest'
  | 'auroral-ribbons'
  | 'duotone-rings'
  | 'solid-minimal'
  | 'pearl-crest'
  | 'floating-bubbles'
  | 'hover-spotlight'
  | 'parallax-waves'
  | 'orbital-bokeh'
  | 'prism-beams'
  | 'nordic-chevrons'
  | 'fluid-blobs'
  | 'spiral-vortex'
  | 'thin-flow'
  | 'spider-web'
  | 'leaf-waves'
  // Legacy keys kept for safe fallback
  | 'tidal-lines'
  | 'prisma-fold'
  | 'geometric-grid'
  | 'diagonal-stripes'
  | 'dot-matrix'
  | 'topographic-waves';

export interface LogoSizeTokens {
  imgClass: string;
  boxClass: string;
  iconClass: string;
  titleClass: string;
  cardBoxClass: string;
  cardTextClass: string;
}

export const getLogoSizeTokens = (size?: string | null): LogoSizeTokens => {
  switch (size) {
    case 'small':
      return {
        imgClass: 'h-7 max-w-[120px] w-auto object-contain rounded',
        boxClass: 'w-7 h-7 rounded-lg',
        iconClass: 'w-4 h-4',
        titleClass: 'text-base font-bold',
        cardBoxClass: 'w-9 h-9 rounded-lg',
        cardTextClass: 'text-xs font-bold',
      };
    case 'large':
      return {
        imgClass: 'h-14 max-w-[220px] w-auto object-contain rounded-xl',
        boxClass: 'w-14 h-14 rounded-2xl',
        iconClass: 'w-7 h-7',
        titleClass: 'text-2xl font-extrabold',
        cardBoxClass: 'w-16 h-16 rounded-2xl',
        cardTextClass: 'text-base font-extrabold',
      };
    case 'medium':
    default:
      return {
        imgClass: 'h-10 max-w-[165px] w-auto object-contain rounded-lg',
        boxClass: 'w-10 h-10 rounded-xl',
        iconClass: 'w-5 h-5',
        titleClass: 'text-xl font-bold',
        cardBoxClass: 'w-12 h-12 rounded-xl',
        cardTextClass: 'text-sm font-bold',
      };
  }
};

export const hexToRgba = (hex: string | undefined | null, alpha = 1): string => {
  const clean = (hex || '#2563eb').trim().replace('#', '');
  let r = 37;
  let g = 99;
  let b = 235;
  if (clean.length === 3) {
    r = parseInt(clean[0] + clean[0], 16) || r;
    g = parseInt(clean[1] + clean[1], 16) || g;
    b = parseInt(clean[2] + clean[2], 16) || b;
  } else if (clean.length >= 6) {
    r = parseInt(clean.slice(0, 2), 16) || r;
    g = parseInt(clean.slice(2, 4), 16) || g;
    b = parseInt(clean.slice(4, 6), 16) || b;
  }
  return `rgba(${r}, ${g}, ${b}, ${alpha})`;
};

export const normalizeWavePatternKey = (pattern?: string | null): HomePatternKey => {
  switch (pattern) {
    case 'geometric-grid':
      return 'silk-sweep';
    case 'diagonal-stripes':
      return 'prism-beams';
    case 'dot-matrix':
      return 'floating-bubbles';
    case 'tidal-lines':
    case 'topographic-waves':
      return 'auroral-ribbons';
    case 'prisma-fold':
      return 'parallax-waves';
    default:
      return (pattern as HomePatternKey) || 'auto';
  }
};

export const getDefaultPatternForTheme = (themeSlug?: string): HomePatternKey => {
  switch (themeSlug as ThemeSlug) {
    case 'dark-theme':
      return 'hover-spotlight';
    case 'bold':
      return 'floating-bubbles';
    case 'corporate-theme':
      return 'pearl-crest';
    case 'light-theme':
      return 'parallax-waves';
    case 'classic':
      return 'dual-crest';
    case 'professional':
      return 'duotone-rings';
    case 'creative':
      return 'orbital-bokeh';
    case 'modern':
      return 'silk-sweep';
    case 'default-theme':
    default:
      return 'mesh-glow';
  }
};

export const isColorDark = (color?: string | null): boolean | null => {
  if (!color || typeof color !== 'string') return null;
  const trimmed = color.trim();
  if (!trimmed || trimmed.toLowerCase() === 'transparent') return null;

  const hexMatch = trimmed.match(/#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})\b/);
  if (hexMatch) {
    const raw = hexMatch[1];
    const full = raw.length === 3 ? raw[0] + raw[0] + raw[1] + raw[1] + raw[2] + raw[2] : raw;
    const r = parseInt(full.slice(0, 2), 16);
    const g = parseInt(full.slice(2, 4), 16);
    const b = parseInt(full.slice(4, 6), 16);
    return (0.299 * r + 0.587 * g + 0.114 * b) / 255 < 0.55;
  }

  const rgbMatch = trimmed.match(/rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})/i);
  if (rgbMatch) {
    const r = Number(rgbMatch[1]);
    const g = Number(rgbMatch[2]);
    const b = Number(rgbMatch[3]);
    return (0.299 * r + 0.587 * g + 0.114 * b) / 255 < 0.55;
  }

  return null;
};

export const isThemeBannerDark = (themeSlug?: string, hasBannerImage = false): boolean => {
  if (hasBannerImage) return true;
  return (
    themeSlug === 'dark-theme' ||
    themeSlug === 'bold' ||
    themeSlug === 'classic' ||
    themeSlug === 'professional'
  );
};

const toSvgDataUrl = (svg: string): string =>
  `url("data:image/svg+xml;utf8,${encodeURIComponent(svg)}")`;

const buildDistinctSvgPattern = (
  key: HomePatternKey,
  primary: string,
  secondary: string,
  baseBg: string,
  darkSurface: boolean,
  isBold: boolean,
): Record<string, string> | null => {
  const lowAlpha = darkSurface ? (isBold ? '0.28' : '0.18') : '0.12';
  const midAlpha = darkSurface ? (isBold ? '0.48' : '0.32') : '0.24';
  const highAlpha = darkSurface ? (isBold ? '0.72' : '0.48') : '0.42';
  const strokeAccent = darkSurface ? '#ffffff' : primary;

  switch (key) {
    case 'silk-sweep':
      return {
        backgroundColor: baseBg,
        backgroundImage: toSvgDataUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 540" preserveAspectRatio="none"><path d="M1040 0 C1140 205 995 385 745 540 L865 540 C1110 385 1240 205 1145 0 Z" fill="${primary}" opacity="${lowAlpha}"/><path d="M1160 0 C1250 205 1125 385 915 540 L1015 540 C1215 385 1330 205 1238 0 Z" fill="${secondary}" opacity="${midAlpha}"/><path d="M1260 0 C1340 205 1245 385 1075 540" fill="none" stroke="${strokeAccent}" stroke-width="2.5" opacity="${highAlpha}"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'layered-ocean':
      return {
        backgroundColor: baseBg,
        backgroundImage: toSvgDataUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 540" preserveAspectRatio="none"><path d="M0 325 C270 245 510 390 810 315 C1090 245 1275 355 1440 295 L1440 540 L0 540 Z" fill="${primary}" opacity="${lowAlpha}"/><path d="M0 395 C305 460 565 315 895 385 C1150 440 1300 335 1440 375 L1440 540 L0 540 Z" fill="${secondary}" opacity="${midAlpha}"/><path d="M0 455 C280 395 560 495 900 445 C1145 405 1310 470 1440 430 L1440 540 L0 540 Z" fill="${primary}" opacity="${highAlpha}"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'dual-crest':
      return {
        backgroundColor: baseBg,
        backgroundImage: toSvgDataUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 540" preserveAspectRatio="none"><path d="M0 0 L680 0 C475 110 250 78 0 155 Z" fill="${primary}" opacity="${midAlpha}"/><path d="M0 0 L485 0 C320 75 170 48 0 98 Z" fill="${secondary}" opacity="${highAlpha}"/><path d="M760 540 L1440 540 L1440 370 C1205 460 980 440 760 540 Z" fill="${secondary}" opacity="${midAlpha}"/><path d="M960 540 L1440 540 L1440 438 C1265 485 1110 495 960 540 Z" fill="${primary}" opacity="${highAlpha}"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'auroral-ribbons':
      return {
        backgroundColor: baseBg,
        backgroundImage: toSvgDataUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 540" preserveAspectRatio="none"><path d="M0 465 C430 185 970 400 1440 105 L1440 155 C970 455 430 245 0 515 Z" fill="${primary}" opacity="${midAlpha}"/><path d="M0 135 C475 385 965 160 1440 440 L1440 485 C965 215 475 435 0 185 Z" fill="${secondary}" opacity="${lowAlpha}"/><path d="M0 325 C490 215 950 375 1440 248" fill="none" stroke="${strokeAccent}" stroke-width="2" opacity="${midAlpha}"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'pearl-crest':
      return {
        backgroundColor: baseBg,
        backgroundImage: toSvgDataUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 540" preserveAspectRatio="none"><path d="M0 0 L380 0 C270 180 270 360 380 540 L0 540 Z" fill="${primary}" opacity="${midAlpha}"/><path d="M0 0 L255 0 C175 180 175 360 255 540 L0 540 Z" fill="${secondary}" opacity="${highAlpha}"/><path d="M440 0 C335 180 335 360 440 540" fill="none" stroke="${strokeAccent}" stroke-width="2" opacity="0.35"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'fluid-blobs':
      return {
        backgroundColor: baseBg,
        backgroundImage: toSvgDataUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 540" preserveAspectRatio="none"><path d="M0 390 C245 255 485 455 745 315 C985 185 1215 375 1440 265 L1440 540 L0 540 Z" fill="${primary}" opacity="${midAlpha}"/><path d="M0 460 C315 335 640 500 980 395 C1195 325 1320 415 1440 370 L1440 540 L0 540 Z" fill="${secondary}" opacity="${highAlpha}"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'spiral-vortex':
      return {
        backgroundColor: baseBg,
        backgroundImage: toSvgDataUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 540" preserveAspectRatio="none"><g fill="none" transform="translate(1050 260)"><path d="M0 0 C36 -36 80 0 64 52 C42 112 -52 106 -96 42 C-152 -36 -80 -150 26 -150 C150 -150 212 -18 168 106 C115 232 -70 250 -195 160 C-320 68 -305 -160 -135 -240" stroke="${primary}" stroke-width="3" opacity="${highAlpha}"/><path d="M-18 8 C8 -18 44 8 28 38 C8 70 -36 66 -62 22 C-98 -36 -36 -106 36 -96 C106 -88 150 8 106 80" stroke="${secondary}" stroke-width="2.5" opacity="${midAlpha}"/><path d="M-85 -120 C80 -215 265 -140 295 35 C325 215 140 345 -55 315" stroke="${strokeAccent}" stroke-width="1.5" stroke-dasharray="6 8" opacity="${lowAlpha}"/></g></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'thin-flow':
      return {
        backgroundColor: baseBg,
        backgroundImage: toSvgDataUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 540" preserveAspectRatio="none"><g fill="none"><path d="M0 380 C350 250 685 470 1060 290 C1225 215 1340 245 1440 190" stroke="${primary}" stroke-width="3" opacity="${highAlpha}"/><path d="M0 420 C370 305 705 495 1080 325 C1235 258 1350 282 1440 235" stroke="${secondary}" stroke-width="2.5" opacity="${midAlpha}"/><path d="M0 460 C395 350 730 515 1100 365 C1250 305 1360 325 1440 280" stroke="${primary}" stroke-width="1.8" opacity="${midAlpha}"/><path d="M0 498 C425 405 765 538 1125 405 C1265 350 1370 370 1440 330" stroke="${strokeAccent}" stroke-width="1.4" opacity="${lowAlpha}"/></g></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'spider-web':
      return {
        backgroundColor: baseBg,
        backgroundImage: toSvgDataUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 540" preserveAspectRatio="none"><g stroke="${darkSurface ? '#ffffff' : primary}" fill="none" stroke-width="1.4" opacity="${darkSurface ? '0.22' : '0.32'}"><line x1="1110" y1="220" x2="520" y2="0"/><line x1="1110" y1="220" x2="820" y2="0"/><line x1="1110" y1="220" x2="1185" y2="0"/><line x1="1110" y1="220" x2="1440" y2="65"/><line x1="1110" y1="220" x2="1440" y2="380"/><line x1="1110" y1="220" x2="1245" y2="540"/><line x1="1110" y1="220" x2="810" y2="540"/><line x1="1110" y1="220" x2="440" y2="450"/><polygon points="1010,130 1135,112 1225,185 1205,295 1085,338 985,260" stroke="${secondary}" opacity="0.55"/><polygon points="890,52 1170,22 1345,145 1310,375 1055,455 840,310" opacity="0.4"/><polygon points="755,0 1205,0 1440,105 1415,465 1020,540 695,365" stroke="${secondary}" opacity="0.25"/></g><circle cx="1110" cy="220" r="6" fill="${primary}" opacity="0.75"/><circle cx="1010" cy="130" r="4" fill="${secondary}" opacity="0.75"/><circle cx="1225" cy="185" r="4" fill="${secondary}" opacity="0.75"/><circle cx="985" cy="260" r="4" fill="${primary}" opacity="0.7"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'leaf-waves':
      return {
        backgroundColor: baseBg,
        backgroundImage: toSvgDataUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 540" preserveAspectRatio="none"><path d="M60 540 C95 315 280 145 550 135 C460 325 285 455 60 540 Z" fill="${primary}" opacity="${lowAlpha}"/><path d="M60 540 C220 390 365 260 550 135" fill="none" stroke="${primary}" stroke-width="2" opacity="${midAlpha}"/><path d="M1010 540 C1060 280 1230 125 1420 80 C1375 305 1230 455 1010 540 Z" fill="${secondary}" opacity="${midAlpha}"/><path d="M1010 540 C1160 385 1285 235 1420 80" fill="none" stroke="${secondary}" stroke-width="2.2" opacity="${highAlpha}"/><path d="M1140 540 C1195 395 1315 295 1440 245 C1405 405 1295 495 1140 540 Z" fill="${primary}" opacity="${highAlpha}"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'prism-beams':
      return {
        backgroundColor: baseBg,
        backgroundImage: toSvgDataUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 540" preserveAspectRatio="none"><polygon points="0,540 310,0 455,0 145,540" fill="${primary}" opacity="${lowAlpha}"/><polygon points="485,540 825,0 985,0 645,540" fill="${secondary}" opacity="${midAlpha}"/><polygon points="980,540 1310,0 1440,0 1190,540" fill="${primary}" opacity="${highAlpha}"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'nordic-chevrons':
      return {
        backgroundColor: baseBg,
        backgroundImage: toSvgDataUrl(
          `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 540" preserveAspectRatio="none"><polygon points="0,405 360,245 720,405 1080,245 1440,405 1440,455 1080,295 720,455 360,295 0,455" fill="${primary}" opacity="${midAlpha}"/><polygon points="0,475 360,325 720,475 1080,325 1440,475 1440,540 0,540" fill="${secondary}" opacity="${highAlpha}"/></svg>`,
        ),
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      };
    case 'floating-bubbles':
      return {
        backgroundColor: baseBg,
        backgroundImage: darkSurface
          ? isBold
            ? `linear-gradient(125deg, ${primary} 0%, ${secondary} 100%)`
            : `linear-gradient(135deg, ${baseBg} 0%, ${hexToRgba(primary, 0.5)} 50%, ${hexToRgba(secondary, 0.45)} 100%)`
          : `linear-gradient(135deg, ${hexToRgba(primary, 0.2)} 0%, #ffffff 50%, ${hexToRgba(secondary, 0.24)} 100%)`,
      };
    case 'orbital-bokeh':
      return {
        backgroundColor: baseBg,
        backgroundImage: darkSurface
          ? `radial-gradient(circle at 18% 25%, ${hexToRgba(primary, 0.35)} 0%, transparent 55%), radial-gradient(circle at 82% 75%, ${hexToRgba(secondary, 0.35)} 0%, transparent 55%)`
          : `radial-gradient(circle at 20% 25%, ${hexToRgba(primary, 0.16)} 0%, transparent 55%), radial-gradient(circle at 80% 75%, ${hexToRgba(secondary, 0.16)} 0%, transparent 55%), linear-gradient(180deg, #ffffff 0%, #f8fafc 100%)`,
      };
    case 'hover-spotlight':
      return {
        backgroundColor: darkSurface ? baseBg : '#0f172a',
        backgroundImage: `radial-gradient(circle at 50% 45%, ${hexToRgba(primary, 0.32)} 0%, ${hexToRgba(secondary, 0.16)} 45%, transparent 72%)`,
      };
    case 'parallax-waves':
      return {
        backgroundColor: baseBg,
        backgroundImage: darkSurface
          ? `linear-gradient(180deg, ${baseBg} 0%, ${hexToRgba(primary, 0.25)} 100%)`
          : `linear-gradient(180deg, #ffffff 0%, ${hexToRgba(primary, 0.1)} 100%)`,
      };
    default:
      return null;
  }
};

export interface HomeBannerStyleInput {
  bannerImageUrl?: string | null;
  bannerImageFit?: string | null;
  pattern?: string | null;
  themeSlug?: string;
  primaryColor?: string | null;
  secondaryColor?: string | null;
  customBgColor?: string | null;
}

export const buildHomeBannerAppearance = ({
  bannerImageUrl,
  bannerImageFit,
  pattern,
  themeSlug = 'default-theme',
  primaryColor,
  secondaryColor,
  customBgColor,
}: HomeBannerStyleInput): {
  style: Record<string, string>;
  hasBannerImage: boolean;
  isDarkSurface: boolean;
  resolvedPattern: HomePatternKey;
} => {
  const primary = primaryColor || '#2563eb';
  const secondary = secondaryColor || '#4f46e5';
  const rawNormalized = normalizeWavePatternKey(pattern);
  const resolvedPattern =
    rawNormalized === 'auto' ? getDefaultPatternForTheme(themeSlug) : rawNormalized;

  if (customBgColor && customBgColor.trim() && !(bannerImageUrl && bannerImageUrl.trim())) {
    const trimmed = customBgColor.trim();
    const detectedDark = isColorDark(trimmed);
    return {
      style: {
        background: trimmed,
        ...(!trimmed.includes('gradient') ? { backgroundImage: 'none' } : {}),
      },
      hasBannerImage: false,
      isDarkSurface: detectedDark !== null ? detectedDark : isThemeBannerDark(themeSlug, false),
      resolvedPattern,
    };
  }

  if (bannerImageUrl && bannerImageUrl.trim()) {
    const isContain = bannerImageFit === 'contain';
    const baseBg =
      customBgColor && customBgColor.trim()
        ? customBgColor.trim()
        : themeSlug === 'light-theme' || themeSlug === 'default-theme'
          ? '#0f172a'
          : '#020617';
    return {
      style: {
        backgroundColor: baseBg,
        backgroundImage: `linear-gradient(105deg, rgba(15, 23, 42, ${isContain ? 0.55 : 0.84}) 0%, ${hexToRgba(primary, isContain ? 0.35 : 0.52)} 55%, rgba(15, 23, 42, ${isContain ? 0.55 : 0.72}) 100%), url("${bannerImageUrl.trim()}")`,
        backgroundSize: isContain ? 'contain' : 'cover',
        backgroundRepeat: 'no-repeat',
        backgroundPosition: 'center center',
      },
      hasBannerImage: true,
      isDarkSurface: true,
      resolvedPattern,
    };
  }

  const isHoverSpotlight = resolvedPattern === 'hover-spotlight';
  const darkSurface = isHoverSpotlight || isThemeBannerDark(themeSlug, false);
  const isBold = themeSlug === 'bold';

  if (darkSurface) {
    const baseBg = isBold
      ? hexToRgba(primary, 0.96)
      : themeSlug === 'classic'
        ? '#1e1b4b'
        : themeSlug === 'professional'
          ? '#0c192c'
          : '#020617';

    // Keep bold contrast dark canvas on dark themes cleanly distinct from bright gradients on bold
    const darkCanvas = isBold ? '#111827' : baseBg;

    const svgStyle = buildDistinctSvgPattern(
      resolvedPattern,
      primary,
      secondary,
      darkCanvas,
      true,
      isBold,
    );
    if (svgStyle) {
      return {
        style: svgStyle,
        hasBannerImage: false,
        isDarkSurface: true,
        resolvedPattern,
      };
    }

    switch (resolvedPattern) {
      case 'duotone-rings':
        return {
          style: {
            backgroundColor: darkCanvas,
            backgroundImage: `repeating-radial-gradient(circle at 78% 45%, transparent 0, transparent 26px, ${hexToRgba(secondary, isBold ? 0.35 : 0.2)} 27px, transparent 29px), radial-gradient(circle at 18% 20%, ${hexToRgba(primary, isBold ? 0.65 : 0.4)} 0%, transparent 52%), radial-gradient(circle at 82% 80%, ${hexToRgba(secondary, isBold ? 0.5 : 0.32)} 0%, transparent 50%)`,
          },
          hasBannerImage: false,
          isDarkSurface: true,
          resolvedPattern,
        };
      case 'solid-minimal':
        return {
          style: {
            backgroundImage: isBold
              ? `linear-gradient(135deg, ${primary} 0%, ${secondary} 100%)`
              : `linear-gradient(135deg, ${darkCanvas} 0%, ${hexToRgba(primary, 0.55)} 65%, ${hexToRgba(secondary, 0.5)} 100%)`,
          },
          hasBannerImage: false,
          isDarkSurface: true,
          resolvedPattern,
        };
      case 'mesh-glow':
      default:
        return {
          style: {
            backgroundColor: darkCanvas,
            backgroundImage: isBold
              ? `radial-gradient(circle at 20% 25%, ${secondary} 0%, transparent 55%), linear-gradient(135deg, ${primary} 0%, #0f172a 100%)`
              : `radial-gradient(circle at 18% 22%, ${hexToRgba(primary, 0.42)} 0%, transparent 50%), radial-gradient(circle at 84% 75%, ${hexToRgba(secondary, 0.38)} 0%, transparent 52%), linear-gradient(135deg, ${darkCanvas} 0%, ${hexToRgba(primary, 0.22)} 100%)`,
          },
          hasBannerImage: false,
          isDarkSurface: true,
          resolvedPattern,
        };
    }
  }

  // Light / Editorial themes
  const lightCanvas = themeSlug === 'corporate-theme' ? '#f1f5f9' : '#f8fafc';
  const svgStyle = buildDistinctSvgPattern(
    resolvedPattern,
    primary,
    secondary,
    lightCanvas,
    false,
    false,
  );
  if (svgStyle) {
    return {
      style: svgStyle,
      hasBannerImage: false,
      isDarkSurface: false,
      resolvedPattern,
    };
  }

  switch (resolvedPattern) {
    case 'duotone-rings':
      return {
        style: {
          backgroundColor: lightCanvas,
          backgroundImage: `repeating-radial-gradient(circle at 80% 40%, transparent 0, transparent 28px, ${hexToRgba(secondary, 0.14)} 29px, transparent 31px), radial-gradient(circle at 18% 20%, ${hexToRgba(primary, 0.2)} 0%, transparent 50%)`,
        },
        hasBannerImage: false,
        isDarkSurface: false,
        resolvedPattern,
      };
    case 'solid-minimal':
      return {
        style: {
          backgroundImage: `linear-gradient(135deg, ${hexToRgba(primary, 0.1)} 0%, #ffffff 55%, ${hexToRgba(secondary, 0.12)} 100%)`,
        },
        hasBannerImage: false,
        isDarkSurface: false,
        resolvedPattern,
      };
    case 'mesh-glow':
    default:
      return {
        style: {
          backgroundColor: '#ffffff',
          backgroundImage: `radial-gradient(circle at 15% 20%, ${hexToRgba(primary, 0.2)} 0%, transparent 48%), radial-gradient(circle at 85% 75%, ${hexToRgba(secondary, 0.2)} 0%, transparent 50%), linear-gradient(120deg, ${hexToRgba(primary, 0.06)} 0%, #ffffff 50%, ${hexToRgba(secondary, 0.08)} 100%)`,
        },
        hasBannerImage: false,
        isDarkSurface: false,
        resolvedPattern,
      };
  }
};

const getDarkHeroBaseHex = (themeSlug?: string): string => {
  switch (themeSlug) {
    case 'bold':
      return '#111827';
    case 'classic':
      return '#1e1b4b';
    case 'professional':
      return '#0c192c';
    default:
      return '#020617';
  }
};

export const buildTransparentHeaderAppearance = ({
  bannerImageUrl,
  pattern,
  themeSlug = 'default-theme',
  primaryColor,
  secondaryColor,
  customBgColor,
}: HomeBannerStyleInput): {
  style: Record<string, string>;
  isDarkSurface: boolean;
} => {
  const heroAppearance = buildHomeBannerAppearance({
    bannerImageUrl,
    pattern,
    themeSlug,
    primaryColor,
    secondaryColor,
    customBgColor,
  });
  const primary = primaryColor || '#2563eb';
  const secondary = secondaryColor || '#4f46e5';

  if (customBgColor && customBgColor.trim()) {
    return {
      style: heroAppearance.style,
      isDarkSurface: heroAppearance.isDarkSurface,
    };
  }

  if (heroAppearance.hasBannerImage) {
    return {
      style: {
        backgroundColor: '#0f172a',
        backgroundImage: `linear-gradient(105deg, rgba(15, 23, 42, 0.92) 0%, ${hexToRgba(primary, 0.62)} 55%, rgba(15, 23, 42, 0.88) 100%)`,
      },
      isDarkSurface: true,
    };
  }

  if (heroAppearance.isDarkSurface) {
    const baseBg = getDarkHeroBaseHex(themeSlug);
    return {
      style: {
        backgroundColor: baseBg,
        backgroundImage: `linear-gradient(105deg, ${hexToRgba(primary, 0.24)} 0%, ${baseBg} 52%, ${hexToRgba(secondary, 0.3)} 100%)`,
      },
      isDarkSurface: true,
    };
  }

  const lightCanvas = themeSlug === 'corporate-theme' ? '#f1f5f9' : '#ffffff';
  return {
    style: {
      backgroundColor: lightCanvas,
      backgroundImage: `linear-gradient(120deg, ${hexToRgba(primary, 0.12)} 0%, ${lightCanvas} 50%, ${hexToRgba(secondary, 0.14)} 100%)`,
    },
    isDarkSurface: false,
  };
};
