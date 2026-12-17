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
    [
      getCardVariantClass(componentSettings.cardStyle.value, themeSlug.value),
      componentSettings.cardFrameClass.value,
    ]
      .filter(Boolean)
      .join(' '),
  );

  const inputClass = computed(() =>
    getInputVariantClass(componentSettings.inputStyle.value, profile.value.inputClass),
  );

  const selectClass = computed(() =>
    getInputVariantClass(componentSettings.inputStyle.value, profile.value.selectClass),
  );

  const textareaClass = computed(() =>
    getInputVariantClass(componentSettings.inputStyle.value, profile.value.textareaClass),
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

  const errorBannerClass = computed(() => profile.value.bannerErrorClass);
  const successBannerClass = computed(() => profile.value.bannerSuccessClass);
  const noticeBannerClass = computed(() => profile.value.bannerWarningClass);
  const infoBannerClass = computed(() => profile.value.bannerInfoClass);

  return {
    ...componentSettings,
    themeSlug,
    profile,
    cardClass,
    inputClass,
    selectClass,
    textareaClass,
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
    infoBannerClass,
  };
}
