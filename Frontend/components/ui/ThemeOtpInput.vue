<template>
  <div class="space-y-2">
    <label
      v-if="label"
      class="block text-xs font-bold uppercase tracking-wider"
      :class="profile.mutedTextClass"
    >
      {{ label }}
    </label>

    <div class="flex flex-wrap items-center gap-2 sm:gap-2.5" @paste.prevent="handlePaste">
      <input
        v-for="idx in length"
        :key="idx"
        :ref="(el) => setInputRef(el, idx - 1)"
        type="text"
        inputmode="numeric"
        maxlength="1"
        :aria-label="`OTP digit ${idx}`"
        :value="digits[idx - 1] || ''"
        :class="profile.otpBoxClass"
        @input="onInput(idx - 1, $event)"
        @keydown="onKeydown(idx - 1, $event)"
      />
    </div>

    <p v-if="hint" class="text-xs" :class="profile.mutedTextClass">{{ hint }}</p>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import { getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

interface Props {
  modelValue: string;
  length?: number;
  label?: string;
  hint?: string;
  themeSlug?: string | null;
}

const props = withDefaults(defineProps<Props>(), {
  length: 6,
  label: '',
  hint: '',
  themeSlug: null,
});

const emit = defineEmits<{
  (e: 'update:modelValue', value: string): void;
}>();

const { themeSlug: activeThemeSlug } = useThemeConfig();
const profile = computed(() =>
  getThemeProfile(normalizeThemeSlug(props.themeSlug || activeThemeSlug.value)),
);

const inputRefs = ref<Array<HTMLInputElement | null>>([]);
const setInputRef = (el: unknown, index: number) => {
  inputRefs.value[index] = (el as HTMLInputElement | null) || null;
};

const digits = computed(() => {
  const clean = String(props.modelValue || '')
    .replace(/\D/g, '')
    .slice(0, props.length);
  return Array.from({ length: props.length }, (_, idx) => clean[idx] || '');
});

const updateDigit = (index: number, char: string) => {
  const arr = [...digits.value];
  arr[index] = char;
  emit('update:modelValue', arr.join(''));
};

const focusIndex = (index: number) => {
  const clamped = Math.max(0, Math.min(props.length - 1, index));
  inputRefs.value[clamped]?.focus();
};

const onInput = (index: number, event: Event) => {
  const target = event.target as HTMLInputElement;
  const digit = target.value.replace(/\D/g, '').slice(-1);
  target.value = digit;
  updateDigit(index, digit);
  if (digit && index < props.length - 1) {
    focusIndex(index + 1);
  }
};

const onKeydown = (index: number, event: KeyboardEvent) => {
  if (event.key === 'Backspace') {
    if (!digits.value[index] && index > 0) {
      updateDigit(index - 1, '');
      focusIndex(index - 1);
    } else {
      updateDigit(index, '');
    }
    return;
  }
  if (event.key === 'ArrowLeft' && index > 0) {
    event.preventDefault();
    focusIndex(index - 1);
  }
  if (event.key === 'ArrowRight' && index < props.length - 1) {
    event.preventDefault();
    focusIndex(index + 1);
  }
};

const handlePaste = (event: ClipboardEvent) => {
  const text = event.clipboardData?.getData('text') || '';
  const clean = text.replace(/\D/g, '').slice(0, props.length);
  if (!clean) return;
  emit('update:modelValue', clean);
  focusIndex(Math.min(clean.length, props.length - 1));
};
</script>
