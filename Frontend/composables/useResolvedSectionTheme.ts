import { computed } from 'vue';
import { useComponentSettings, type ComponentDefaults } from '~/composables/useComponentSettings';
import {
  getButtonVariantClass,
  getCardVariantClass,
  getGridColumnsClass,
  getInputVariantClass,
  getSectionSpacingClass,
  getThemeProfile,
} from '~/utils/themeTokens';

export function useResolvedSectionTheme(slug: string, defaults: ComponentDefaults = {}) {
  const componentSettings = useComponentSettings(slug, defaults);

  const themeSlug = componentSettings.resolvedThemeSlug;
  const profile = computed(() => getThemeProfile(themeSlug.value));

  const cardClass = computed(() =>
    getCardVariantClass(componentSettings.cardStyle.value, themeSlug.value),
  );

  const inputClass = computed(() =>
    getInputVariantClass(componentSettings.inputStyle.value, profile.value.inputClass),
  );

  const buttonClass = computed(() =>
    getButtonVariantClass(componentSettings.buttonStyleVariant.value, themeSlug.value),
  );

  const containerClass = componentSettings.containerClass;
  const sectionFrameClass = componentSettings.sectionFrameClass;

  const spacingClass = computed(() => getSectionSpacingClass(componentSettings.spacing.value));

  const gridClass = computed(() => getGridColumnsClass(componentSettings.columns.value));

  const isDark = computed(() => profile.value.isDark);
  const isBold = computed(() => themeSlug.value === 'bold');
  const isClassic = computed(() => themeSlug.value === 'classic');

  const errorBannerClass = computed(() =>
    isDark.value
      ? 'rounded-xl border border-rose-500/40 bg-rose-950/60 text-rose-200 px-4 py-3 text-sm'
      : 'rounded-xl border border-rose-200 bg-rose-50 text-rose-800 px-4 py-3 text-sm',
  );

  const successBannerClass = computed(() =>
    isDark.value
      ? 'rounded-xl border border-emerald-500/40 bg-emerald-950/60 text-emerald-200 px-4 py-3 text-sm'
      : 'rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 px-4 py-3 text-sm',
  );

  const noticeBannerClass = computed(() =>
    isDark.value
      ? 'rounded-xl border border-amber-500/40 bg-amber-950/60 text-amber-200 px-4 py-3 text-sm'
      : 'rounded-xl border border-amber-200 bg-amber-50 text-amber-900 px-4 py-3 text-sm',
  );

  return {
    ...componentSettings,
    themeSlug,
    profile,
    cardClass,
    inputClass,
    buttonClass,
    containerClass,
    sectionFrameClass,
    spacingClass,
    gridClass,
    isDark,
    isBold,
    isClassic,
    errorBannerClass,
    successBannerClass,
    noticeBannerClass,
  };
}
