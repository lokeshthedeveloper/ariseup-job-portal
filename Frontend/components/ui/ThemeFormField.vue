<template>
  <div class="space-y-1.5">
    <div v-if="variant === 'floating'" class="relative pt-1.5">
      <label
        v-if="label"
        class="inline-flex items-center gap-0.5 px-1.5 text-[11px] font-semibold tracking-wide ml-3 -mb-2 relative z-10"
        :class="[
          floatingLabelBgClass,
          error ? 'text-rose-500' : valid ? 'text-emerald-600' : profile.mutedTextClass,
        ]"
      >
        <span>{{ label }}</span>
        <span v-if="required" class="text-rose-500">*</span>
      </label>
      <div class="relative flex items-center">
        <span
          v-if="$slots.prefix"
          class="absolute left-3.5 inset-y-0 flex items-center pointer-events-none"
          :class="profile.mutedTextClass"
        >
          <slot name="prefix" />
        </span>
        <slot
          :input-class="resolvedInputClass"
          :select-class="resolvedSelectClass"
          :textarea-class="resolvedTextareaClass"
          :pill-input-class="resolvedPillInputClass"
          :profile="profile"
        />
        <span
          v-if="error || valid"
          class="absolute right-3.5 inset-y-0 flex items-center pointer-events-none"
        >
          <svg
            v-if="error"
            class="w-4 h-4 text-rose-500"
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
            v-else-if="valid"
            class="w-4 h-4 text-emerald-500"
            fill="none"
            stroke="currentColor"
            viewBox="0 0 24 24"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2.5"
              d="M5 13l4 4L19 7"
            />
          </svg>
        </span>
      </div>
    </div>

    <template v-else>
      <label
        v-if="label"
        class="block text-xs sm:text-sm font-semibold"
        :class="error ? 'text-rose-500' : valid ? 'text-emerald-600' : profile.bodyTextClass"
      >
        {{ label }}
        <span v-if="required" class="text-rose-500 ml-0.5">*</span>
      </label>
      <div class="relative flex items-center">
        <span
          v-if="$slots.prefix"
          class="absolute left-3.5 inset-y-0 flex items-center pointer-events-none"
          :class="profile.mutedTextClass"
        >
          <slot name="prefix" />
        </span>
        <slot
          :input-class="resolvedInputClass"
          :select-class="resolvedSelectClass"
          :textarea-class="resolvedTextareaClass"
          :pill-input-class="resolvedPillInputClass"
          :profile="profile"
        />
        <span
          v-if="error || valid"
          class="absolute right-3.5 inset-y-0 flex items-center pointer-events-none"
        >
          <svg
            v-if="error"
            class="w-4 h-4 text-rose-500"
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
            v-else-if="valid"
            class="w-4 h-4 text-emerald-500"
            fill="none"
            stroke="currentColor"
            viewBox="0 0 24 24"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2.5"
              d="M5 13l4 4L19 7"
            />
          </svg>
        </span>
      </div>
    </template>

    <p v-if="error" class="text-xs text-rose-500 font-medium">{{ error }}</p>
    <p v-else-if="hint" class="text-xs" :class="profile.mutedTextClass">{{ hint }}</p>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

interface Props {
  label?: string;
  required?: boolean;
  error?: string | null;
  valid?: boolean;
  hint?: string;
  variant?: 'default' | 'floating' | 'pill';
  themeSlug?: string | null;
}

const props = withDefaults(defineProps<Props>(), {
  label: '',
  required: false,
  error: null,
  valid: false,
  hint: '',
  variant: 'default',
  themeSlug: null,
});

const { themeSlug: activeThemeSlug } = useThemeConfig();
const profile = computed(() =>
  getThemeProfile(normalizeThemeSlug(props.themeSlug || activeThemeSlug.value)),
);

const stateOverride = computed(() => {
  if (props.error) {
    return '!border-rose-500 focus:!border-rose-500 focus:!ring-rose-500/20 pr-10';
  }
  if (props.valid) {
    return '!border-emerald-500 focus:!border-emerald-500 focus:!ring-emerald-500/20 pr-10';
  }
  return '';
});

const resolvedInputClass = computed(() => {
  const base = props.variant === 'pill' ? profile.value.pillInputClass : profile.value.inputClass;
  return stateOverride.value ? `${base} ${stateOverride.value}` : base;
});

const resolvedPillInputClass = computed(() =>
  stateOverride.value
    ? `${profile.value.pillInputClass} ${stateOverride.value}`
    : profile.value.pillInputClass,
);

const resolvedSelectClass = computed(() =>
  stateOverride.value
    ? `${profile.value.selectClass} ${stateOverride.value}`
    : profile.value.selectClass,
);

const resolvedTextareaClass = computed(() =>
  stateOverride.value
    ? `${profile.value.textareaClass} ${stateOverride.value}`
    : profile.value.textareaClass,
);

const floatingLabelBgClass = computed(() => (profile.value.isDark ? 'bg-slate-900' : 'bg-white'));
</script>
