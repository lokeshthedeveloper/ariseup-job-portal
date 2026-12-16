<template>
  <div class="space-y-4">
    <div
      class="flex flex-wrap items-center justify-between gap-2 p-3 border"
      :class="[profile.subPanelClass, profile.dividerClass]"
    >
      <div class="min-w-0">
        <p class="text-sm font-semibold truncate" :class="profile.headingClass">
          {{ filename || 'Candidate Resume Preview' }}
        </p>
        <p v-if="pageCount > 0" class="text-xs" :class="profile.mutedTextClass">
          Rendered {{ pageCount }} page{{ pageCount === 1 ? '' : 's' }} &bull; Zoom
          {{ Math.round(scale * 100) }}%
        </p>
      </div>

      <div v-if="!permissionDenied" class="flex flex-wrap items-center gap-2">
        <button
          type="button"
          class="px-2.5 py-1 text-xs cursor-pointer"
          :class="profile.outlineBtnClass"
          :disabled="loading || scale <= 0.6"
          @click="adjustZoom(-0.15)"
        >
          -
        </button>
        <button
          type="button"
          class="px-2.5 py-1 text-xs cursor-pointer"
          :class="profile.outlineBtnClass"
          :disabled="loading"
          @click="resetZoom"
        >
          Fit
        </button>
        <button
          type="button"
          class="px-2.5 py-1 text-xs cursor-pointer"
          :class="profile.outlineBtnClass"
          :disabled="loading || scale >= 2.2"
          @click="adjustZoom(0.15)"
        >
          +
        </button>
        <button
          v-if="canDownload && downloadUrl"
          type="button"
          class="px-3 py-1 text-xs cursor-pointer"
          :class="profile.primaryBtnClass"
          @click="handleDownload"
        >
          Download Resume
        </button>
      </div>
    </div>

    <div
      v-if="loading"
      class="p-10 text-center border"
      :class="[profile.subPanelClass, profile.dividerClass]"
    >
      <p class="text-sm font-medium" :class="profile.headingClass">
        Loading inline resume preview...
      </p>
      <p class="text-xs mt-1" :class="profile.mutedTextClass">
        Preparing secure private document pages.
      </p>
    </div>

    <div
      v-else-if="permissionDenied"
      class="p-8 text-center border space-y-3"
      :class="[profile.subPanelClass, profile.dividerClass]"
    >
      <p class="text-sm font-semibold" :class="profile.headingClass">
        {{ errorMessage || "You don't have permission to view this resume." }}
      </p>
      <button
        v-if="canRequestAccess"
        type="button"
        class="px-4 py-2 text-xs cursor-pointer"
        :class="profile.primaryBtnClass"
        @click="$emit('request-access')"
      >
        Request Resume Access
      </button>
    </div>

    <div
      v-else-if="errorMessage"
      class="p-6 text-center border text-rose-500 text-sm"
      :class="[profile.subPanelClass, profile.dividerClass]"
    >
      {{ errorMessage }}
    </div>

    <div
      v-show="!loading && !permissionDenied && !errorMessage"
      ref="pagesContainer"
      class="space-y-4 max-h-[75vh] overflow-y-auto p-4 border bg-slate-100 dark:bg-slate-900/60"
      :class="profile.dividerClass"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { portalBlobFetch } from '~/utils/api';
import { getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

interface Props {
  previewUrl: string;
  authToken?: string | null;
  downloadUrl?: string | null;
  canDownload?: boolean;
  canRequestAccess?: boolean;
  filename?: string;
}

const props = withDefaults(defineProps<Props>(), {
  authToken: null,
  downloadUrl: null,
  canDownload: false,
  canRequestAccess: false,
  filename: 'Resume Preview',
});

defineEmits<{
  (e: 'request-access'): void;
}>();

const { themeSlug } = useThemeConfig();
const profile = computed(() => getThemeProfile(normalizeThemeSlug(themeSlug.value)));

const loading = ref(false);
const permissionDenied = ref(false);
const errorMessage = ref<string | null>(null);
const pageCount = ref(0);
const scale = ref(1.1);
const pagesContainer = ref<HTMLElement | null>(null);

let cachedPdfBytes: ArrayBuffer | null = null;

const renderPdfPages = async () => {
  if (!import.meta.client || !cachedPdfBytes || !pagesContainer.value) return;

  const pdfjsLib = await import('pdfjs-dist');
  const workerSrcModule = await import('pdfjs-dist/build/pdf.worker.min.mjs?url');
  pdfjsLib.GlobalWorkerOptions.workerSrc = workerSrcModule.default;

  const loadingTask = pdfjsLib.getDocument({ data: cachedPdfBytes.slice(0) });
  const pdf = await loadingTask.promise;
  pageCount.value = pdf.numPages;

  pagesContainer.value.innerHTML = '';

  for (let p = 1; p <= pdf.numPages; p++) {
    const page = await pdf.getPage(p);
    const viewport = page.getViewport({ scale: scale.value });
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');
    if (!ctx) continue;

    canvas.height = viewport.height;
    canvas.width = viewport.width;
    canvas.className =
      'mx-auto block bg-white shadow-md rounded border border-slate-200 max-w-full h-auto';

    await page.render({ canvasContext: ctx, viewport, canvas }).promise;
    pagesContainer.value.appendChild(canvas);
  }
};

const loadPreview = async () => {
  if (!import.meta.client || !props.previewUrl) return;
  loading.value = true;
  permissionDenied.value = false;
  errorMessage.value = null;
  pageCount.value = 0;

  try {
    const response = await portalBlobFetch(props.previewUrl, props.authToken);
    if (response.status === 403) {
      let msg = "You don't have permission to view this resume.";
      try {
        const j = await response.json();
        if (j?.message) msg = j.message;
      } catch {
        // ignore JSON parse errors
      }
      permissionDenied.value = true;
      errorMessage.value = msg;
      return;
    }

    if (!response.ok) {
      errorMessage.value = 'Unable to load resume preview.';
      return;
    }

    cachedPdfBytes = await response.arrayBuffer();
    await nextTick();
    await renderPdfPages();
  } catch (err: any) {
    errorMessage.value = err?.message || 'Error loading resume preview.';
  } finally {
    loading.value = false;
  }
};

const adjustZoom = async (delta: number) => {
  scale.value = Math.max(0.6, Math.min(2.2, Number((scale.value + delta).toFixed(2))));
  await renderPdfPages();
};

const resetZoom = async () => {
  scale.value = 1.1;
  await renderPdfPages();
};

const handleDownload = async () => {
  if (!props.downloadUrl || !props.canDownload) return;
  const response = await portalBlobFetch(props.downloadUrl, props.authToken);
  if (!response.ok) return;
  const blob = await response.blob();
  const url = URL.createObjectURL(blob);
  const anchor = document.createElement('a');
  anchor.href = url;
  anchor.download = props.filename || 'resume.pdf';
  anchor.click();
  URL.revokeObjectURL(url);
};

onMounted(loadPreview);
watch(() => props.previewUrl, loadPreview);
</script>
