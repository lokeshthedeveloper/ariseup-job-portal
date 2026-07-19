import { computed } from "vue";
import { useThemeConfig } from "./useThemeConfig";
import type { ComponentSettings } from "~/types/theme";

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
}

export function useComponentSettings(
  slug: string,
  defaults: ComponentDefaults = {}
) {
  const { themeConfig } = useThemeConfig();

  const componentObj = computed(() => {
    return themeConfig.value?.components?.[slug] || null;
  });

  const rawSettings = computed<ComponentSettings | null>(() => {
    return componentObj.value?.settings || null;
  });

  const isVisible = computed<boolean>(() => {
    if (rawSettings.value && typeof rawSettings.value.is_visible === "boolean") {
      return rawSettings.value.is_visible;
    }
    return defaults.is_visible ?? true;
  });

  const headingText = computed<string>(() => {
    return (
      rawSettings.value?.heading_text ||
      defaults.heading_text ||
      ""
    );
  });

  const subheadingText = computed<string>(() => {
    return (
      rawSettings.value?.subheading_text ||
      defaults.subheading_text ||
      ""
    );
  });

  const buttonText = computed<string>(() => {
    return (
      rawSettings.value?.button_text ||
      defaults.button_text ||
      ""
    );
  });

  const secondaryButtonText = computed<string>(() => {
    return (
      rawSettings.value?.secondary_button_text ||
      defaults.secondary_button_text ||
      ""
    );
  });

  const searchPlaceholder = computed<string>(() => {
    return (
      rawSettings.value?.search_placeholder ||
      defaults.search_placeholder ||
      "Job title, keywords, or company"
    );
  });

  const locationPlaceholder = computed<string>(() => {
    return (
      rawSettings.value?.location_placeholder ||
      defaults.location_placeholder ||
      "City, state, or remote"
    );
  });

  const copyrightText = computed<string>(() => {
    return (
      rawSettings.value?.copyright_text ||
      defaults.copyright_text ||
      ""
    );
  });

  const bgColor = computed<string>(() => {
    return rawSettings.value?.bg_color || defaults.bg_color || "";
  });

  const textColor = computed<string>(() => {
    return rawSettings.value?.text_color || defaults.text_color || "";
  });

  const headingColor = computed<string>(() => {
    return rawSettings.value?.heading_color || defaults.heading_color || "";
  });

  const subheadingColor = computed<string>(() => {
    return rawSettings.value?.subheading_color || defaults.subheading_color || "";
  });

  const buttonBgColor = computed<string>(() => {
    return rawSettings.value?.button_bg_color || defaults.button_bg_color || "";
  });

  const buttonTextColor = computed<string>(() => {
    return rawSettings.value?.button_text_color || defaults.button_text_color || "";
  });

  const containerStyle = computed(() => {
    const style: Record<string, string> = {};
    if (bgColor.value) {
      style.background = bgColor.value;
      if (!bgColor.value.includes('gradient')) {
        style.backgroundImage = 'none';
      }
    }
    if (textColor.value) style.color = textColor.value;
    return style;
  });

  const headingStyle = computed(() => {
    const style: Record<string, string> = {};
    if (headingColor.value) style.color = headingColor.value;
    return style;
  });

  const subheadingStyle = computed(() => {
    const style: Record<string, string> = {};
    if (subheadingColor.value) style.color = subheadingColor.value;
    return style;
  });

  const buttonStyle = computed(() => {
    const style: Record<string, string> = {};
    if (buttonBgColor.value) {
      style.background = buttonBgColor.value;
      if (!buttonBgColor.value.includes('gradient')) {
        style.backgroundImage = 'none';
      }
    }
    if (buttonTextColor.value) style.color = buttonTextColor.value;
    return style;
  });

  return {
    settings: rawSettings,
    isVisible,
    headingText,
    subheadingText,
    buttonText,
    secondaryButtonText,
    searchPlaceholder,
    locationPlaceholder,
    copyrightText,
    bgColor,
    textColor,
    headingColor,
    subheadingColor,
    buttonBgColor,
    buttonTextColor,
    containerStyle,
    headingStyle,
    subheadingStyle,
    buttonStyle,
  };
}
