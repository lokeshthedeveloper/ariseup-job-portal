<template>
  <template v-if="src">
    <img
      v-if="variant === 'backdrop'"
      :src="src"
      alt=""
      aria-hidden="true"
      class="pointer-events-none absolute inset-0 w-full h-full z-0"
      :class="size === 'contain' ? 'object-contain opacity-20' : 'object-cover opacity-20'"
    />
    <div
      v-else-if="variant === 'banner'"
      class="mt-8 overflow-hidden rounded-2xl border border-white/20 shadow-lg"
    >
      <img
        :src="src"
        :alt="alt || 'Section highlight'"
        :class="bannerSizeClass"
        class="w-full object-cover"
      />
    </div>
    <img
      v-else
      :src="src"
      :alt="alt || 'Section media'"
      class="rounded-xl border border-black/10"
      :class="getSectionImageClass(size, variant === 'auth' ? 'auth' : 'media')"
    />
  </template>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getSectionImageClass } from '~/utils/themeTokens';

const props = withDefaults(
  defineProps<{
    src?: string | null;
    size?: string | null;
    alt?: string;
    variant?: 'backdrop' | 'banner' | 'auth' | 'media';
  }>(),
  {
    src: '',
    size: '',
    alt: '',
    variant: 'media',
  },
);

const bannerSizeClass = computed(() => {
  if (props.size === 'sm') return 'h-36 md:h-40';
  if (props.size === 'lg') return 'h-64 md:h-80';
  return 'h-48 md:h-56';
});
</script>
