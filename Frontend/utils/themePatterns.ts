import type { ThemeSlug } from './themeTokens';

export type LogoSize = 'small' | 'medium' | 'large';

export type HomePatternKey =
  | 'auto'
  | 'mesh-glow'
  | 'geometric-grid'
  | 'diagonal-stripes'
  | 'dot-matrix'
  | 'topographic-waves'
  | 'duotone-rings'
  | 'solid-minimal';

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

export const getDefaultPatternForTheme = (themeSlug?: string): HomePatternKey => {
  switch (themeSlug as ThemeSlug) {
    case 'dark-theme':
      return 'duotone-rings';
    case 'bold':
      return 'diagonal-stripes';
    case 'corporate-theme':
      return 'geometric-grid';
    case 'light-theme':
      return 'dot-matrix';
    case 'classic':
      return 'topographic-waves';
    case 'professional':
      return 'duotone-rings';
    case 'creative':
    case 'modern':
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

export interface HomeBannerStyleInput {
  bannerImageUrl?: string | null;
  pattern?: string | null;
  themeSlug?: string;
  primaryColor?: string | null;
  secondaryColor?: string | null;
  customBgColor?: string | null;
}

export const buildHomeBannerAppearance = ({
  bannerImageUrl,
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
  const resolvedPattern =
    !pattern || pattern === 'auto'
      ? getDefaultPatternForTheme(themeSlug)
      : (pattern as HomePatternKey);

  if (customBgColor && customBgColor.trim()) {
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
    return {
      style: {
        backgroundImage: `linear-gradient(105deg, rgba(15, 23, 42, 0.84) 0%, ${hexToRgba(primary, 0.52)} 55%, rgba(15, 23, 42, 0.72) 100%), url("${bannerImageUrl.trim()}")`,
        backgroundSize: 'cover',
        backgroundPosition: 'center',
      },
      hasBannerImage: true,
      isDarkSurface: true,
      resolvedPattern,
    };
  }

  const darkSurface = isThemeBannerDark(themeSlug, false);

  if (darkSurface) {
    const baseBg =
      themeSlug === 'bold'
        ? '#09090b'
        : themeSlug === 'classic'
          ? '#1e1b4b'
          : themeSlug === 'professional'
            ? '#0c192c'
            : '#020617';

    switch (resolvedPattern) {
      case 'geometric-grid':
        return {
          style: {
            backgroundColor: baseBg,
            backgroundImage: `linear-gradient(${hexToRgba(primary, 0.2)} 1px, transparent 1px), linear-gradient(90deg, ${hexToRgba(secondary, 0.18)} 1px, transparent 1px), radial-gradient(circle at 80% 20%, ${hexToRgba(primary, 0.34)}, transparent 55%)`,
            backgroundSize: '36px 36px, 36px 36px, 100% 100%',
          },
          hasBannerImage: false,
          isDarkSurface: true,
          resolvedPattern,
        };
      case 'diagonal-stripes':
        return {
          style: {
            backgroundColor: baseBg,
            backgroundImage: `repeating-linear-gradient(135deg, ${hexToRgba(primary, 0.2)} 0px, ${hexToRgba(primary, 0.2)} 12px, transparent 12px, transparent 36px), radial-gradient(circle at 85% 25%, ${hexToRgba(secondary, 0.38)} 0%, transparent 55%), radial-gradient(circle at 15% 85%, ${hexToRgba(primary, 0.32)} 0%, transparent 55%)`,
          },
          hasBannerImage: false,
          isDarkSurface: true,
          resolvedPattern,
        };
      case 'dot-matrix':
        return {
          style: {
            backgroundColor: baseBg,
            backgroundImage: `radial-gradient(${hexToRgba(secondary, 0.38)} 1.5px, transparent 1.5px), radial-gradient(circle at 20% 25%, ${hexToRgba(primary, 0.36)} 0%, transparent 52%)`,
            backgroundSize: '24px 24px, 100% 100%',
          },
          hasBannerImage: false,
          isDarkSurface: true,
          resolvedPattern,
        };
      case 'topographic-waves':
        return {
          style: {
            backgroundColor: baseBg,
            backgroundImage: `repeating-radial-gradient(circle at 18% 85%, transparent 0, transparent 22px, ${hexToRgba(primary, 0.18)} 23px, transparent 25px), radial-gradient(circle at 84% 18%, ${hexToRgba(secondary, 0.38)} 0%, transparent 52%)`,
          },
          hasBannerImage: false,
          isDarkSurface: true,
          resolvedPattern,
        };
      case 'duotone-rings':
        return {
          style: {
            backgroundColor: baseBg,
            backgroundImage: `repeating-radial-gradient(circle at 78% 45%, transparent 0, transparent 26px, ${hexToRgba(secondary, 0.18)} 27px, transparent 29px), radial-gradient(circle at 18% 20%, ${hexToRgba(primary, 0.4)} 0%, transparent 52%), radial-gradient(circle at 82% 80%, ${hexToRgba(secondary, 0.32)} 0%, transparent 50%)`,
          },
          hasBannerImage: false,
          isDarkSurface: true,
          resolvedPattern,
        };
      case 'solid-minimal':
        return {
          style: {
            backgroundImage: `linear-gradient(135deg, ${baseBg} 0%, ${hexToRgba(primary, 0.55)} 65%, ${hexToRgba(secondary, 0.5)} 100%)`,
          },
          hasBannerImage: false,
          isDarkSurface: true,
          resolvedPattern,
        };
      case 'mesh-glow':
      default:
        return {
          style: {
            backgroundColor: baseBg,
            backgroundImage: `radial-gradient(circle at 18% 22%, ${hexToRgba(primary, 0.42)} 0%, transparent 50%), radial-gradient(circle at 84% 75%, ${hexToRgba(secondary, 0.38)} 0%, transparent 52%), linear-gradient(135deg, ${baseBg} 0%, ${hexToRgba(primary, 0.22)} 100%)`,
          },
          hasBannerImage: false,
          isDarkSurface: true,
          resolvedPattern,
        };
    }
  }

  // Light / Editorial themes (default-theme, light-theme, corporate-theme, creative, modern)
  const lightCanvas = themeSlug === 'corporate-theme' ? '#f1f5f9' : '#f8fafc';
  switch (resolvedPattern) {
    case 'geometric-grid':
      return {
        style: {
          backgroundColor: lightCanvas,
          backgroundImage: `linear-gradient(${hexToRgba(primary, 0.08)} 1px, transparent 1px), linear-gradient(90deg, ${hexToRgba(secondary, 0.08)} 1px, transparent 1px), radial-gradient(circle at 85% 20%, ${hexToRgba(primary, 0.14)} 0%, transparent 55%)`,
          backgroundSize: '32px 32px, 32px 32px, 100% 100%',
        },
        hasBannerImage: false,
        isDarkSurface: false,
        resolvedPattern,
      };
    case 'diagonal-stripes':
      return {
        style: {
          backgroundColor: '#ffffff',
          backgroundImage: `repeating-linear-gradient(135deg, ${hexToRgba(primary, 0.07)} 0px, ${hexToRgba(primary, 0.07)} 10px, transparent 10px, transparent 30px), linear-gradient(120deg, ${hexToRgba(primary, 0.12)} 0%, ${hexToRgba(secondary, 0.14)} 100%)`,
        },
        hasBannerImage: false,
        isDarkSurface: false,
        resolvedPattern,
      };
    case 'dot-matrix':
      return {
        style: {
          backgroundColor: '#ffffff',
          backgroundImage: `radial-gradient(${hexToRgba(primary, 0.22)} 1.5px, transparent 1.5px), radial-gradient(circle at 88% 18%, ${hexToRgba(secondary, 0.16)} 0%, transparent 50%)`,
          backgroundSize: '20px 20px, 100% 100%',
        },
        hasBannerImage: false,
        isDarkSurface: false,
        resolvedPattern,
      };
    case 'topographic-waves':
      return {
        style: {
          backgroundColor: lightCanvas,
          backgroundImage: `repeating-radial-gradient(circle at 20% 90%, transparent 0, transparent 22px, ${hexToRgba(primary, 0.11)} 23px, transparent 25px), radial-gradient(circle at 85% 15%, ${hexToRgba(secondary, 0.18)} 0%, transparent 52%)`,
        },
        hasBannerImage: false,
        isDarkSurface: false,
        resolvedPattern,
      };
    case 'duotone-rings':
      return {
        style: {
          backgroundColor: lightCanvas,
          backgroundImage: `repeating-radial-gradient(circle at 80% 40%, transparent 0, transparent 28px, ${hexToRgba(secondary, 0.11)} 29px, transparent 31px), radial-gradient(circle at 18% 20%, ${hexToRgba(primary, 0.16)} 0%, transparent 50%)`,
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
          backgroundImage: `radial-gradient(circle at 15% 20%, ${hexToRgba(primary, 0.18)} 0%, transparent 48%), radial-gradient(circle at 85% 75%, ${hexToRgba(secondary, 0.18)} 0%, transparent 50%), linear-gradient(120deg, ${hexToRgba(primary, 0.06)} 0%, #ffffff 50%, ${hexToRgba(secondary, 0.08)} 100%)`,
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
      return '#09090b';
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
