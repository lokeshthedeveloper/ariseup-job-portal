<template>
  <NuxtLink v-if="to" :to="to" :class="computedClasses">
    <slot />
  </NuxtLink>
  <a v-else-if="href" :href="href" :class="computedClasses">
    <slot />
  </a>
  <button v-else :type="type" :disabled="disabled || loading" :class="computedClasses">
    <span
      v-if="loading"
      class="inline-block w-4 h-4 border-2 border-current border-t-transparent rounded-full animate-spin mr-2"
    ></span>
    <slot />
  </button>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { useThemeConfig } from '~/composables/useThemeConfig';
import { getButtonVariantClass, getThemeProfile } from '~/utils/themeTokens';

interface Props {
  to?: string;
  href?: string;
  type?: 'button' | 'submit' | 'reset';
  variant?: 'primary' | 'secondary' | 'outline';
  buttonStyle?: 'solid' | 'outline' | 'pill' | 'sharp';
  themeSlug?: string | null;
  size?: 'sm' | 'md' | 'lg';
  disabled?: boolean;
  loading?: boolean;
  block?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  to: undefined,
  href: undefined,
  type: 'button',
  variant: 'primary',
  buttonStyle: undefined,
  themeSlug: null,
  size: 'md',
  disabled: false,
  loading: false,
  block: false,
});

const { themeSlug: activeThemeSlug } = useThemeConfig();

const effectiveSlug = computed(() => props.themeSlug || activeThemeSlug.value);
const profile = computed(() => getThemeProfile(effectiveSlug.value));

const variantClass = computed(() => {
  if (props.buttonStyle) {
    return getButtonVariantClass(props.buttonStyle, effectiveSlug.value);
  }
  if (props.variant === 'secondary') return profile.value.secondaryBtnClass;
  if (props.variant === 'outline') return profile.value.outlineBtnClass;
  return profile.value.primaryBtnClass;
});

const sizeClass = computed(() => {
  switch (props.size) {
    case 'sm':
      return 'px-3.5 py-2 text-xs';
    case 'lg':
      return 'px-7 py-3.5 text-base';
    default:
      return 'px-5 py-2.5 text-sm';
  }
});

const computedClasses = computed(() => [
  'inline-flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed',
  variantClass.value,
  sizeClass.value,
  props.block ? 'w-full' : '',
]);
</script>
