<template>
  <div v-if="panel === 'library'" class="p-5 space-y-4" :class="cardClass">
    <!-- 1. LIBRARY PANEL: Create & Switch Saved Resumes -->
    <div class="flex items-center justify-between gap-2">
      <h2 class="text-base" :class="themeProfile.headingClass">
        My Resumes ({{ resumes.length }})
      </h2>
      <span class="text-[11px] font-semibold" :class="themeProfile.mutedTextClass">Versions</span>
    </div>

    <form class="space-y-2.5" @submit.prevent="$emit('create')">
      <input
        v-model="internalNewTitle"
        type="text"
        required
        placeholder="New resume title..."
        class="w-full px-3 py-2 text-sm"
        :class="inputClass"
      />
      <select
        v-model="internalNewTemplateSlug"
        class="w-full px-3 py-2 text-sm"
        :class="selectClass"
      >
        <option v-for="t in templates" :key="t.slug" :value="t.slug">{{ t.name }}</option>
      </select>
      <button
        type="submit"
        :disabled="creating"
        class="w-full py-2.5 text-sm"
        :class="primaryBtnClass"
      >
        {{ creating ? 'Creating...' : '+ Create From Profile' }}
      </button>
    </form>

    <div class="space-y-2 pt-3 border-t" :class="themeProfile.dividerClass">
      <button
        v-for="r in resumes"
        :key="r.id"
        type="button"
        class="w-full text-left p-3 border transition cursor-pointer"
        :class="activeResume?.id === r.id ? themeProfile.tabActiveClass : subPanelClass"
        @click="$emit('select', r.id)"
      >
        <div class="font-semibold text-sm truncate">{{ r.title }}</div>
        <div class="text-xs opacity-80 flex items-center justify-between mt-1">
          <span>ATS {{ r.ats_score }}/100 &bull; v{{ r.version_number }}</span>
          <span class="capitalize">{{ String(r.template_slug || '').replace(/_/g, ' ') }}</span>
        </div>
      </button>
    </div>
  </div>

  <div v-else-if="panel === 'ats' && activeResume" class="p-5 space-y-4" :class="cardClass">
    <!-- 2. ATS SCORE & SUGGESTIONS PANEL -->
    <div class="flex items-center justify-between">
      <div>
        <span
          class="block text-[10px] font-bold uppercase tracking-wider"
          :class="themeProfile.mutedTextClass"
        >
          ATS Diagnostics
        </span>
        <h3 class="text-sm font-bold" :class="themeProfile.headingClass">Compatibility Score</h3>
      </div>
      <span
        class="text-xl font-extrabold"
        :class="themeProfile.isDark ? 'text-emerald-400' : 'text-primary-600'"
      >
        {{ activeResume.ats_score }}/100
      </span>
    </div>

    <div
      class="h-2.5 w-full rounded-full overflow-hidden"
      :class="themeProfile.isDark ? 'bg-slate-800' : 'bg-slate-100'"
    >
      <div
        class="h-full rounded-full bg-emerald-500 transition-all duration-500"
        :style="{ width: `${Math.min(100, Number(activeResume.ats_score || 0))}%` }"
      />
    </div>

    <div class="flex items-center justify-between text-xs" :class="themeProfile.bodyTextClass">
      <span>Section Completeness</span>
      <strong>{{ activeResume.completeness_score }}%</strong>
    </div>

    <div
      v-if="activeResume.ai_suggestions && activeResume.ai_suggestions.length > 0"
      class="pt-3 border-t space-y-2"
      :class="themeProfile.dividerClass"
    >
      <p class="text-xs font-bold uppercase tracking-wider" :class="themeProfile.headingClass">
        Actionable Suggestions
      </p>
      <ul class="space-y-1.5 text-xs" :class="themeProfile.mutedTextClass">
        <li v-for="(sug, idx) in activeResume.ai_suggestions" :key="idx" class="flex gap-1.5">
          <span class="text-primary-600 font-bold">&rsaquo;</span>
          <span>{{ sug }}</span>
        </li>
      </ul>
    </div>
  </div>

  <div v-else-if="panel === 'editor' && activeResume" class="p-6 space-y-5" :class="cardClass">
    <!-- 3. CORE EDITOR PANEL -->
    <div
      class="flex flex-wrap items-center justify-between gap-3 border-b pb-4"
      :class="themeProfile.dividerClass"
    >
      <div class="flex flex-wrap items-center gap-2 flex-1 min-w-[220px]">
        <input
          v-model="internalEditForm.title"
          type="text"
          class="px-3 py-1.5 font-bold text-sm flex-1 min-w-[160px]"
          :class="inputClass"
        />
        <select
          v-model="internalEditForm.template_slug"
          class="px-3 py-1.5 text-xs"
          :class="selectClass"
        >
          <option v-for="t in templates" :key="t.slug" :value="t.slug">
            {{ t.name }}
          </option>
        </select>
      </div>
      <div class="flex flex-wrap gap-2">
        <button
          type="button"
          :disabled="saving"
          class="px-4 py-2 text-xs"
          :class="primaryBtnClass"
          @click="$emit('save')"
        >
          {{ saving ? 'Saving...' : `Save (v${activeResume.version_number})` }}
        </button>
        <button
          v-if="canExportPdf"
          type="button"
          class="px-3 py-2 text-xs"
          :class="themeProfile.secondaryBtnClass"
          @click="$emit('export', 'pdf')"
        >
          Export PDF
        </button>
        <button
          v-if="canExportDocx"
          type="button"
          class="px-3 py-2 text-xs"
          :class="outlineBtnClass"
          @click="$emit('export', 'docx')"
        >
          Export DOCX
        </button>
      </div>
    </div>

    <div class="space-y-4">
      <div>
        <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass">
          Professional Summary
        </label>
        <textarea
          v-model="internalEditForm.sections_data.summary"
          rows="3"
          class="w-full px-3 py-2 text-sm"
          :class="textareaClass"
        />
      </div>

      <div>
        <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass">
          Skills (comma separated)
        </label>
        <input
          v-model="internalSkillsText"
          type="text"
          class="w-full px-3 py-2 text-sm"
          :class="inputClass"
        />
      </div>

      <div>
        <label class="block text-xs font-bold mb-1.5" :class="themeProfile.bodyTextClass">
          Section Visibility &amp; Order
        </label>
        <div
          :class="
            layoutListVariant === 'table'
              ? 'border divide-y ' + themeProfile.dividerClass
              : 'flex flex-wrap gap-2'
          "
        >
          <div
            v-for="(sec, idx) in internalEditForm.layout_config.section_order"
            :key="sec"
            :class="
              layoutListVariant === 'table'
                ? 'flex items-center justify-between px-3 py-2 text-xs'
                : 'flex items-center gap-1.5 px-2.5 py-1 text-xs ' + subPanelClass
            "
          >
            <label class="flex items-center gap-2 cursor-pointer">
              <input
                v-model="internalEditForm.layout_config.visible_sections"
                type="checkbox"
                :value="sec"
                :class="themeProfile.checkboxClass"
              />
              <span class="capitalize font-medium">{{ String(sec).replace(/_/g, ' ') }}</span>
            </label>
            <div class="flex items-center gap-1">
              <button
                type="button"
                class="px-1.5 opacity-70 hover:opacity-100 cursor-pointer"
                @click="$emit('move-section', idx, -1)"
              >
                &uarr;
              </button>
              <button
                type="button"
                class="px-1.5 opacity-70 hover:opacity-100 cursor-pointer"
                @click="$emit('move-section', idx, 1)"
              >
                &darr;
              </button>
            </div>
          </div>
        </div>
      </div>

      <div>
        <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass">
          Cover Letter
        </label>
        <textarea
          v-model="internalEditForm.cover_letter_text"
          rows="4"
          placeholder="Optional tailored cover letter..."
          class="w-full px-3 py-2 text-sm"
          :class="textareaClass"
        />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import type { ThemeVisualProfile } from '~/utils/themeTokens';

const props = withDefaults(
  defineProps<{
    panel: 'library' | 'ats' | 'editor';
    themeProfile: ThemeVisualProfile;
    cardClass: string;
    subPanelClass: string;
    inputClass: string;
    selectClass: string;
    textareaClass: string;
    primaryBtnClass: string;
    outlineBtnClass: string;
    templates?: Array<Record<string, any>>;
    resumes?: Array<Record<string, any>>;
    activeResume: Record<string, any> | null;
    newTitle?: string;
    newTemplateSlug?: string;
    editForm?: Record<string, any>;
    creating?: boolean;
    saving?: boolean;
    canExportPdf?: boolean;
    canExportDocx?: boolean;
    layoutListVariant?: 'chips' | 'table';
  }>(),
  {
    templates: () => [],
    resumes: () => [],
    newTitle: '',
    newTemplateSlug: 'professional',
    editForm: () => ({}),
    creating: false,
    saving: false,
    canExportPdf: false,
    canExportDocx: false,
    layoutListVariant: 'chips',
  },
);

const emit = defineEmits<{
  'update:newTitle': [val: string];
  'update:newTemplateSlug': [val: string];
  create: [];
  select: [id: number];
  save: [];
  'move-section': [idx: number, delta: number];
  'update-skills': [skills: string[]];
  export: [fmt: 'pdf' | 'docx'];
}>();

const internalNewTitle = computed({
  get: () => props.newTitle,
  set: (v: string) => emit('update:newTitle', v),
});

const internalNewTemplateSlug = computed({
  get: () => props.newTemplateSlug,
  set: (v: string) => emit('update:newTemplateSlug', v),
});

const internalEditForm = computed(() => props.editForm);

const internalSkillsText = computed({
  get: () => (props.editForm?.sections_data?.skills || []).join(', '),
  set: (val: string) => {
    emit(
      'update-skills',
      val
        .split(',')
        .map((s) => s.trim())
        .filter(Boolean),
    );
  },
});
</script>
