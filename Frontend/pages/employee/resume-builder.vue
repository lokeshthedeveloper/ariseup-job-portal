<template>
  <NuxtLayout name="theme">
    <PortalWorkspaceShell
      persona="employee"
      kicker="ATS Studio"
      title="Resume Builder"
      subtitle="Craft multiple targeted ATS-ready resumes, inspect scores, and export PDF or DOCX."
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

        <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-6">
          <!-- Left Sidebar: Saved Resumes & Create -->
          <div class="lg:col-span-4 space-y-5">
            <div class="p-5 space-y-4" :class="cardClass">
              <h2 class="text-base" :class="profile.headingClass">
                My Resumes ({{ resumes.length }})
              </h2>
              <form class="space-y-2.5" @submit.prevent="createResume">
                <input
                  v-model="newTitle"
                  type="text"
                  required
                  placeholder="New resume title..."
                  class="w-full px-3 py-2 text-sm"
                  :class="inputClass"
                />
                <select
                  v-model="newTemplateSlug"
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

              <div class="space-y-2 pt-3 border-t" :class="profile.dividerClass">
                <button
                  v-for="r in resumes"
                  :key="r.id"
                  type="button"
                  class="w-full text-left p-3 border transition cursor-pointer"
                  :class="activeResume?.id === r.id ? profile.tabActiveClass : subPanelClass"
                  @click="selectResume(r.id)"
                >
                  <div class="font-semibold text-sm">{{ r.title }}</div>
                  <div class="text-xs opacity-80 flex items-center justify-between mt-1">
                    <span>ATS {{ r.ats_score }}/100 &bull; v{{ r.version_number }}</span>
                    <span class="capitalize">{{ r.template_slug.replace(/_/g, ' ') }}</span>
                  </div>
                </button>
              </div>
            </div>

            <!-- ATS Score & AI Suggestions -->
            <div v-if="activeResume" class="p-5 space-y-3" :class="cardClass">
              <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase" :class="profile.mutedTextClass">
                  ATS Compatibility
                </span>
                <span
                  class="text-lg font-extrabold"
                  :class="profile.isDark ? 'text-primary-400' : 'text-primary-600'"
                >
                  {{ activeResume.ats_score }} / 100
                </span>
              </div>
              <div class="flex items-center justify-between text-xs" :class="profile.bodyTextClass">
                <span>Completeness</span>
                <strong>{{ activeResume.completeness_score }}%</strong>
              </div>
              <div
                v-if="activeResume.ai_suggestions && activeResume.ai_suggestions.length > 0"
                class="pt-2 border-t space-y-1.5"
                :class="profile.dividerClass"
              >
                <p class="text-xs font-bold" :class="profile.headingClass">
                  Improvement Suggestions:
                </p>
                <ul class="space-y-1 text-xs" :class="profile.mutedTextClass">
                  <li v-for="(sug, idx) in activeResume.ai_suggestions" :key="idx">
                    &bull; {{ sug }}
                  </li>
                </ul>
              </div>
            </div>
          </div>

          <!-- Right Panel: Editor & Live Export -->
          <div class="lg:col-span-8 space-y-4">
            <ThemeAlertBanner variant="success" :message="statusMsg" />

            <ThemeEmptyState
              v-if="!activeResume"
              icon="document"
              title="Select or create a resume to edit"
              description="Creating a resume automatically imports your Skills, Experience, Education, and Projects."
            />

            <div v-else class="p-6 space-y-6" :class="cardClass">
              <div
                class="flex flex-wrap items-center justify-between gap-3 border-b pb-4"
                :class="profile.dividerClass"
              >
                <div class="flex flex-wrap items-center gap-2">
                  <input
                    v-model="editForm.title"
                    type="text"
                    class="px-3 py-1.5 font-bold text-sm"
                    :class="inputClass"
                  />
                  <select
                    v-model="editForm.template_slug"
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
                    @click="saveActiveResume"
                  >
                    {{ saving ? 'Saving...' : `Save (v${activeResume.version_number})` }}
                  </button>
                  <button
                    v-if="can('resume_builder.export_pdf')"
                    type="button"
                    class="px-3 py-2 text-xs"
                    :class="profile.secondaryBtnClass"
                    @click="downloadExport('pdf')"
                  >
                    Export PDF
                  </button>
                  <button
                    v-if="can('resume_builder.export_docx')"
                    type="button"
                    class="px-3 py-2 text-xs"
                    :class="outlineBtnClass"
                    @click="downloadExport('docx')"
                  >
                    Export DOCX
                  </button>
                </div>
              </div>

              <div class="space-y-4">
                <div>
                  <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass">
                    Professional Summary
                  </label>
                  <textarea
                    v-model="editForm.sections_data.summary"
                    rows="3"
                    class="w-full px-3 py-2 text-sm"
                    :class="textareaClass"
                  />
                </div>

                <div>
                  <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass">
                    Skills (comma separated)
                  </label>
                  <input
                    v-model="skillsText"
                    type="text"
                    class="w-full px-3 py-2 text-sm"
                    :class="inputClass"
                  />
                </div>

                <div>
                  <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass">
                    Section Visibility &amp; Order
                  </label>
                  <div class="flex flex-wrap gap-2">
                    <div
                      v-for="(sec, idx) in editForm.layout_config.section_order"
                      :key="sec"
                      class="flex items-center gap-1.5 px-2.5 py-1 text-xs"
                      :class="subPanelClass"
                    >
                      <input
                        v-model="editForm.layout_config.visible_sections"
                        type="checkbox"
                        :value="sec"
                        :class="profile.checkboxClass"
                      />
                      <span class="capitalize font-medium">{{
                        String(sec).replace(/_/g, ' ')
                      }}</span>
                      <button
                        type="button"
                        class="opacity-70 hover:opacity-100 cursor-pointer"
                        @click="moveSection(idx, -1)"
                      >
                        &uarr;
                      </button>
                      <button
                        type="button"
                        class="opacity-70 hover:opacity-100 cursor-pointer"
                        @click="moveSection(idx, 1)"
                      >
                        &darr;
                      </button>
                    </div>
                  </div>
                </div>

                <div>
                  <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass">
                    Cover Letter
                  </label>
                  <textarea
                    v-model="editForm.cover_letter_text"
                    rows="4"
                    placeholder="Optional tailored cover letter..."
                    class="w-full px-3 py-2 text-sm"
                    :class="textareaClass"
                  />
                </div>
              </div>
            </div>
          </div>
        </div>
      </template>
    </PortalWorkspaceShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import ThemeAlertBanner from '~/components/ui/ThemeAlertBanner.vue';
import PortalWorkspaceShell from '~/components/website/PortalWorkspaceShell.vue';
import ThemeEmptyState from '~/components/website/shared/ThemeEmptyState.vue';
import { usePermissions } from '~/composables/usePermissions';
import { getApiBaseUrl, getCurrentHostname, portalFetch } from '~/utils/api';
import { getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

const { company, themeSlug } = useThemeConfig();
const { token } = useEmployeeAuth();
const { hasFeature, can } = usePermissions();
const uiProfile = computed(() => getThemeProfile(normalizeThemeSlug(themeSlug.value)));

definePageMeta({
  layout: false,
  middleware: ['employee-auth'],
});

const builderEnabled = computed(() => hasFeature('resume_builder'));
const templates = ref<Array<Record<string, any>>>([]);
const resumes = ref<Array<Record<string, any>>>([]);
const activeResume = ref<Record<string, any> | null>(null);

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

const skillsText = computed({
  get: () => (editForm.sections_data.skills || []).join(', '),
  set: (val: string) => {
    editForm.sections_data.skills = val
      .split(',')
      .map((s) => s.trim())
      .filter(Boolean);
  },
});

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
  if (res?.data) hydrateEditor(res.data);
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

const downloadExport = async (format: 'pdf' | 'docx') => {
  if (!activeResume.value || !token.value) return;
  const baseUrl = getApiBaseUrl().replace(/\/$/, '');
  const resp = await fetch(
    `${baseUrl}/api/employee/resumes/${activeResume.value.id}/export/${format}`,
    {
      headers: {
        Authorization: `Bearer ${token.value}`,
        'X-Portal-Hostname': getCurrentHostname(),
      },
    },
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

onMounted(loadAll);

useHead({
  title: computed(() => `Resume Builder - ${company.value?.name || 'Job Portal'}`),
});
</script>
