<template>
  <Teleport to="body">
    <div
      v-if="open"
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/65 backdrop-blur-xs"
      role="dialog"
      aria-modal="true"
      @click.self="$emit('close')"
    >
      <div
        class="w-full max-h-[90vh] flex flex-col overflow-hidden"
        :class="[sizeClass, profile.modalSurfaceClass]"
      >
        <div
          class="px-6 py-4 border-b flex items-start justify-between gap-4"
          :class="profile.dividerClass"
        >
          <div>
            <h2 class="text-lg" :class="profile.headingClass">{{ title }}</h2>
            <p v-if="subtitle" class="text-xs mt-0.5" :class="profile.mutedTextClass">
              {{ subtitle }}
            </p>
          </div>
          <button
            type="button"
            class="text-sm font-bold px-2.5 py-1 transition"
            :class="profile.ghostBtnClass"
            aria-label="Close modal"
            @click="$emit('close')"
          >
            &times;
          </button>
        </div>

        <div class="p-6 overflow-y-auto space-y-4">
          <slot />
        </div>

        <div
          v-if="$slots.footer"
          class="px-6 py-4 border-t flex flex-wrap justify-end gap-2"
          :class="profile.dividerClass"
        >
          <slot name="footer" />
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted } from 'vue';
import { getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

interface Props {
  open: boolean;
  title: string;
  subtitle?: string;
  size?: 'sm' | 'md' | 'lg' | 'xl';
  themeSlug?: string | null;
}

const props = withDefaults(defineProps<Props>(), {
  subtitle: '',
  size: 'md',
  themeSlug: null,
});

const emit = defineEmits<{
  (e: 'close'): void;
}>();

const { themeSlug: activeThemeSlug } = useThemeConfig();
const profile = computed(() =>
  getThemeProfile(normalizeThemeSlug(props.themeSlug || activeThemeSlug.value)),
);

const sizeClass = computed(() => {
  switch (props.size) {
    case 'sm':
      return 'max-w-md';
    case 'lg':
      return 'max-w-2xl';
    case 'xl':
      return 'max-w-4xl';
    default:
      return 'max-w-lg';
  }
});

const onKeydown = (event: KeyboardEvent) => {
  if (event.key === 'Escape' && props.open) {
    emit('close');
  }
};

onMounted(() => {
  if (import.meta.client) {
    window.addEventListener('keydown', onKeydown);
  }
});

onBeforeUnmount(() => {
  if (import.meta.client) {
    window.removeEventListener('keydown', onKeydown);
  }
});
</script>
