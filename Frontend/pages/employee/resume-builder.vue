<template>
  <NuxtLayout name="theme">
    <PortalWorkspaceShell>
      <div class="space-y-6">
        <div
          class="flex flex-wrap items-center justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200 shadow-xs"
        >
          <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Resume Builder</h1>
            <p class="text-sm text-slate-600">
              Craft multiple targeted ATS-ready resumes, inspect scores, and export PDF or DOCX.
            </p>
          </div>
          <NuxtLink
            to="/employee/dashboard"
            class="px-4 py-2 bg-white border border-slate-300 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-50"
          >
            ← Dashboard
          </NuxtLink>
        </div>

        <div
          v-if="!builderEnabled"
          class="bg-white rounded-2xl border border-slate-200 p-10 text-center space-y-3"
        >
          <h2 class="text-xl font-bold text-slate-900">Resume Builder Unavailable</h2>
          <p class="text-sm text-slate-600">
            This feature is not active on the current portal plan.
          </p>
        </div>

        <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-6">
          <!-- Left Sidebar: Saved Resumes & Create -->
          <div class="lg:col-span-4 space-y-5">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
              <h2 class="font-bold text-slate-900">My Resumes ({{ resumes.length }})</h2>
              <form @submit.prevent="createResume" class="space-y-2">
                <input
                  v-model="newTitle"
                  type="text"
                  required
                  placeholder="New resume title..."
                  class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm"
                />
                <select
                  v-model="newTemplateSlug"
                  class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm bg-white"
                >
                  <option v-for="t in templates" :key="t.slug" :value="t.slug">{{ t.name }}</option>
                </select>
                <button
                  type="submit"
                  :disabled="creating"
                  class="w-full py-2.5 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl text-sm cursor-pointer"
                >
                  {{ creating ? 'Creating...' : '+ Create From Profile' }}
                </button>
              </form>

              <div class="space-y-2 pt-2 border-t border-slate-100">
                <button
                  v-for="r in resumes"
                  :key="r.id"
                  type="button"
                  @click="selectResume(r.id)"
                  class="w-full text-left p-3 rounded-xl border transition cursor-pointer"
                  :class="
                    activeResume?.id === r.id
                      ? 'bg-primary-50 border-primary-300'
                      : 'bg-slate-50 border-slate-200 hover:bg-slate-100'
                  "
                >
                  <div class="font-semibold text-sm text-slate-900">{{ r.title }}</div>
                  <div class="text-xs text-slate-500 flex items-center justify-between mt-1">
                    <span>ATS {{ r.ats_score }}/100 • v{{ r.version_number }}</span>
                    <span class="capitalize">{{ r.template_slug.replace(/_/g, ' ') }}</span>
                  </div>
                </button>
              </div>
            </div>

            <!-- ATS Score & AI Suggestions -->
            <div
              v-if="activeResume"
              class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3"
            >
              <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase text-slate-500">ATS Compatibility</span>
                <span class="text-lg font-extrabold text-primary-600"
                  >{{ activeResume.ats_score }} / 100</span
                >
              </div>
              <div class="flex items-center justify-between text-xs text-slate-600">
                <span>Completeness</span>
                <strong>{{ activeResume.completeness_score }}%</strong>
              </div>
              <div
                v-if="activeResume.ai_suggestions && activeResume.ai_suggestions.length > 0"
                class="pt-2 border-t border-slate-100 space-y-1.5"
              >
                <p class="text-xs font-bold text-slate-700">Improvement Suggestions:</p>
                <ul class="space-y-1 text-xs text-slate-600">
                  <li v-for="(sug, idx) in activeResume.ai_suggestions" :key="idx">• {{ sug }}</li>
                </ul>
              </div>
            </div>
          </div>

          <!-- Right Panel: Editor & Live Export -->
          <div class="lg:col-span-8">
            <div
              v-if="statusMsg"
              class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium"
            >
              {{ statusMsg }}
            </div>

            <div
              v-if="!activeResume"
              class="bg-white rounded-2xl border border-slate-200 p-12 text-center space-y-2 shadow-xs"
            >
              <h2 class="text-lg font-bold text-slate-900">Select or create a resume to edit</h2>
              <p class="text-sm text-slate-500">
                Creating a resume automatically imports your Skills, Experience, Education, and
                Projects.
              </p>
            </div>

            <div
              v-else
              class="bg-white rounded-2xl border border-slate-200 p-6 space-y-6 shadow-xs"
            >
              <div
                class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4"
              >
                <div class="flex flex-wrap items-center gap-2">
                  <input
                    v-model="editForm.title"
                    type="text"
                    class="px-3 py-1.5 border border-slate-300 rounded-xl font-bold text-slate-900 text-sm"
                  />
                  <select
                    v-model="editForm.template_slug"
                    class="px-3 py-1.5 border border-slate-300 rounded-xl bg-white text-xs"
                  >
                    <option v-for="t in templates" :key="t.slug" :value="t.slug">
                      {{ t.name }}
                    </option>
                  </select>
                </div>
                <div class="flex flex-wrap gap-2">
                  <button
                    type="button"
                    @click="saveActiveResume"
                    :disabled="saving"
                    class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl text-xs cursor-pointer"
                  >
                    {{ saving ? 'Saving...' : `Save (v${activeResume.version_number})` }}
                  </button>
                  <button
                    v-if="can('resume_builder.export_pdf')"
                    type="button"
                    @click="downloadExport('pdf')"
                    class="px-3 py-2 bg-slate-900 text-white font-semibold rounded-xl text-xs cursor-pointer"
                  >
                    Export PDF
                  </button>
                  <button
                    v-if="can('resume_builder.export_docx')"
                    type="button"
                    @click="downloadExport('docx')"
                    class="px-3 py-2 border border-slate-300 text-slate-700 font-semibold rounded-xl text-xs hover:bg-slate-50 cursor-pointer"
                  >
                    Export DOCX
                  </button>
                </div>
              </div>

              <div class="space-y-4">
                <div>
                  <label class="block text-xs font-bold text-slate-600 mb-1"
                    >Professional Summary</label
                  >
                  <textarea
                    v-model="editForm.sections_data.summary"
                    rows="3"
                    class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm"
                  ></textarea>
                </div>

                <div>
                  <label class="block text-xs font-bold text-slate-600 mb-1"
                    >Skills (comma separated)</label
                  >
                  <input
                    v-model="skillsText"
                    type="text"
                    class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm"
                  />
                </div>

                <div>
                  <label class="block text-xs font-bold text-slate-600 mb-1"
                    >Section Visibility & Order</label
                  >
                  <div class="flex flex-wrap gap-2">
                    <div
                      v-for="(sec, idx) in editForm.layout_config.section_order"
                      :key="sec"
                      class="flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 text-xs text-slate-700"
                    >
                      <input
                        type="checkbox"
                        v-model="editForm.layout_config.visible_sections"
                        :value="sec"
                        class="rounded border-slate-300"
                      />
                      <span class="capitalize font-medium">{{
                        String(sec).replace(/_/g, ' ')
                      }}</span>
                      <button
                        type="button"
                        @click="moveSection(idx, -1)"
                        class="text-slate-500 hover:text-slate-900 cursor-pointer"
                      >
                        ↑
                      </button>
                      <button
                        type="button"
                        @click="moveSection(idx, 1)"
                        class="text-slate-500 hover:text-slate-900 cursor-pointer"
                      >
                        ↓
                      </button>
                    </div>
                  </div>
                </div>

                <div>
                  <label class="block text-xs font-bold text-slate-600 mb-1">Cover Letter</label>
                  <textarea
                    v-model="editForm.cover_letter_text"
                    rows="4"
                    placeholder="Optional tailored cover letter..."
                    class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm"
                  ></textarea>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </PortalWorkspaceShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import PortalWorkspaceShell from '~/components/website/PortalWorkspaceShell.vue';
import { usePermissions } from '~/composables/usePermissions';
import { getApiBaseUrl, getCurrentHostname, portalFetch } from '~/utils/api';

const { company } = useThemeConfig();
const { token } = useEmployeeAuth();
const { hasFeature, can } = usePermissions();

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
