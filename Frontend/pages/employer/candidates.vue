<template>
  <NuxtLayout name="theme">
    <EmployerDashboardShell
      page-title="Applicant Tracking System (ATS)"
      page-subtitle="Review candidates on your job postings, manage pipeline stages, interviews, and offers."
    >
      <template
        #default="{ profile, cardClass, inputClass, selectClass, textareaClass, buttonClass }"
      >
        <div class="flex flex-wrap items-center justify-between gap-3">
          <ThemeTabs
            v-model="viewTabModel"
            :items="[
              { key: 'ats', label: 'ATS Pipeline', badge: applications.length },
              { key: 'shared', label: 'Shared Talent Pool' },
            ]"
            @update:model-value="onTabSwitch"
          />
        </div>

        <ThemeAlertBanner variant="success" :message="statusMsg" />
        <ThemeAlertBanner variant="error" :message="errorMsg" />

        <!-- Shared Talent Pool View -->
        <div v-if="viewTab === 'shared'" class="space-y-4">
          <div class="p-4 flex flex-wrap gap-2" :class="cardClass">
            <input
              v-model="sharedKeyword"
              type="text"
              placeholder="Search skills or headline across partner network..."
              class="flex-1 min-w-[200px] px-3 py-2 text-sm"
              :class="inputClass"
            />
            <button
              type="button"
              class="px-4 py-2 text-sm"
              :class="buttonClass"
              @click="loadSharedCandidates"
            >
              Search Pool
            </button>
          </div>
          <ThemeAlertBanner variant="warning" :message="sharedPoolError" />
          <ThemeEmptyState
            v-if="!sharedPoolError && sharedCandidates.length === 0"
            icon="users"
            title="No matching partner candidates"
            description="No consented partner candidates match your search query yet."
          />
          <div v-else-if="!sharedPoolError" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div
              v-for="cand in sharedCandidates"
              :key="cand.company_employee_id"
              class="p-5 space-y-3"
              :class="[cardClass, profile.cardHoverClass]"
            >
              <div class="flex justify-between items-start gap-2">
                <div>
                  <h3 class="text-base" :class="profile.headingClass">{{ cand.display_name }}</h3>
                  <p class="text-xs" :class="profile.mutedTextClass">
                    {{ cand.headline || 'Verified Candidate' }} &bull;
                    {{ cand.total_experience_years ?? 0 }} yrs
                  </p>
                  <p class="text-[11px] mt-0.5" :class="profile.mutedTextClass">
                    Network: {{ cand.source_company_name }} &bull;
                    {{ cand.city || 'Flexible Location' }}
                  </p>
                </div>
                <ThemeStatusBadge
                  :label="cand.pii_unlocked ? 'Contact Unlocked' : 'PII Masked'"
                  :tone="cand.pii_unlocked ? 'success' : 'neutral'"
                />
              </div>
              <div v-if="cand.skills?.length" class="flex flex-wrap gap-1.5 pt-1">
                <span
                  v-for="sk in cand.skills.slice(0, 6)"
                  :key="sk"
                  class="px-2 py-0.5 text-[11px]"
                  :class="profile.badgeClass"
                >
                  {{ sk }}
                </span>
              </div>
              <div v-if="cand.pii_unlocked" :class="profile.bannerSuccessClass">
                Email: <strong>{{ cand.email }}</strong> &bull; Phone:
                <strong>{{ cand.phone || 'N/A' }}</strong>
              </div>
              <div v-else class="pt-1">
                <button
                  v-if="cand.request_status !== 'pending'"
                  type="button"
                  class="px-3.5 py-1.5 text-xs"
                  :class="buttonClass"
                  @click="requestCandidateReveal(cand.company_employee_id)"
                >
                  Request Contact Access
                </button>
                <ThemeStatusBadge
                  v-else
                  label="Contact request pending candidate approval"
                  tone="warning"
                />
              </div>
            </div>
          </div>
        </div>

        <!-- Filter & Bulk Action Bar -->
        <div
          v-if="viewTab === 'ats'"
          class="p-4 flex flex-wrap items-center justify-between gap-3"
          :class="cardClass"
        >
          <form class="flex flex-wrap gap-2 flex-1" @submit.prevent="loadApplications">
            <input
              v-model="filters.q"
              type="text"
              placeholder="Search candidate..."
              class="px-3 py-2 text-sm min-w-[180px] flex-1 sm:flex-initial"
              :class="inputClass"
            />
            <select
              v-model="filters.job_posting_id"
              class="px-3 py-2 text-sm"
              :class="selectClass"
              @change="loadApplications"
            >
              <option value="">All My Jobs</option>
              <option v-for="j in jobs" :key="j.id" :value="String(j.id)">{{ j.title }}</option>
            </select>
            <select
              v-model="filters.stage_id"
              class="px-3 py-2 text-sm"
              :class="selectClass"
              @change="loadApplications"
            >
              <option value="">All Stages</option>
              <option v-for="st in stages" :key="st.id" :value="String(st.id)">
                {{ st.name }}
              </option>
            </select>
            <button type="submit" class="px-4 py-2 text-sm" :class="buttonClass">Filter</button>
          </form>

          <div v-if="selectedIds.length > 0" class="flex items-center gap-2">
            <select v-model="bulkStageId" class="px-3 py-2 text-xs" :class="selectClass">
              <option value="">Bulk Move To...</option>
              <option v-for="st in stages" :key="st.id" :value="String(st.id)">
                {{ st.name }}
              </option>
            </select>
            <button
              type="button"
              class="px-3 py-2 text-xs"
              :class="profile.secondaryBtnClass"
              @click="executeBulkMove"
            >
              Apply ({{ selectedIds.length }})
            </button>
          </div>
        </div>

        <div v-if="viewTab === 'ats'" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
          <!-- Left List -->
          <div class="lg:col-span-6 overflow-hidden" :class="cardClass">
            <ThemeSkeleton v-if="loading" variant="table" :count="4" />
            <div v-else-if="applications.length === 0" class="p-6">
              <ThemeEmptyState
                icon="users"
                title="No candidate applications yet"
                description="Applications submitted to your active job postings will appear here."
              />
            </div>
            <div v-else class="divide-y" :class="profile.dividerClass">
              <div
                v-for="app in applications"
                :key="app.id"
                class="p-4 flex items-start gap-3 cursor-pointer transition"
                :class="activeApp?.id === app.id ? profile.subPanelClass : ''"
                @click="selectApp(app.id)"
              >
                <input
                  v-model="selectedIds"
                  type="checkbox"
                  :value="app.id"
                  class="mt-1"
                  :class="profile.checkboxClass"
                  @click.stop
                />
                <div class="flex-1 min-w-0">
                  <div class="flex items-center justify-between gap-2">
                    <p class="font-bold truncate" :class="profile.headingClass">
                      {{ app.employee?.fullname }}
                    </p>
                    <span
                      class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold text-white shrink-0"
                      :style="{ backgroundColor: app.current_stage?.color || '#4f46e5' }"
                    >
                      {{ app.current_stage?.name || app.status }}
                    </span>
                  </div>
                  <p class="text-xs truncate" :class="profile.bodyTextClass">
                    {{ app.job_posting?.title }}
                  </p>
                  <p class="text-[11px] mt-1" :class="profile.mutedTextClass">
                    {{ app.employee?.email }} &bull; Applied
                    {{ new Date(app.applied_at || app.created_at).toLocaleDateString() }}
                  </p>
                </div>
              </div>
            </div>
          </div>

          <!-- Right Detail Inspector -->
          <div class="lg:col-span-6 space-y-5">
            <div v-if="!activeApp" class="p-8" :class="cardClass">
              <ThemeEmptyState
                icon="users"
                title="Select an applicant"
                description="Choose a candidate from the list to inspect screening answers, update pipeline stage, schedule an interview, or issue an offer."
              />
            </div>

            <template v-else>
              <div class="p-6 space-y-4" :class="cardClass">
                <div
                  class="flex flex-wrap items-start justify-between gap-2 border-b pb-4"
                  :class="profile.dividerClass"
                >
                  <div>
                    <h2 class="text-xl" :class="profile.headingClass">
                      {{ activeApp.employee?.fullname }}
                    </h2>
                    <p class="text-xs" :class="profile.mutedTextClass">
                      {{ activeApp.employee?.email }} &bull; {{ activeApp.employee?.mobile_number }}
                    </p>
                    <p
                      class="text-xs font-semibold mt-1"
                      :class="profile.isDark ? 'text-primary-400' : 'text-primary-600'"
                    >
                      {{ activeApp.job_posting?.title }}
                    </p>
                  </div>
                  <div class="flex flex-wrap gap-2">
                    <button
                      type="button"
                      class="px-3.5 py-2 text-xs cursor-pointer"
                      :class="profile.outlineBtnClass"
                      @click="showResumePreview = !showResumePreview"
                    >
                      {{ showResumePreview ? 'Hide Resume' : 'Preview Resume' }}
                    </button>
                    <NuxtLink
                      :to="`/chat?application_id=${activeApp.id}`"
                      class="px-3.5 py-2 text-xs"
                      :class="buttonClass"
                    >
                      Message Candidate
                    </NuxtLink>
                  </div>
                </div>

                <div
                  v-if="showResumePreview && activeApp"
                  class="pt-2 border-t"
                  :class="profile.dividerClass"
                >
                  <CandidateResumePreview
                    :preview-url="`/api/employer/ats/applications/${activeApp.id}/resume-preview`"
                    :auth-token="token"
                    :filename="
                      activeApp.employeeProfile?.resume_file_name ||
                      `${activeApp.employee?.fullname || 'Applicant'}.pdf`
                    "
                    :can-download="false"
                  />
                </div>

                <!-- Stage Selector & Rating -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div>
                    <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass">
                      Move Pipeline Stage
                    </label>
                    <select
                      v-model="moveStageId"
                      class="w-full px-3 py-2 text-xs font-semibold"
                      :class="selectClass"
                      @change="handleMoveStage"
                    >
                      <option v-for="st in stages" :key="st.id" :value="st.id">
                        {{ st.name }}
                      </option>
                    </select>
                  </div>
                  <div>
                    <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass">
                      Candidate Rating
                    </label>
                    <select
                      v-model.number="ratingVal"
                      class="w-full px-3 py-2 text-xs font-semibold"
                      :class="selectClass"
                      @change="handleUpdateRating"
                    >
                      <option :value="null">Unrated</option>
                      <option v-for="r in [1, 2, 3, 4, 5]" :key="r" :value="r">
                        {{ r }} / 5 Stars
                      </option>
                    </select>
                  </div>
                </div>

                <div
                  v-if="
                    activeApp.screening_answers &&
                    Object.keys(activeApp.screening_answers).length > 0
                  "
                  class="p-3.5 space-y-1.5 text-xs"
                  :class="profile.subPanelClass"
                >
                  <p class="font-bold uppercase" :class="profile.headingClass">Screening Answers</p>
                  <div v-for="(val, key) in activeApp.screening_answers" :key="key">
                    <span class="capitalize" :class="profile.mutedTextClass">
                      {{ String(key).replace(/_/g, ' ') }}:
                    </span>
                    <strong class="ml-1" :class="profile.headingClass">{{ val }}</strong>
                  </div>
                </div>

                <!-- Notes -->
                <form class="flex gap-2" @submit.prevent="addNote">
                  <input
                    v-model="noteText"
                    type="text"
                    required
                    placeholder="Add evaluation note..."
                    class="flex-1 px-3 py-2 text-xs"
                    :class="inputClass"
                  />
                  <button type="submit" class="px-3.5 py-2 text-xs" :class="buttonClass">
                    Save Note
                  </button>
                </form>
                <div
                  v-if="activeApp.notes && activeApp.notes.length > 0"
                  class="space-y-1.5 text-xs"
                >
                  <div
                    v-for="n in activeApp.notes"
                    :key="n.id"
                    class="p-2.5"
                    :class="profile.subPanelClass"
                  >
                    <strong :class="profile.headingClass">{{ n.author_name }}:</strong> {{ n.note }}
                  </div>
                </div>
              </div>

              <!-- Schedule Interview -->
              <form class="p-6 space-y-3" :class="cardClass" @submit.prevent="scheduleInterview">
                <h3 class="text-sm uppercase" :class="profile.headingClass">Schedule Interview</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                  <select
                    v-model="interviewForm.interview_type"
                    class="px-3 py-2 text-xs"
                    :class="selectClass"
                  >
                    <option value="video">Video Call</option>
                    <option value="phone">Phone Interview</option>
                    <option value="in_person">In-Person</option>
                    <option value="e_hire_test">e-Hire Assessment</option>
                  </select>
                  <input
                    v-model="interviewForm.scheduled_at"
                    type="datetime-local"
                    required
                    class="px-3 py-2 text-xs"
                    :class="inputClass"
                  />
                </div>
                <input
                  v-model="interviewForm.meeting_url"
                  type="url"
                  placeholder="Meeting URL (Zoom/Meet)"
                  class="w-full px-3 py-2 text-xs"
                  :class="inputClass"
                />
                <button type="submit" class="px-4 py-2 text-xs" :class="buttonClass">
                  Schedule &amp; Notify
                </button>
              </form>

              <!-- Issue Offer Letter -->
              <form class="p-6 space-y-3" :class="cardClass" @submit.prevent="sendOffer">
                <h3 class="text-sm uppercase" :class="profile.headingClass">Send Offer Letter</h3>
                <div class="grid grid-cols-2 gap-2">
                  <input
                    v-model.number="offerForm.offered_ctc"
                    type="number"
                    step="0.01"
                    placeholder="Annual CTC"
                    class="px-3 py-2 text-xs"
                    :class="inputClass"
                  />
                  <input
                    v-model="offerForm.joining_date"
                    type="date"
                    class="px-3 py-2 text-xs"
                    :class="inputClass"
                  />
                </div>
                <textarea
                  v-model="offerForm.letter_content"
                  rows="3"
                  required
                  placeholder="Offer details and terms..."
                  class="w-full px-3 py-2 text-xs"
                  :class="textareaClass"
                />
                <button type="submit" class="px-4 py-2 text-xs" :class="profile.secondaryBtnClass">
                  Generate PDF &amp; Send Offer
                </button>
              </form>
            </template>
          </div>
        </div>
      </template>
    </EmployerDashboardShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import CandidateResumePreview from '~/components/portal/CandidateResumePreview.vue';
import ThemeAlertBanner from '~/components/ui/ThemeAlertBanner.vue';
import ThemeSkeleton from '~/components/ui/ThemeSkeleton.vue';
import ThemeStatusBadge from '~/components/ui/ThemeStatusBadge.vue';
import ThemeTabs from '~/components/ui/ThemeTabs.vue';
import EmployerDashboardShell from '~/components/website/EmployerDashboardShell.vue';
import ThemeEmptyState from '~/components/website/shared/ThemeEmptyState.vue';
import { portalFetch } from '~/utils/api';

const { company } = useThemeConfig();
const { token } = useEmployerAuth();

definePageMeta({
  layout: false,
  middleware: 'employer-auth',
});

const applications = ref<Array<Record<string, any>>>([]);
const stages = ref<Array<Record<string, any>>>([]);
const jobs = ref<Array<Record<string, any>>>([]);
const activeApp = ref<Record<string, any> | null>(null);
const showResumePreview = ref(false);
const selectedIds = ref<number[]>([]);
const bulkStageId = ref('');
const moveStageId = ref<number | null>(null);
const ratingVal = ref<number | null>(null);
const noteText = ref('');

const loading = ref(true);
const viewTab = ref<'ats' | 'shared'>('ats');
const viewTabModel = computed({
  get: () => viewTab.value,
  set: (val: string) => {
    viewTab.value = val === 'shared' ? 'shared' : 'ats';
  },
});
const onTabSwitch = (val: string) => {
  if (val === 'shared') {
    loadSharedCandidates();
  }
};
const sharedCandidates = ref<Array<Record<string, any>>>([]);
const sharedKeyword = ref('');
const sharedPoolError = ref<string | null>(null);
const statusMsg = ref<string | null>(null);
const errorMsg = ref<string | null>(null);

const filters = reactive({
  q: '',
  job_posting_id: '',
  stage_id: '',
});

const interviewForm = reactive({
  interview_type: 'video',
  scheduled_at: '',
  meeting_url: '',
});

const offerForm = reactive({
  offered_ctc: null as number | null,
  joining_date: '',
  letter_content: '',
});

const loadApplications = async () => {
  loading.value = true;
  try {
    const res = await portalFetch<any>('/api/employer/ats/applications', {
      token: token.value,
      query: {
        ...(filters.q ? { q: filters.q } : {}),
        ...(filters.job_posting_id ? { job_posting_id: filters.job_posting_id } : {}),
        ...(filters.stage_id ? { stage_id: filters.stage_id } : {}),
      },
    });
    applications.value = res?.data?.data || [];
    stages.value = res?.pipeline?.stages || [];
    jobs.value = res?.jobs || [];
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Unable to load applications.';
  } finally {
    loading.value = false;
  }
};

const selectApp = async (id: number) => {
  const res = await portalFetch<any>(`/api/employer/ats/applications/${id}`, {
    token: token.value,
  });
  activeApp.value = res?.data || null;
  moveStageId.value = activeApp.value?.current_stage_id || null;
  ratingVal.value = activeApp.value?.rating || null;
};

const handleMoveStage = async () => {
  if (!activeApp.value || !moveStageId.value) return;
  statusMsg.value = null;
  errorMsg.value = null;
  try {
    const res = await portalFetch<any>(
      `/api/employer/ats/applications/${activeApp.value.id}/move-stage`,
      {
        method: 'POST',
        token: token.value,
        body: { stage_id: moveStageId.value },
      },
    );
    statusMsg.value = res?.message || 'Stage updated.';
    await Promise.all([loadApplications(), selectApp(activeApp.value.id)]);
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Unable to move stage.';
  }
};

const executeBulkMove = async () => {
  if (!bulkStageId.value || selectedIds.value.length === 0) return;
  await portalFetch('/api/employer/ats/applications/bulk-move', {
    method: 'POST',
    token: token.value,
    body: {
      application_ids: selectedIds.value,
      stage_id: Number(bulkStageId.value),
    },
  });
  selectedIds.value = [];
  bulkStageId.value = '';
  await loadApplications();
};

const handleUpdateRating = async () => {
  if (!activeApp.value || !ratingVal.value) return;
  await portalFetch(`/api/employer/ats/applications/${activeApp.value.id}/rating`, {
    method: 'PATCH',
    token: token.value,
    body: { rating: ratingVal.value },
  });
  await selectApp(activeApp.value.id);
};

const addNote = async () => {
  if (!activeApp.value) return;
  await portalFetch(`/api/employer/ats/applications/${activeApp.value.id}/notes`, {
    method: 'POST',
    token: token.value,
    body: { note: noteText.value },
  });
  noteText.value = '';
  await selectApp(activeApp.value.id);
};

const scheduleInterview = async () => {
  if (!activeApp.value) return;
  const res = await portalFetch<any>(
    `/api/employer/ats/applications/${activeApp.value.id}/interviews`,
    {
      method: 'POST',
      token: token.value,
      body: { ...interviewForm },
    },
  );
  statusMsg.value = res?.message || 'Interview scheduled.';
  interviewForm.scheduled_at = '';
  interviewForm.meeting_url = '';
  await Promise.all([loadApplications(), selectApp(activeApp.value.id)]);
};

const sendOffer = async () => {
  if (!activeApp.value) return;
  const res = await portalFetch<any>(
    `/api/employer/ats/applications/${activeApp.value.id}/offers`,
    {
      method: 'POST',
      token: token.value,
      body: { ...offerForm, send_now: true },
    },
  );
  statusMsg.value = res?.message || 'Offer letter generated and sent.';
  offerForm.letter_content = '';
  await Promise.all([loadApplications(), selectApp(activeApp.value.id)]);
};

const loadSharedCandidates = async () => {
  sharedPoolError.value = null;
  try {
    const res = await portalFetch<any>('/api/employer/shared-candidates', {
      token: token.value,
      query: sharedKeyword.value ? { q: sharedKeyword.value } : {},
    });
    sharedCandidates.value = res?.data?.data || [];
  } catch (err: any) {
    sharedPoolError.value =
      err?.data?.message || 'Shared candidate pool is not enabled for this portal.';
  }
};

const requestCandidateReveal = async (companyEmployeeId: number) => {
  try {
    const res = await portalFetch<any>(
      `/api/employer/shared-candidates/${companyEmployeeId}/request-reveal`,
      {
        method: 'POST',
        token: token.value,
        body: { message: 'Interested in reviewing your full contact profile for our open role.' },
      },
    );
    statusMsg.value = res?.message || 'Contact reveal request sent.';
    await loadSharedCandidates();
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Failed to request reveal.';
  }
};

onMounted(loadApplications);

useHead({
  title: computed(() => `ATS Pipeline - ${company.value?.name || 'Job Portal'}`),
});
</script>
