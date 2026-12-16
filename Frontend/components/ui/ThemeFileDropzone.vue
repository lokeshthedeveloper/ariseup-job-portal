<template>
  <div class="space-y-3">
    <div class="flex items-center justify-between gap-2">
      <h3 v-if="label" class="text-sm font-bold" :class="profile.headingClass">{{ label }}</h3>
      <span v-if="maxSizeHint" class="text-[11px]" :class="profile.mutedTextClass">
        {{ maxSizeHint }}
      </span>
    </div>

    <label
      :for="inputId"
      class="block p-6 text-center cursor-pointer select-none"
      :class="[
        profile.dropzoneClass,
        isDragging ? 'ring-2 ring-primary-500/40 scale-[1.01]' : '',
        uploading ? 'opacity-70 pointer-events-none' : '',
      ]"
      @dragover.prevent="isDragging = true"
      @dragleave.prevent="isDragging = false"
      @drop.prevent="handleDrop"
    >
      <input
        :id="inputId"
        ref="fileInputRef"
        type="file"
        :accept="accept"
        class="sr-only"
        :disabled="uploading"
        @change="handleInputChange"
      />

      <div class="flex flex-col items-center justify-center gap-2.5">
        <div
          v-if="previewImageUrl"
          class="w-16 h-16 rounded-2xl overflow-hidden border p-1 bg-white"
          :class="profile.dividerClass"
        >
          <img
            :src="previewImageUrl"
            :alt="label || 'Preview'"
            class="w-full h-full object-contain"
          />
        </div>
        <div
          v-else
          class="w-11 h-11 flex items-center justify-center"
          :class="[profile.badgeClass]"
        >
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"
            />
          </svg>
        </div>

        <div class="space-y-0.5">
          <p class="text-xs sm:text-sm font-semibold" :class="profile.headingClass">
            {{ uploading ? uploadingLabel : actionLabel }}
          </p>
          <p v-if="subtitle" class="text-[11px]" :class="profile.mutedTextClass">{{ subtitle }}</p>
        </div>

        <span class="inline-flex px-3.5 py-1.5 text-xs mt-0.5" :class="profile.outlineBtnClass">
          {{ uploading ? 'Uploading...' : browseLabel }}
        </span>
      </div>
    </label>

    <!-- Active / Uploaded File Card -->
    <div v-if="uploading || currentFileName" class="p-3.5 space-y-2" :class="profile.subPanelClass">
      <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 min-w-0">
          <span
            class="px-2 py-1 text-[10px] font-bold uppercase shrink-0"
            :class="profile.codeChipClass"
          >
            {{ fileExtBadge }}
          </span>
          <div class="min-w-0">
            <p class="text-xs font-bold truncate" :class="profile.headingClass">
              {{
                uploading
                  ? pendingFileName || currentFileName || 'Uploading file...'
                  : currentFileName
              }}
            </p>
            <p class="text-[11px]" :class="profile.mutedTextClass">
              {{
                uploading ? `${displayProgress}% uploading...` : fileMetaText || 'Uploaded & ready'
              }}
            </p>
          </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
          <a
            v-if="!uploading && currentFileUrl"
            :href="currentFileUrl"
            target="_blank"
            rel="noopener noreferrer"
            class="text-xs font-semibold hover:underline"
            :class="profile.isDark ? 'text-primary-400' : 'text-primary-600'"
          >
            View
          </a>
          <span
            v-if="!uploading && currentFileName"
            class="w-5 h-5 rounded-full flex items-center justify-center bg-emerald-500 text-white"
            title="Uploaded"
          >
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="3"
                d="M5 13l4 4L19 7"
              />
            </svg>
          </span>
        </div>
      </div>

      <div
        class="h-1.5 w-full overflow-hidden rounded-full"
        :class="profile.isDark ? 'bg-slate-800' : 'bg-slate-200'"
      >
        <div
          class="h-full transition-all duration-300 rounded-full"
          :class="uploading ? 'bg-primary-500 animate-pulse' : 'bg-emerald-500'"
          :style="{ width: `${uploading ? displayProgress : 100}%` }"
        />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, useId } from 'vue';
import { getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

interface Props {
  label?: string;
  subtitle?: string;
  accept?: string;
  maxSizeHint?: string;
  actionLabel?: string;
  browseLabel?: string;
  uploadingLabel?: string;
  uploading?: boolean;
  progress?: number;
  currentFileName?: string | null;
  currentFileUrl?: string | null;
  previewImageUrl?: string | null;
  fileMetaText?: string | null;
  themeSlug?: string | null;
}

const props = withDefaults(defineProps<Props>(), {
  label: '',
  subtitle: '',
  accept: '*',
  maxSizeHint: '',
  actionLabel: 'Click to upload or drag & drop',
  browseLabel: 'Choose File',
  uploadingLabel: 'Processing file...',
  uploading: false,
  progress: 65,
  currentFileName: null,
  currentFileUrl: null,
  previewImageUrl: null,
  fileMetaText: null,
  themeSlug: null,
});

const emit = defineEmits<{
  (e: 'select', file: File): void;
}>();

const { themeSlug: activeThemeSlug } = useThemeConfig();
const profile = computed(() =>
  getThemeProfile(normalizeThemeSlug(props.themeSlug || activeThemeSlug.value)),
);

const inputId = `dropzone-file-${useId()}`;
const fileInputRef = ref<HTMLInputElement | null>(null);
const isDragging = ref(false);
const pendingFileName = ref<string | null>(null);

const emitSelected = (file?: File | null) => {
  if (!file) return;
  pendingFileName.value = file.name;
  emit('select', file);
};

const handleInputChange = (event: Event) => {
  const input = event.target as HTMLInputElement;
  emitSelected(input.files?.[0]);
  input.value = '';
};

const handleDrop = (event: DragEvent) => {
  isDragging.value = false;
  emitSelected(event.dataTransfer?.files?.[0]);
};

const displayProgress = computed(() => Math.min(100, Math.max(10, props.progress)));

const fileExtBadge = computed(() => {
  const name = pendingFileName.value || props.currentFileName || 'FILE';
  const ext = name.split('.').pop();
  return ext && ext.length <= 5 ? ext.toUpperCase() : 'FILE';
});
</script>
