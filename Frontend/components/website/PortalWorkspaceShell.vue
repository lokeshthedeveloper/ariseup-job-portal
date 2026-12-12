<template>
  <section :class="[profile.pageBgClass, 'py-12 min-h-[70vh]', profile.fontClass]">
    <div :class="[containerClass, maxWidthClass, 'space-y-6']">
      <div v-if="title" class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <span v-if="kicker" :class="profile.kickerClass">{{ kicker }}</span>
          <h1 class="text-3xl mt-1" :class="profile.headingClass">{{ title }}</h1>
          <p v-if="subtitle" class="text-sm mt-1" :class="profile.mutedTextClass">
            {{ subtitle }}
          </p>
        </div>
        <slot name="header-actions" />
      </div>

      <slot :profile="profile" :card-class="cardClass" :is-dark="profile.isDark" />
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getCardVariantClass, getLayoutContainerClass, getThemeProfile } from '~/utils/themeTokens';

interface Props {
  title?: string;
  subtitle?: string;
  kicker?: string;
  narrow?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  title: '',
  subtitle: '',
  kicker: '',
  narrow: false,
});

const { themeSlug, layoutStructure } = useThemeConfig();
const profile = computed(() => getThemeProfile(themeSlug.value));
const cardClass = computed(() => getCardVariantClass(undefined, themeSlug.value));
const containerClass = computed(() =>
  getLayoutContainerClass(layoutStructure.value, props.narrow ? 'narrow' : 'standard'),
);
const maxWidthClass = computed(() => (props.narrow ? 'max-w-4xl' : ''));
</script>
