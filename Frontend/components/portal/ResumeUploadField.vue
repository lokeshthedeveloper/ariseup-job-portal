<template>
  <div class="space-y-2">
    <div class="flex items-center justify-between gap-2">
      <label :for="inputId" class="block text-sm font-medium" :class="profile.bodyTextClass">
        Upload Resume <span v-if="required" class="text-rose-500">*</span>
      </label>
      <span class="text-[11px]" :class="profile.mutedTextClass">
        PDF, DOC, or DOCX (max {{ maxSizeMb }} MB)
      </span>
    </div>

    <div
      class="border-2 border-dashed p-4 transition"
      :class="[
        profile.dividerClass,
        profile.subPanelClass,
        isDragging ? 'ring-2 ring-primary-500/40' : '',
        validationError ? 'border-rose-500' : '',
      ]"
      @dragover.prevent="isDragging = true"
      @dragleave.prevent="isDragging = false"
      @drop.prevent="onFileDrop"
    >
      <div v-if="selectedFile" class="flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
          <p class="text-sm font-semibold truncate" :class="profile.headingClass">
            {{ selectedFile.name }}
          </p>
          <p class="text-xs" :class="profile.mutedTextClass">
            {{ formatSize(selectedFile.size) }}
            <span v-if="parsingStatus" class="ml-2 font-medium">
              &bull; Status: {{ parsingStatus }}
            </span>
          </p>
        </div>
        <div class="flex items-center gap-2">
          <label
            :for="inputId"
            class="inline-flex items-center px-3 py-1.5 text-xs select-none"
            :class="[
              profile.outlineBtnClass,
              uploading ? 'opacity-50 pointer-events-none' : 'cursor-pointer',
            ]"
          >
            Change
          </label>
          <button
            type="button"
            class="px-3 py-1.5 text-xs border border-rose-300 text-rose-600 rounded-md hover:bg-rose-50 cursor-pointer disabled:opacity-50"
            :disabled="uploading"
            @click="clearFile"
          >
            Remove
          </button>
        </div>
      </div>

      <div v-else class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="space-y-0.5">
          <p class="text-sm font-medium" :class="profile.headingClass">
            Choose a resume file to attach
          </p>
          <p class="text-xs" :class="profile.mutedTextClass">
            Accepted formats: PDF (.pdf), Word (.doc, .docx) &mdash; click or drag &amp; drop
          </p>
        </div>
        <label
          :for="inputId"
          class="inline-flex items-center justify-center px-4 py-2 text-xs shrink-0 select-none"
          :class="[
            profile.outlineBtnClass,
            uploading ? 'opacity-50 pointer-events-none' : 'cursor-pointer',
          ]"
        >
          Select Resume
        </label>
      </div>

      <input
        :id="inputId"
        ref="inputEl"
        type="file"
        accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
        class="sr-only"
        :disabled="uploading"
        @change="onFileChange"
      />

      <div v-if="uploading || uploadProgress > 0" class="mt-3 space-y-1">
        <div class="flex justify-between text-[11px]" :class="profile.mutedTextClass">
          <span>{{ uploading ? 'Uploading & queueing parser...' : 'Upload complete' }}</span>
          <span>{{ uploadProgress }}%</span>
        </div>
        <div class="h-2 w-full rounded-full overflow-hidden bg-slate-200 dark:bg-slate-800">
          <div
            class="h-full bg-primary-600 transition-all duration-200"
            :style="{ width: `${uploadProgress}%` }"
          />
        </div>
      </div>
    </div>

    <p v-if="validationError" class="text-xs font-medium text-rose-500">
      {{ validationError }}
    </p>
    <p v-if="parsingError" class="text-xs text-amber-600">Note: {{ parsingError }}</p>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, useId } from 'vue';
import { getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

const props = withDefaults(
  defineProps<{
    modelValue?: File | null;
    required?: boolean;
    maxSizeMb?: number;
    uploading?: boolean;
    uploadProgress?: number;
    parsingStatus?: string | null;
    parsingError?: string | null;
  }>(),
  {
    modelValue: null,
    required: false,
    maxSizeMb: 5,
    uploading: false,
    uploadProgress: 0,
    parsingStatus: null,
    parsingError: null,
  },
);

const emit = defineEmits<{
  'update:modelValue': [file: File | null];
  'validation-error': [message: string | null];
}>();

const { themeSlug } = useThemeConfig();
const profile = computed(() => getThemeProfile(normalizeThemeSlug(themeSlug.value)));

const inputId = `resume-upload-${useId()}`;
const inputEl = ref<HTMLInputElement | null>(null);
const validationError = ref<string | null>(null);
const isDragging = ref(false);
const selectedFile = computed(() => props.modelValue);

const allowedExts = ['pdf', 'doc', 'docx'];

const clearFile = () => {
  validationError.value = null;
  emit('validation-error', null);
  emit('update:modelValue', null);
  if (inputEl.value) {
    inputEl.value.value = '';
  }
};

const applyFile = (file: File | null, targetInput?: HTMLInputElement) => {
  if (!file) return;

  const ext = file.name.split('.').pop()?.toLowerCase() || '';
  if (!allowedExts.includes(ext)) {
    const msg = 'Unsupported file format. Only PDF, DOC, and DOCX files are allowed.';
    validationError.value = msg;
    emit('validation-error', msg);
    if (targetInput) targetInput.value = '';
    return;
  }

  const maxBytes = props.maxSizeMb * 1024 * 1024;
  if (file.size <= 0) {
    const msg = 'The selected file is empty.';
    validationError.value = msg;
    emit('validation-error', msg);
    if (targetInput) targetInput.value = '';
    return;
  }

  if (file.size > maxBytes) {
    const msg = `Resume exceeds the ${props.maxSizeMb} MB limit.`;
    validationError.value = msg;
    emit('validation-error', msg);
    if (targetInput) targetInput.value = '';
    return;
  }

  validationError.value = null;
  emit('validation-error', null);
  emit('update:modelValue', file);
};

const onFileChange = (event: Event) => {
  const target = event.target as HTMLInputElement;
  const file = target.files?.[0] || null;
  applyFile(file, target);
};

const onFileDrop = (event: DragEvent) => {
  isDragging.value = false;
  if (props.uploading) return;
  const file = event.dataTransfer?.files?.[0] || null;
  applyFile(file);
};

const formatSize = (bytes: number) => {
  if (bytes < 1024) return `${bytes} B`;
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
  return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
};
</script>
