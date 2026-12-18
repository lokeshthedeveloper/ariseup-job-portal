<template>
  <div ref="rootRef" class="relative w-full">
    <button
      type="button"
      :disabled="disabled"
      aria-haspopup="listbox"
      :aria-expanded="isOpen ? 'true' : 'false'"
      class="w-full flex items-center justify-between gap-2 text-left transition-colors disabled:opacity-60 disabled:cursor-not-allowed cursor-pointer"
      :class="[
        compact ? 'px-3 py-1.5 text-xs' : 'px-3.5 py-2.5 text-sm',
        selectClass || defaultTriggerClass,
      ]"
      @click="toggleOpen"
    >
      <span class="truncate" :class="selectedLabel ? '' : profile.mutedTextClass">
        {{ selectedLabel || placeholder }}
      </span>
      <span class="flex items-center gap-1.5 shrink-0">
        <span
          v-if="allowClear && selectedLabel && !disabled"
          role="button"
          tabindex="0"
          aria-label="Clear selection"
          class="opacity-60 hover:opacity-100 text-xs px-1"
          @click.stop="clearSelection"
          @keydown.enter.stop="clearSelection"
        >
          &times;
        </span>
        <svg
          class="w-4 h-4 opacity-60 transition-transform"
          :class="isOpen ? 'rotate-180' : ''"
          fill="none"
          stroke="currentColor"
          viewBox="0 0 24 24"
        >
          <path
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
            d="M19 9l-7 7-7-7"
          />
        </svg>
      </span>
    </button>

    <div
      v-if="isOpen"
      role="listbox"
      class="absolute z-50 mt-1.5 w-full min-w-[220px] rounded-xl border shadow-xl overflow-hidden"
      :class="dropdownSurfaceClass"
    >
      <div class="p-2 border-b" :class="profile.dividerClass">
        <input
          ref="searchInputRef"
          v-model="query"
          type="text"
          :placeholder="searchPlaceholder"
          class="w-full px-3 py-1.5 text-xs rounded-lg border outline-none"
          :class="searchInputClass"
          @keydown="handleKeydown"
        />
      </div>

      <div class="max-h-60 overflow-y-auto p-1">
        <button
          v-if="allowClear && !query.trim()"
          type="button"
          class="w-full text-left px-3 py-2 text-xs rounded-lg transition-colors cursor-pointer"
          :class="profile.mutedTextClass"
          @click="selectValue(emptyValue)"
        >
          {{ emptyLabel }}
        </button>

        <button
          v-for="(option, index) in filteredOptions"
          :key="String(option.id)"
          type="button"
          class="w-full flex items-center justify-between text-left px-3 py-2 text-xs sm:text-sm rounded-lg transition-colors cursor-pointer"
          :class="optionRowClass(option, index)"
          @click="selectValue(option.id)"
          @mouseenter="highlightIndex = index"
        >
          <span class="truncate">{{ option.name }}</span>
          <svg
            v-if="isSameValue(option.id, modelValue)"
            class="w-4 h-4 shrink-0"
            fill="none"
            stroke="currentColor"
            viewBox="0 0 24 24"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2.2"
              d="M5 13l4 4L19 7"
            />
          </svg>
        </button>

        <div
          v-if="filteredOptions.length === 0"
          class="px-3 py-4 text-center text-xs"
          :class="profile.mutedTextClass"
        >
          No matching items found
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import { useResolvedSectionTheme } from '~/composables/useResolvedSectionTheme';

export interface SearchableSelectOption {
  id: string | number;
  name: string;
}

const props = withDefaults(
  defineProps<{
    modelValue: string | number | null | undefined;
    options: SearchableSelectOption[];
    placeholder?: string;
    searchPlaceholder?: string;
    emptyLabel?: string;
    emptyValue?: string | number | null;
    allowClear?: boolean;
    disabled?: boolean;
    selectClass?: string;
    compact?: boolean;
    autoSelect?: boolean;
  }>(),
  {
    placeholder: 'Select option',
    searchPlaceholder: 'Search & press Enter...',
    emptyLabel: 'All / None',
    emptyValue: null,
    allowClear: true,
    disabled: false,
    selectClass: '',
    compact: false,
    autoSelect: true,
  },
);

const emit = defineEmits<{
  'update:modelValue': [value: string | number | null];
  change: [value: string | number | null];
}>();

const { profile } = useResolvedSectionTheme();

const rootRef = ref<HTMLElement | null>(null);
const searchInputRef = ref<HTMLInputElement | null>(null);
const isOpen = ref(false);
const query = ref('');
const highlightIndex = ref(0);

const defaultTriggerClass = computed(
  () =>
    `${profile.value.inputBgClass} ${profile.value.inputBorderClass} ${profile.value.radiusClass} ${profile.value.bodyTextClass}`,
);

const dropdownSurfaceClass = computed(() =>
  profile.value.isDark
    ? 'bg-slate-900 border-slate-700 text-slate-100'
    : 'bg-white border-slate-200 text-slate-800',
);

const searchInputClass = computed(() =>
  profile.value.isDark
    ? 'bg-slate-800 border-slate-700 text-slate-100 placeholder-slate-400'
    : 'bg-slate-50 border-slate-200 text-slate-800 placeholder-slate-400',
);

const isSameValue = (a: unknown, b: unknown): boolean => {
  if (a === null || a === undefined || a === '' || b === null || b === undefined || b === '') {
    return false;
  }
  return String(a) === String(b);
};

const selectedLabel = computed(() => {
  const found = props.options.find((opt) => isSameValue(opt.id, props.modelValue));
  return found?.name ?? '';
});

const filteredOptions = computed(() => {
  const needle = query.value.trim().toLowerCase();
  if (!needle) {
    return props.options;
  }
  const starts: SearchableSelectOption[] = [];
  const contains: SearchableSelectOption[] = [];
  for (const opt of props.options) {
    const lower = opt.name.toLowerCase();
    if (lower.startsWith(needle)) {
      starts.push(opt);
    } else if (lower.includes(needle)) {
      contains.push(opt);
    }
  }
  return [...starts, ...contains];
});

const optionRowClass = (option: SearchableSelectOption, index: number): string => {
  if (isSameValue(option.id, props.modelValue)) {
    return profile.value.isDark
      ? 'bg-sky-500/20 text-sky-300 font-semibold'
      : 'bg-blue-50 text-blue-700 font-semibold';
  }
  if (index === highlightIndex.value) {
    return profile.value.isDark ? 'bg-slate-800 text-white' : 'bg-slate-100 text-slate-900';
  }
  return profile.value.isDark ? 'text-slate-200 hover:bg-slate-800' : 'text-slate-700';
};

const openDropdown = async () => {
  if (props.disabled) return;
  isOpen.value = true;
  query.value = '';
  highlightIndex.value = 0;
  await nextTick();
  searchInputRef.value?.focus();
};

const toggleOpen = () => {
  if (isOpen.value) {
    isOpen.value = false;
  } else {
    void openDropdown();
  }
};

const selectValue = (value: string | number | null) => {
  emit('update:modelValue', value);
  emit('change', value);
  isOpen.value = false;
  query.value = '';
};

const clearSelection = () => {
  selectValue(props.emptyValue ?? null);
};

const handleKeydown = (e: KeyboardEvent) => {
  const list = filteredOptions.value;
  if (e.key === 'ArrowDown') {
    e.preventDefault();
    if (list.length > 0) {
      highlightIndex.value = (highlightIndex.value + 1) % list.length;
    }
  } else if (e.key === 'ArrowUp') {
    e.preventDefault();
    if (list.length > 0) {
      highlightIndex.value = (highlightIndex.value - 1 + list.length) % list.length;
    }
  } else if (e.key === 'Enter') {
    e.preventDefault();
    const target = list[highlightIndex.value];
    if (props.autoSelect && target) {
      selectValue(target.id);
    }
  } else if (e.key === 'Tab') {
    const target = list[highlightIndex.value];
    if (props.autoSelect && query.value.trim() !== '' && target) {
      selectValue(target.id);
    } else {
      isOpen.value = false;
    }
  } else if (e.key === 'Escape') {
    isOpen.value = false;
  }
};

const handleDocumentClick = (e: MouseEvent) => {
  if (rootRef.value && !rootRef.value.contains(e.target as Node)) {
    isOpen.value = false;
  }
};

onMounted(() => {
  document.addEventListener('click', handleDocumentClick);
});

onBeforeUnmount(() => {
  document.removeEventListener('click', handleDocumentClick);
});
</script>
