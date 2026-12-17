<template>
  <NuxtLayout name="theme">
    <component
      :is="dashboardLayout"
      :company="employee?.company || company"
      :employee="employee"
      kicker="ATS Studio"
      page-title="Resume Builder"
      page-subtitle="Craft multiple targeted ATS-ready resumes, inspect scores, and export PDF or DOCX."
    >
      <template #header-actions>
        <NuxtLink
          to="/employee/dashboard"
          class="px-4 py-2 text-sm"
          :class="uiProfile.outlineBtnClass"
        >
          &larr; Dashboard
        </NuxtLink>
      </template>

      <template
        #default="{
          profile,
          cardClass,
          inputClass,
          selectClass,
          textareaClass,
          primaryBtnClass,
          outlineBtnClass,
          subPanelClass,
        }"
      >
        <ThemeEmptyState
          v-if="!builderEnabled"
          icon="document"
          title="Resume Builder Unavailable"
          description="This feature is not active on the current portal plan."
          action-label="Back to Dashboard"
          action-to="/employee/dashboard"
        />

        <div v-else class="space-y-6">
          <ThemeAlertBanner variant="success" :message="statusMsg" />

          <!-- =================================================================
               CONCEPT 1: MODERN — 3-Pane Toolbelt (Left Versions | Center Editor | Right Live Paper & ATS)
               ================================================================= -->
          <template v-if="uiProfile.slug === 'modern'">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
              <div class="lg:col-span-3">
                <ResumeEditorPanels
                  v-model:new-title="newTitle"
                  v-model:new-template-slug="newTemplateSlug"
                  panel="library"
                  :theme-profile="profile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :textarea-class="textareaClass"
                  :primary-btn-class="primaryBtnClass"
                  :outline-btn-class="outlineBtnClass"
                  :templates="templates"
                  :resumes="resumes"
                  :active-resume="activeResume"
                  :creating="creating"
                  @create="createResume"
                  @select="selectResume"
                />
              </div>

              <div class="lg:col-span-5">
                <ThemeEmptyState
                  v-if="!activeResume"
                  icon="document"
                  title="Select or create a resume"
                  description="Auto-populates skills, experience, education, and projects from your profile."
                />
                <ResumeEditorPanels
                  v-else
                  panel="editor"
                  :theme-profile="profile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :textarea-class="textareaClass"
                  :primary-btn-class="primaryBtnClass"
                  :outline-btn-class="outlineBtnClass"
                  :templates="templates"
                  :active-resume="activeResume"
                  :edit-form="editForm"
                  :saving="saving"
                  :can-export-pdf="can('resume_builder.export_pdf')"
                  :can-export-docx="can('resume_builder.export_docx')"
                  @save="saveActiveResume"
                  @move-section="moveSection"
                  @update-skills="updateSkillsList"
                  @export="downloadExport"
                />
              </div>

              <div class="lg:col-span-4 space-y-5 lg:sticky lg:top-28">
                <ResumeEditorPanels
                  panel="ats"
                  :theme-profile="profile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :textarea-class="textareaClass"
                  :primary-btn-class="primaryBtnClass"
                  :outline-btn-class="outlineBtnClass"
                  :active-resume="activeResume"
                />
                <ResumePaperPreview
                  v-if="activeResume"
                  :theme-slug="uiProfile.slug"
                  :title="editForm.title"
                  :template-slug="editForm.template_slug"
                  :employee="employee"
                  :section-order="editForm.layout_config.section_order"
                  :visible-sections="editForm.layout_config.visible_sections"
                  :sections-data="editForm.sections_data"
                  :cover-letter-text="editForm.cover_letter_text"
                />
              </div>
            </div>
          </template>

          <!-- =================================================================
               CONCEPT 2: CREATIVE — Visual Template Gallery + Pill Focus Tabs
               ================================================================= -->
          <template v-else-if="uiProfile.slug === 'creative'">
            <div class="p-4 sm:p-5 space-y-3" :class="cardClass">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <h2
                  class="text-xs font-extrabold uppercase tracking-wider"
                  :class="profile.headingClass"
                >
                  1. Pick Visual Template Style &amp; Workspace Focus
                </h2>
                <div class="flex flex-wrap gap-2">
                  <button
                    v-for="tab in ['editor', 'preview', 'library']"
                    :key="tab"
                    type="button"
                    class="px-4 py-1.5 text-xs font-bold capitalize rounded-full cursor-pointer transition"
                    :class="creativeStage === tab ? primaryBtnClass : outlineBtnClass"
                    @click="creativeStage = tab"
                  >
                    {{
                      tab === 'library'
                        ? `Saved (${resumes.length})`
                        : tab === 'preview'
                          ? 'Live Sheet'
                          : 'Studio Editor'
                    }}
                  </button>
                </div>
              </div>
              <div class="flex flex-wrap gap-2.5">
                <button
                  v-for="tpl in templates"
                  :key="tpl.slug"
                  type="button"
                  class="px-4 py-2 text-xs font-bold rounded-2xl border-2 transition cursor-pointer"
                  :class="
                    (activeResume ? editForm.template_slug : newTemplateSlug) === tpl.slug
                      ? 'border-primary-600 bg-primary-50 text-primary-800'
                      : 'border-slate-200 bg-white text-slate-700 hover:border-primary-300'
                  "
                  @click="pickCreativeTemplate(tpl.slug)"
                >
                  {{ tpl.name }}
                </button>
              </div>
            </div>

            <div v-if="creativeStage === 'library'" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
              <div class="lg:col-span-6">
                <ResumeEditorPanels
                  v-model:new-title="newTitle"
                  v-model:new-template-slug="newTemplateSlug"
                  panel="library"
                  :theme-profile="profile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :textarea-class="textareaClass"
                  :primary-btn-class="primaryBtnClass"
                  :outline-btn-class="outlineBtnClass"
                  :templates="templates"
                  :resumes="resumes"
                  :active-resume="activeResume"
                  :creating="creating"
                  @create="createResume"
                  @select="selectResume"
                />
              </div>
              <div class="lg:col-span-6">
                <ResumeEditorPanels
                  panel="ats"
                  :theme-profile="profile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :textarea-class="textareaClass"
                  :primary-btn-class="primaryBtnClass"
                  :outline-btn-class="outlineBtnClass"
                  :active-resume="activeResume"
                />
              </div>
            </div>

            <div v-else-if="creativeStage === 'preview' && activeResume" class="max-w-4xl mx-auto">
              <ResumePaperPreview
                :theme-slug="uiProfile.slug"
                :title="editForm.title"
                :template-slug="editForm.template_slug"
                :employee="employee"
                :section-order="editForm.layout_config.section_order"
                :visible-sections="editForm.layout_config.visible_sections"
                :sections-data="editForm.sections_data"
                :cover-letter-text="editForm.cover_letter_text"
              />
            </div>

            <div v-else class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
              <div class="xl:col-span-7">
                <ThemeEmptyState
                  v-if="!activeResume"
                  icon="document"
                  title="Create your first stylized resume"
                  description="Switch to Saved to pick or create a resume."
                  action-label="Open Resume Library"
                  @action="creativeStage = 'library'"
                />
                <ResumeEditorPanels
                  v-else
                  panel="editor"
                  :theme-profile="profile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :textarea-class="textareaClass"
                  :primary-btn-class="primaryBtnClass"
                  :outline-btn-class="outlineBtnClass"
                  :templates="templates"
                  :active-resume="activeResume"
                  :edit-form="editForm"
                  :saving="saving"
                  :can-export-pdf="can('resume_builder.export_pdf')"
                  :can-export-docx="can('resume_builder.export_docx')"
                  @save="saveActiveResume"
                  @move-section="moveSection"
                  @update-skills="updateSkillsList"
                  @export="downloadExport"
                />
              </div>
              <div class="xl:col-span-5 space-y-5">
                <ResumeEditorPanels
                  panel="ats"
                  :theme-profile="profile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :textarea-class="textareaClass"
                  :primary-btn-class="primaryBtnClass"
                  :outline-btn-class="outlineBtnClass"
                  :active-resume="activeResume"
                />
                <ResumePaperPreview
                  v-if="activeResume"
                  :theme-slug="uiProfile.slug"
                  :title="editForm.title"
                  :template-slug="editForm.template_slug"
                  :employee="employee"
                  :section-order="editForm.layout_config.section_order"
                  :visible-sections="editForm.layout_config.visible_sections"
                  :sections-data="editForm.sections_data"
                  :cover-letter-text="editForm.cover_letter_text"
                />
              </div>
            </div>
          </template>

          <!-- =================================================================
               CONCEPT 3: CORPORATE & CLASSIC — Top Horizontal Editions Strip + Tabular / Editorial 50/50 Split
               ================================================================= -->
          <template v-else-if="['corporate-theme', 'classic'].includes(uiProfile.slug)">
            <div
              class="p-4 sm:p-5 flex flex-wrap items-center justify-between gap-4"
              :class="cardClass"
            >
              <div class="flex flex-wrap items-center gap-2">
                <span
                  class="text-xs font-bold uppercase tracking-wider"
                  :class="profile.mutedTextClass"
                >
                  Editions:
                </span>
                <button
                  v-for="r in resumes"
                  :key="r.id"
                  type="button"
                  class="px-3 py-1.5 text-xs border cursor-pointer"
                  :class="activeResume?.id === r.id ? profile.tabActiveClass : subPanelClass"
                  @click="selectResume(r.id)"
                >
                  {{ r.title }} (ATS {{ r.ats_score }}%)
                </button>
              </div>
              <form class="flex flex-wrap gap-2" @submit.prevent="createResume">
                <input
                  v-model="newTitle"
                  type="text"
                  required
                  placeholder="New edition title..."
                  class="px-3 py-1.5 text-xs w-44"
                  :class="inputClass"
                />
                <select
                  v-model="newTemplateSlug"
                  class="px-2.5 py-1.5 text-xs"
                  :class="selectClass"
                >
                  <option v-for="t in templates" :key="t.slug" :value="t.slug">{{ t.name }}</option>
                </select>
                <button
                  type="submit"
                  :disabled="creating"
                  class="px-3.5 py-1.5 text-xs"
                  :class="primaryBtnClass"
                >
                  + Create Edition
                </button>
              </form>
            </div>

            <ThemeEmptyState
              v-if="!activeResume"
              icon="document"
              title="No active resume edition"
              description="Create an edition above to begin authoring and inspecting typeset output."
            />

            <div v-else class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
              <div class="xl:col-span-6 space-y-5">
                <ResumeEditorPanels
                  panel="editor"
                  :layout-list-variant="uiProfile.slug === 'corporate-theme' ? 'table' : 'chips'"
                  :theme-profile="profile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :textarea-class="textareaClass"
                  :primary-btn-class="primaryBtnClass"
                  :outline-btn-class="outlineBtnClass"
                  :templates="templates"
                  :active-resume="activeResume"
                  :edit-form="editForm"
                  :saving="saving"
                  :can-export-pdf="can('resume_builder.export_pdf')"
                  :can-export-docx="can('resume_builder.export_docx')"
                  @save="saveActiveResume"
                  @move-section="moveSection"
                  @update-skills="updateSkillsList"
                  @export="downloadExport"
                />
                <ResumeEditorPanels
                  panel="ats"
                  :theme-profile="profile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :textarea-class="textareaClass"
                  :primary-btn-class="primaryBtnClass"
                  :outline-btn-class="outlineBtnClass"
                  :active-resume="activeResume"
                />
              </div>

              <div class="xl:col-span-6 lg:sticky lg:top-28">
                <ResumePaperPreview
                  :theme-slug="uiProfile.slug"
                  :title="editForm.title"
                  :template-slug="editForm.template_slug"
                  :employee="employee"
                  :section-order="editForm.layout_config.section_order"
                  :visible-sections="editForm.layout_config.visible_sections"
                  :sections-data="editForm.sections_data"
                  :cover-letter-text="editForm.cover_letter_text"
                />
              </div>
            </div>
          </template>

          <!-- =================================================================
               CONCEPT 4: DARK, BOLD, LIGHT, PROFESSIONAL, DEFAULT
               - Dark / Bold / Light / Professional render Live Paper Preview RIGHT beside Editor
               ================================================================= -->
          <template v-else>
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
              <!-- Left Dock: Resume Library & ATS Diagnostics -->
              <div class="xl:col-span-4 space-y-5">
                <ResumeEditorPanels
                  v-model:new-title="newTitle"
                  v-model:new-template-slug="newTemplateSlug"
                  panel="library"
                  :theme-profile="profile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :textarea-class="textareaClass"
                  :primary-btn-class="primaryBtnClass"
                  :outline-btn-class="outlineBtnClass"
                  :templates="templates"
                  :resumes="resumes"
                  :active-resume="activeResume"
                  :creating="creating"
                  @create="createResume"
                  @select="selectResume"
                />
                <ResumeEditorPanels
                  panel="ats"
                  :theme-profile="profile"
                  :card-class="cardClass"
                  :sub-panel-class="subPanelClass"
                  :input-class="inputClass"
                  :select-class="selectClass"
                  :textarea-class="textareaClass"
                  :primary-btn-class="primaryBtnClass"
                  :outline-btn-class="outlineBtnClass"
                  :active-resume="activeResume"
                />
              </div>

              <!-- Right Workspace: Editor + Side-by-Side or Toggleable Live Paper Preview -->
              <div class="xl:col-span-8 space-y-5">
                <ThemeEmptyState
                  v-if="!activeResume"
                  icon="document"
                  title="Select or create a resume to edit"
                  description="Creating a resume automatically imports your Skills, Experience, Education, and Projects."
                />
                <template v-else>
                  <div class="flex items-center justify-between gap-2">
                    <div class="flex gap-2">
                      <button
                        type="button"
                        class="px-4 py-1.5 text-xs font-bold cursor-pointer"
                        :class="!showPaperSplit ? primaryBtnClass : outlineBtnClass"
                        @click="showPaperSplit = false"
                      >
                        Full-Width Editor
                      </button>
                      <button
                        type="button"
                        class="px-4 py-1.5 text-xs font-bold cursor-pointer"
                        :class="showPaperSplit ? primaryBtnClass : outlineBtnClass"
                        @click="showPaperSplit = true"
                      >
                        Live Paper Preview
                      </button>
                    </div>
                  </div>

                  <div
                    :class="
                      showPaperSplit
                        ? 'grid grid-cols-1 lg:grid-cols-12 gap-5 items-start'
                        : 'space-y-5'
                    "
                  >
                    <div :class="showPaperSplit ? 'lg:col-span-6' : ''">
                      <ResumeEditorPanels
                        panel="editor"
                        :theme-profile="profile"
                        :card-class="cardClass"
                        :sub-panel-class="subPanelClass"
                        :input-class="inputClass"
                        :select-class="selectClass"
                        :textarea-class="textareaClass"
                        :primary-btn-class="primaryBtnClass"
                        :outline-btn-class="outlineBtnClass"
                        :templates="templates"
                        :active-resume="activeResume"
                        :edit-form="editForm"
                        :saving="saving"
                        :can-export-pdf="can('resume_builder.export_pdf')"
                        :can-export-docx="can('resume_builder.export_docx')"
                        @save="saveActiveResume"
                        @move-section="moveSection"
                        @update-skills="updateSkillsList"
                        @export="downloadExport"
                      />
                    </div>
                    <div :class="showPaperSplit ? 'lg:col-span-6' : ''">
                      <ResumePaperPreview
                        :theme-slug="uiProfile.slug"
                        :title="editForm.title"
                        :template-slug="editForm.template_slug"
                        :employee="employee"
                        :section-order="editForm.layout_config.section_order"
                        :visible-sections="editForm.layout_config.visible_sections"
                        :sections-data="editForm.sections_data"
                        :cover-letter-text="editForm.cover_letter_text"
                      />
                    </div>
                  </div>
                </template>
              </div>
            </div>
          </template>
        </div>
      </template>
    </component>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import ResumePaperPreview from '~/components/portal/ResumePaperPreview.vue';
import ResumeEditorPanels from '~/components/portal/resume/ResumeEditorPanels.vue';
import ThemeAlertBanner from '~/components/ui/ThemeAlertBanner.vue';
import ThemeEmptyState from '~/components/website/shared/ThemeEmptyState.vue';
import { usePermissions } from '~/composables/usePermissions';
import { portalBlobFetch, portalFetch } from '~/utils/api';

const { company, resolveThemeComponent } = useThemeConfig();
const { token, employee, fetchEmployee } = useEmployeeAuth();
const { hasFeature, can } = usePermissions();
const { profile: uiProfile } = useResolvedSectionTheme('employee-dashboard');
const dashboardLayout = computed(() => resolveThemeComponent('employee-dashboard'));

definePageMeta({
  layout: false,
  middleware: ['employee-auth'],
});

const builderEnabled = computed(() => hasFeature('resume_builder'));
const templates = ref<Array<Record<string, any>>>([]);
const resumes = ref<Array<Record<string, any>>>([]);
const activeResume = ref<Record<string, any> | null>(null);

const creativeStage = ref<'editor' | 'preview' | 'library'>('editor');
const showPaperSplit = ref(uiProfile.value.slug !== 'default-theme');

const newTitle = ref('My Targeted Resume');
const newTemplateSlug = ref('professional');
const creating = ref(false);
const saving = ref(false);
const statusMsg = ref<string | null>(null);

const editForm = reactive({
  title: '',
  template_slug: 'professional',
  cover_letter_text: '',
  layout_config: {
    section_order: ['summary', 'experience', 'skills', 'education', 'projects', 'languages'],
    visible_sections: ['summary', 'experience', 'skills', 'education', 'projects', 'languages'],
  },
  sections_data: {
    summary: '',
    skills: [] as string[],
    experience: [] as any[],
    education: [] as any[],
    projects: [] as any[],
  },
});

const pickCreativeTemplate = (slug: string) => {
  if (activeResume.value) {
    editForm.template_slug = slug;
  } else {
    newTemplateSlug.value = slug;
  }
};

const hydrateEditor = (r: Record<string, any>) => {
  activeResume.value = r;
  editForm.title = r.title || '';
  editForm.template_slug = r.template_slug || 'professional';
  editForm.cover_letter_text = r.cover_letter_text || '';
  editForm.layout_config = {
    section_order: r.layout_config?.section_order || [
      'summary',
      'experience',
      'skills',
      'education',
      'projects',
      'languages',
    ],
    visible_sections: r.layout_config?.visible_sections || [
      'summary',
      'experience',
      'skills',
      'education',
      'projects',
      'languages',
    ],
  };
  editForm.sections_data = {
    summary: r.sections_data?.summary || '',
    skills: Array.isArray(r.sections_data?.skills) ? [...r.sections_data.skills] : [],
    experience: Array.isArray(r.sections_data?.experience) ? r.sections_data.experience : [],
    education: Array.isArray(r.sections_data?.education) ? r.sections_data.education : [],
    projects: Array.isArray(r.sections_data?.projects) ? r.sections_data.projects : [],
  };
};

const loadAll = async () => {
  if (!builderEnabled.value) return;
  const [tplRes, resRes] = await Promise.all([
    portalFetch<any>('/api/employee/resume-templates', { token: token.value }),
    portalFetch<any>('/api/employee/resumes', { token: token.value }),
  ]);
  templates.value = tplRes?.data || [];
  resumes.value = resRes?.data || [];
  if (resumes.value.length > 0 && !activeResume.value) {
    hydrateEditor(resumes.value[0]);
  }
};

const selectResume = async (id: number) => {
  const res = await portalFetch<any>(`/api/employee/resumes/${id}`, { token: token.value });
  if (res?.data) {
    hydrateEditor(res.data);
    creativeStage.value = 'editor';
  }
};

const createResume = async () => {
  creating.value = true;
  statusMsg.value = null;
  try {
    const res = await portalFetch<any>('/api/employee/resumes', {
      method: 'POST',
      token: token.value,
      body: { title: newTitle.value, template_slug: newTemplateSlug.value },
    });
    if (res?.data) {
      hydrateEditor(res.data);
      await loadAll();
      statusMsg.value = 'Resume created and scored.';
      creativeStage.value = 'editor';
    }
  } finally {
    creating.value = false;
  }
};

const saveActiveResume = async () => {
  if (!activeResume.value) return;
  saving.value = true;
  statusMsg.value = null;
  try {
    const res = await portalFetch<any>(`/api/employee/resumes/${activeResume.value.id}`, {
      method: 'PUT',
      token: token.value,
      body: { ...editForm },
    });
    if (res?.data) {
      hydrateEditor(res.data);
      await loadAll();
      statusMsg.value = res.message || 'Resume saved.';
    }
  } finally {
    saving.value = false;
  }
};

const moveSection = (index: number, delta: number) => {
  const arr = [...editForm.layout_config.section_order];
  const next = index + delta;
  if (next < 0 || next >= arr.length) return;
  const item = arr.splice(index, 1)[0];
  arr.splice(next, 0, item);
  editForm.layout_config.section_order = arr;
};

const updateSkillsList = (skills: string[]) => {
  editForm.sections_data.skills = skills;
};

const downloadExport = async (format: 'pdf' | 'docx') => {
  if (!activeResume.value || !token.value) return;
  const resp = await portalBlobFetch(
    `/api/employee/resumes/${activeResume.value.id}/export/${format}`,
    token.value,
  );
  if (!resp.ok) return;
  const blob = await resp.blob();
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = `${(activeResume.value.title || 'resume').toLowerCase().replace(/[^a-z0-9]+/g, '-')}.${format}`;
  document.body.appendChild(a);
  a.click();
  a.remove();
  URL.revokeObjectURL(url);
};

onMounted(() => {
  if (!employee.value) {
    fetchEmployee().catch(() => {});
  }
  loadAll();
});

useHead({
  title: computed(() => `Resume Builder - ${company.value?.name || 'Job Portal'}`),
});
</script>
