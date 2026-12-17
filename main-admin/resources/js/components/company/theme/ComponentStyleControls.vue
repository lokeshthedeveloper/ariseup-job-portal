<template>
  <div class="space-y-4">
    <!-- 1. Section Image & Visual Placement (only on image-capable sections) -->
    <div
      v-if="schema.has_section_image || mediaControls.length > 0"
      class="pt-3 border-t border-slate-100 space-y-3"
    >
      <span
        class="block font-extrabold uppercase tracking-wider"
        :class="compact ? 'text-[11px] text-slate-400' : 'text-xs text-slate-700'"
      >
        Media, Image &amp; Backdrop
      </span>

      <div
        v-if="schema.has_section_image && sectionImageUploadUrl"
        class="rounded-xl border border-slate-200 bg-slate-50/90 p-3 space-y-2.5"
      >
        <div class="flex items-start justify-between gap-3">
          <div class="min-w-0">
            <p class="text-xs font-bold text-slate-800 truncate">
              {{ schema.section_image_label || 'Section Image' }}
            </p>
            <p v-if="schema.section_image_hint" class="text-[11px] text-slate-500 mt-0.5">
              {{ schema.section_image_hint }}
            </p>
          </div>
          <button
            v-if="settings.section_image && canEdit"
            type="button"
            class="border border-rose-200 bg-white text-rose-600 hover:bg-rose-50 px-2 py-1 rounded-lg text-[11px] font-semibold shrink-0 cursor-pointer"
            @click="emit('clear-image')"
          >
            Remove
          </button>
        </div>

        <div class="flex items-center gap-3">
          <div
            class="w-20 h-14 rounded-lg border border-slate-200 bg-white overflow-hidden shrink-0 flex items-center justify-center"
          >
            <img
              v-if="settings.section_image"
              :src="settings.section_image"
              alt="Section preview"
              class="w-full h-full object-cover"
            />
            <span v-else class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider">
              None
            </span>
          </div>

          <div class="flex-1 min-w-0 space-y-1.5">
            <input
              type="file"
              accept="image/png,image/jpeg,image/webp,image/gif"
              :disabled="!canEdit || uploadingImage"
              class="block w-full text-[11px] text-slate-600 file:mr-2.5 file:py-1 file:px-2.5 file:rounded-lg file:border file:border-slate-200 file:text-[11px] file:font-semibold file:bg-white file:text-slate-700 hover:file:bg-slate-100 cursor-pointer disabled:opacity-50"
              @change="emit('upload-image', $event)"
            />
            <p v-if="uploadingImage" class="text-[11px] font-semibold text-indigo-600">
              Uploading image...
            </p>
          </div>
        </div>
      </div>

      <div
        v-if="mediaControls.length > 0"
        class="grid gap-3"
        :class="compact ? 'grid-cols-1' : 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3'"
      >
        <div
          v-for="ctrl in mediaControls"
          :key="ctrl.key"
          :class="
            compact ? 'space-y-1' : 'bg-slate-50/90 p-3 rounded-xl border border-slate-200/80'
          "
        >
          <label class="block text-xs font-bold text-slate-700 mb-1">
            {{ ctrl.label }}
          </label>
          <select
            :value="settings[ctrl.key] ?? ctrl.default"
            :disabled="!canEdit"
            class="w-full px-2.5 py-1.5 text-xs font-medium bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
            @change="emit('update-setting', ctrl.key, $event.target.value)"
          >
            <option v-for="opt in ctrl.options" :key="String(opt.value)" :value="opt.value">
              {{ opt.label }}
            </option>
          </select>
        </div>
      </div>
    </div>

    <!-- 2. Typography Controls -->
    <div v-if="typographyControls.length > 0" class="pt-3 border-t border-slate-100 space-y-2.5">
      <span
        class="block font-extrabold uppercase tracking-wider"
        :class="compact ? 'text-[11px] text-slate-400' : 'text-xs text-slate-700'"
      >
        Typography &amp; Font Size
      </span>

      <div
        class="grid gap-2.5"
        :class="compact ? 'grid-cols-2' : 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3'"
      >
        <div
          v-for="ctrl in typographyControls"
          :key="ctrl.key"
          :class="[
            ctrl.key === 'font_family' && compact ? 'col-span-2' : '',
            compact ? 'space-y-1' : 'bg-slate-50/90 p-3 rounded-xl border border-slate-200/80',
          ]"
        >
          <label class="block text-xs font-bold text-slate-700 mb-1">
            {{ ctrl.label }}
          </label>
          <select
            :value="settings[ctrl.key] ?? ctrl.default"
            :disabled="!canEdit"
            class="w-full px-2.5 py-1.5 text-xs font-medium bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
            @change="emit('update-setting', ctrl.key, $event.target.value)"
          >
            <option v-for="opt in ctrl.options" :key="String(opt.value)" :value="opt.value">
              {{ opt.label }}
            </option>
          </select>
        </div>
      </div>
    </div>

    <!-- 3. Section Frame Borders & Corner Radius -->
    <div
      v-if="borderControls.length > 0 || borderColorField"
      class="pt-3 border-t border-slate-100 space-y-2.5"
    >
      <span
        class="block font-extrabold uppercase tracking-wider"
        :class="compact ? 'text-[11px] text-slate-400' : 'text-xs text-slate-700'"
      >
        Section Border &amp; Corner Radius
      </span>

      <div
        class="grid gap-2.5"
        :class="compact ? 'grid-cols-2' : 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3'"
      >
        <div
          v-for="ctrl in borderControls"
          :key="ctrl.key"
          :class="
            compact ? 'space-y-1' : 'bg-slate-50/90 p-3 rounded-xl border border-slate-200/80'
          "
        >
          <label class="block text-xs font-bold text-slate-700 mb-1">
            {{ ctrl.label }}
          </label>
          <select
            :value="settings[ctrl.key] ?? ctrl.default"
            :disabled="!canEdit"
            class="w-full px-2.5 py-1.5 text-xs font-medium bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
            @change="emit('update-setting', ctrl.key, $event.target.value)"
          >
            <option v-for="opt in ctrl.options" :key="String(opt.value)" :value="opt.value">
              {{ opt.label }}
            </option>
          </select>
        </div>

        <div
          v-if="borderColorField"
          class="bg-slate-50 border border-slate-200 rounded-lg p-2.5 space-y-1.5"
        >
          <div class="flex items-center justify-between gap-1">
            <label class="text-xs font-bold text-slate-700 truncate">
              {{ borderColorField.label }}
            </label>
            <button
              v-if="settings[borderColorField.key] && canEdit"
              type="button"
              class="border-0 bg-transparent text-[10px] font-semibold text-rose-600 hover:underline cursor-pointer p-0"
              @click="emit('update-setting', borderColorField.key, '')"
            >
              Clear
            </button>
          </div>
          <div class="flex items-center gap-1.5">
            <input
              :value="settings[borderColorField.key] || ''"
              type="text"
              placeholder="Auto"
              :disabled="!canEdit"
              class="w-full min-w-0 px-2 py-1 text-xs font-mono text-slate-900 bg-white border border-slate-300 rounded"
              @input="emit('update-setting', borderColorField.key, $event.target.value)"
            />
            <div class="relative w-7 h-7 rounded border border-slate-300 shrink-0 overflow-hidden">
              <input
                type="color"
                :disabled="!canEdit"
                :value="
                  getColorPickerValue(settings[borderColorField.key], borderColorField.fallback)
                "
                class="absolute -top-2 -left-2 w-11 h-11 cursor-pointer border-0 p-0"
                @input="emit('update-setting', borderColorField.key, $event.target.value)"
              />
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- 4. Inner Card Styles & Layout (Hero Card, Feature Cards, Auth Cards, etc.) -->
    <div
      v-if="cardControls.length > 0 || cardColorFields.length > 0"
      class="pt-3 border-t border-slate-100 space-y-2.5"
    >
      <span
        class="block font-extrabold uppercase tracking-wider"
        :class="compact ? 'text-[11px] text-indigo-600' : 'text-xs text-indigo-700'"
      >
        Inner Card Styles &amp; Layout
      </span>

      <div
        v-if="cardControls.length > 0"
        class="grid gap-2.5"
        :class="compact ? 'grid-cols-2' : 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3'"
      >
        <div
          v-for="ctrl in cardControls"
          :key="ctrl.key"
          :class="[
            (ctrl.key === 'card_layout' || ctrl.key === 'card_width') && compact
              ? 'col-span-2'
              : '',
            compact ? 'space-y-1' : 'bg-indigo-50/40 p-3 rounded-xl border border-indigo-100',
          ]"
        >
          <label class="block text-xs font-bold text-slate-700 mb-1">
            {{ ctrl.label }}
          </label>
          <select
            :value="settings[ctrl.key] ?? ctrl.default"
            :disabled="!canEdit"
            class="w-full px-2.5 py-1.5 text-xs font-medium bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
            @change="emit('update-setting', ctrl.key, $event.target.value)"
          >
            <option v-for="opt in ctrl.options" :key="String(opt.value)" :value="opt.value">
              {{ opt.label }}
            </option>
          </select>
        </div>
      </div>

      <div
        v-if="cardColorFields.length > 0"
        class="grid gap-2.5"
        :class="compact ? 'grid-cols-2' : 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3'"
      >
        <div
          v-for="cf in cardColorFields"
          :key="cf.key"
          class="bg-indigo-50/40 border border-indigo-100 rounded-lg p-2.5 space-y-1.5"
        >
          <div class="flex items-center justify-between gap-1">
            <label class="text-xs font-bold text-slate-700 truncate">
              {{ cf.label }}
            </label>
            <button
              v-if="settings[cf.key] && canEdit"
              type="button"
              class="border-0 bg-transparent text-[10px] font-semibold text-rose-600 hover:underline cursor-pointer p-0"
              @click="emit('update-setting', cf.key, '')"
            >
              Clear
            </button>
          </div>
          <div class="flex items-center gap-1.5">
            <input
              :value="settings[cf.key] || ''"
              type="text"
              placeholder="Auto"
              :disabled="!canEdit"
              class="w-full min-w-0 px-2 py-1 text-xs font-mono text-slate-900 bg-white border border-slate-300 rounded"
              @input="emit('update-setting', cf.key, $event.target.value)"
            />
            <div class="relative w-7 h-7 rounded border border-slate-300 shrink-0 overflow-hidden">
              <input
                type="color"
                :disabled="!canEdit"
                :value="getColorPickerValue(settings[cf.key], cf.fallback)"
                class="absolute -top-2 -left-2 w-11 h-11 cursor-pointer border-0 p-0"
                @input="emit('update-setting', cf.key, $event.target.value)"
              />
            </div>
          </div>
          <button
            v-if="cf.key === 'card_bg_color' && canEdit"
            type="button"
            class="w-full text-[10px] font-semibold py-0.5 rounded border transition cursor-pointer"
            :class="
              String(settings[cf.key] || '')
                .trim()
                .toLowerCase() === 'transparent'
                ? 'bg-indigo-600 text-white border-indigo-600'
                : 'bg-white text-indigo-700 border-indigo-200 hover:bg-indigo-50'
            "
            @click="
              emit(
                'update-setting',
                cf.key,
                String(settings[cf.key] || '')
                  .trim()
                  .toLowerCase() === 'transparent'
                  ? ''
                  : 'transparent',
              )
            "
          >
            Transparent Card
          </button>
        </div>
      </div>
    </div>

    <!-- 5. Layout, Width & Spacing -->
    <div v-if="layoutControls.length > 0" class="pt-3 border-t border-slate-100 space-y-2.5">
      <span
        class="block font-extrabold uppercase tracking-wider"
        :class="compact ? 'text-[11px] text-slate-400' : 'text-xs text-slate-700'"
      >
        Layout, Width &amp; Sizing
      </span>

      <div
        class="grid gap-2.5"
        :class="compact ? 'grid-cols-1' : 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3'"
      >
        <div
          v-for="ctrl in layoutControls"
          :key="ctrl.key"
          :class="
            compact ? 'space-y-1' : 'bg-slate-50/90 p-3 rounded-xl border border-slate-200/80'
          "
        >
          <label class="block text-xs font-bold text-slate-700 mb-1">
            {{ ctrl.label }}
          </label>
          <select
            :value="settings[ctrl.key] ?? ctrl.default"
            :disabled="!canEdit"
            class="w-full px-2.5 py-1.5 text-xs font-medium bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
            @change="emit('update-setting', ctrl.key, $event.target.value)"
          >
            <option v-for="opt in ctrl.options" :key="String(opt.value)" :value="opt.value">
              {{ opt.label }}
            </option>
          </select>
        </div>
      </div>
    </div>

    <!-- 6. Background & Text Colors (Blank = Theme Auto) -->
    <div v-if="paletteColorFields.length > 0" class="pt-3 border-t border-slate-100 space-y-2.5">
      <span
        class="block font-extrabold uppercase tracking-wider"
        :class="compact ? 'text-[11px] text-slate-400' : 'text-xs text-slate-700'"
      >
        Background &amp; Text Colors (Blank = Theme Auto)
      </span>

      <div
        class="grid gap-2.5"
        :class="
          compact ? 'grid-cols-2' : 'grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3'
        "
      >
        <div
          v-for="colorField in paletteColorFields"
          :key="colorField.key"
          class="bg-slate-50 border border-slate-200 rounded-lg p-2.5 space-y-1.5"
        >
          <div class="flex items-center justify-between gap-1">
            <label class="text-xs font-bold text-slate-700 truncate">
              {{ colorField.label }}
            </label>
            <div class="flex items-center gap-1.5">
              <button
                v-if="
                  component.slug === 'header' &&
                  colorField.key === 'bg_color' &&
                  canEdit &&
                  !compact
                "
                type="button"
                class="text-[11px] font-semibold px-1.5 py-0.5 rounded border transition cursor-pointer"
                :class="
                  isHeaderTransparent
                    ? 'bg-indigo-600 text-white border-indigo-600'
                    : 'bg-white text-indigo-700 border-indigo-200 hover:bg-indigo-50'
                "
                @click="toggleTransparentBg"
              >
                Transparent
              </button>
              <button
                v-if="settings[colorField.key] && canEdit"
                type="button"
                class="border-0 bg-transparent text-[10px] font-semibold text-rose-600 hover:underline cursor-pointer p-0"
                @click="emit('update-setting', colorField.key, '')"
              >
                Clear
              </button>
            </div>
          </div>

          <div class="flex items-center gap-1.5">
            <input
              :value="settings[colorField.key] || ''"
              type="text"
              placeholder="Auto"
              :disabled="!canEdit"
              class="w-full min-w-0 px-2 py-1 text-xs font-mono text-slate-900 bg-white border border-slate-300 rounded"
              @input="emit('update-setting', colorField.key, $event.target.value)"
            />
            <div class="relative w-7 h-7 rounded border border-slate-300 shrink-0 overflow-hidden">
              <input
                type="color"
                :disabled="!canEdit"
                :value="getColorPickerValue(settings[colorField.key], colorField.fallback)"
                class="absolute -top-2 -left-2 w-11 h-11 cursor-pointer border-0 p-0"
                @input="emit('update-setting', colorField.key, $event.target.value)"
              />
            </div>
          </div>

          <button
            v-if="
              component.slug === 'header' && colorField.key === 'bg_color' && canEdit && compact
            "
            type="button"
            class="w-full text-[10px] font-semibold py-0.5 rounded border transition cursor-pointer"
            :class="
              isHeaderTransparent
                ? 'bg-indigo-600 text-white border-indigo-600'
                : 'bg-white text-indigo-700 border-indigo-200 hover:bg-indigo-50'
            "
            @click="toggleTransparentBg"
          >
            Transparent (Hero Overlay)
          </button>

          <p
            v-if="
              component.slug === 'header' && colorField.key === 'bg_color' && isHeaderTransparent
            "
            class="text-[10px] font-medium text-indigo-700"
          >
            Inherits hero background surface seamlessly.
          </p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { getComponentSchema } from './themeSchemaConfig';

const props = defineProps({
  component: { type: Object, required: true },
  settings: { type: Object, required: true },
  controls: { type: Array, default: () => [] },
  colorFields: { type: Array, default: () => [] },
  getColorPickerValue: { type: Function, required: true },
  canEdit: { type: Boolean, default: true },
  sectionImageUploadUrl: { type: String, default: '' },
  uploadingImage: { type: Boolean, default: false },
  compact: { type: Boolean, default: false },
});

const emit = defineEmits(['update-setting', 'upload-image', 'clear-image']);

const schema = computed(() => getComponentSchema(props.component.slug));

const selectControls = computed(() =>
  props.controls.filter((ctrl) => !ctrl.type || ctrl.type === 'select'),
);

const mediaControls = computed(() =>
  selectControls.value.filter(
    (ctrl) =>
      ctrl.group === 'media' ||
      ctrl.key === 'media_position' ||
      ctrl.key === 'banner_pattern' ||
      ctrl.key === 'section_image_size',
  ),
);

const typographyControls = computed(() =>
  selectControls.value.filter((ctrl) => ctrl.group === 'typography' || ctrl.key === 'font_size'),
);

const borderControls = computed(() =>
  selectControls.value.filter((ctrl) => ctrl.group === 'border'),
);

const cardControls = computed(() =>
  selectControls.value.filter((ctrl) => ctrl.group === 'card' || ctrl.key === 'card_style'),
);

const mediaKeys = computed(() => new Set(mediaControls.value.map((c) => c.key)));
const typoKeys = computed(() => new Set(typographyControls.value.map((c) => c.key)));
const borderKeys = computed(() => new Set(borderControls.value.map((c) => c.key)));
const cardKeys = computed(() => new Set(cardControls.value.map((c) => c.key)));

const layoutControls = computed(() =>
  selectControls.value.filter(
    (ctrl) =>
      !mediaKeys.value.has(ctrl.key) &&
      !typoKeys.value.has(ctrl.key) &&
      !borderKeys.value.has(ctrl.key) &&
      !cardKeys.value.has(ctrl.key),
  ),
);

const borderColorField = computed(
  () => props.colorFields.find((f) => f.key === 'border_color') || null,
);

const cardColorFields = computed(() =>
  props.colorFields.filter((f) => f.key === 'card_bg_color' || f.key === 'card_border_color'),
);

const paletteColorFields = computed(() =>
  props.colorFields.filter(
    (f) => f.key !== 'border_color' && f.key !== 'card_bg_color' && f.key !== 'card_border_color',
  ),
);

const isHeaderTransparent = computed(
  () =>
    String(props.settings?.bg_color || '')
      .trim()
      .toLowerCase() === 'transparent',
);

const toggleTransparentBg = () => {
  emit('update-setting', 'bg_color', isHeaderTransparent.value ? '' : 'transparent');
};
</script>
