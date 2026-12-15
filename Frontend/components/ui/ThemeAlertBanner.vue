<template>
  <div v-if="message" class="flex items-start justify-between gap-3" :class="bannerClass">
    <div class="flex items-start gap-2.5 min-w-0">
      <svg
        v-if="variant === 'success'"
        class="w-5 h-5 shrink-0 mt-0.5"
        fill="none"
        stroke="currentColor"
        viewBox="0 0 24 24"
      >
        <path
          stroke-linecap="round"
          stroke-linejoin="round"
          stroke-width="2"
          d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
        />
      </svg>
      <svg
        v-else-if="variant === 'error'"
        class="w-5 h-5 shrink-0 mt-0.5"
        fill="none"
        stroke="currentColor"
        viewBox="0 0 24 24"
      >
        <path
          stroke-linecap="round"
          stroke-linejoin="round"
          stroke-width="2"
          d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
        />
      </svg>
      <svg
        v-else-if="variant === 'warning'"
        class="w-5 h-5 shrink-0 mt-0.5"
        fill="none"
        stroke="currentColor"
        viewBox="0 0 24 24"
      >
        <path
          stroke-linecap="round"
          stroke-linejoin="round"
          stroke-width="2"
          d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
        />
      </svg>
      <svg
        v-else
        class="w-5 h-5 shrink-0 mt-0.5"
        fill="none"
        stroke="currentColor"
        viewBox="0 0 24 24"
      >
        <path
          stroke-linecap="round"
          stroke-linejoin="round"
          stroke-width="2"
          d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
        />
      </svg>
      <p class="leading-relaxed">{{ message }}</p>
    </div>

    <button
      v-if="dismissible"
      type="button"
      class="shrink-0 opacity-70 hover:opacity-100 text-xs font-bold cursor-pointer"
      aria-label="Dismiss notification"
      @click="$emit('dismiss')"
    >
      &times;
    </button>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

interface Props {
  variant?: 'success' | 'error' | 'warning' | 'info';
  message?: string | null;
  dismissible?: boolean;
  themeSlug?: string | null;
}

const props = withDefaults(defineProps<Props>(), {
  variant: 'info',
  message: '',
  dismissible: false,
  themeSlug: null,
});

defineEmits<{
  (e: 'dismiss'): void;
}>();

const { themeSlug: activeThemeSlug } = useThemeConfig();
const profile = computed(() =>
  getThemeProfile(normalizeThemeSlug(props.themeSlug || activeThemeSlug.value)),
);

const bannerClass = computed(() => {
  switch (props.variant) {
    case 'success':
      return profile.value.bannerSuccessClass;
    case 'error':
      return profile.value.bannerErrorClass;
    case 'warning':
      return profile.value.bannerWarningClass;
    default:
      return profile.value.bannerInfoClass;
  }
});
</script>
