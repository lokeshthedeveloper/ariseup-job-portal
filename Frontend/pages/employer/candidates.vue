<template>
  <NuxtLayout name="theme">
    <div class="py-10 bg-slate-50 min-h-[75vh]">
      <div class="container mx-auto px-4 max-w-6xl space-y-6">
        <div
          class="flex flex-wrap items-center justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200 shadow-xs"
        >
          <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Applicant Tracking System (ATS)</h1>
            <p class="text-sm text-slate-600">
              Review candidates on your job postings, manage pipeline stages, interviews, and
              offers.
            </p>
          </div>
          <div class="flex gap-2">
            <NuxtLink
              to="/employer/talent-search"
              class="px-4 py-2 bg-slate-900 text-white rounded-xl text-sm font-semibold hover:bg-slate-800"
            >
              Resume Search &amp; Wallet
            </NuxtLink>
            <button
              type="button"
              @click="
                viewTab = viewTab === 'ats' ? 'shared' : 'ats';
                if (viewTab === 'shared') loadSharedCandidates();
              "
              class="px-4 py-2 border rounded-xl text-sm font-semibold cursor-pointer"
              :class="
                viewTab === 'shared'
                  ? 'bg-indigo-600 text-white border-indigo-600'
                  : 'bg-white border-slate-300 text-slate-700 hover:bg-slate-50'
              "
            >
              {{ viewTab === 'shared' ? '← Back to ATS Pipeline' : 'Shared Talent Pool' }}
            </button>
            <NuxtLink
              to="/chat"
              class="px-4 py-2 bg-white border border-slate-300 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-50"
            >
              Messages
            </NuxtLink>
            <NuxtLink
              to="/employer/dashboard"
              class="px-4 py-2 bg-white border border-slate-300 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-50"
            >
              ← Dashboard
            </NuxtLink>
          </div>
        </div>

        <div
          v-if="statusMsg"
          class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium"
        >
          {{ statusMsg }}
        </div>
        <div
          v-if="errorMsg"
          class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm font-medium"
        >
          {{ errorMsg }}
        </div>

        <!-- Shared Talent Pool View -->
        <div v-if="viewTab === 'shared'" class="space-y-4">
          <div
            class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs flex flex-wrap gap-2"
          >
            <input
              v-model="sharedKeyword"
              type="text"
              placeholder="Search skills or headline across partner network..."
              class="flex-1 px-3 py-2 border border-slate-300 rounded-xl text-sm"
            />
            <button
              type="button"
              @click="loadSharedCandidates"
              class="px-4 py-2 bg-indigo-600 text-white rounded-xl text-sm font-semibold cursor-pointer"
            >
              Search Pool
            </button>
          </div>
          <div
            v-if="sharedPoolError"
            class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-sm"
          >
            {{ sharedPoolError }}
          </div>
          <div
            v-else-if="sharedCandidates.length === 0"
            class="bg-white p-8 rounded-2xl border border-slate-200 text-center text-sm text-slate-500"
          >
            No consented partner candidates matching your query.
          </div>
          <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div
              v-for="cand in sharedCandidates"
              :key="cand.company_employee_id"
              class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs space-y-2"
            >
              <div class="flex justify-between items-start gap-2">
                <div>
                  <h3 class="font-bold text-slate-900">{{ cand.display_name }}</h3>
                  <p class="text-xs text-slate-600">
                    {{ cand.headline || 'Verified Candidate' }} ·
                    {{ cand.total_experience_years ?? 0 }} yrs
                  </p>
                  <p class="text-[11px] text-slate-400">
                    Network: {{ cand.source_company_name }} · {{ cand.city || 'Flexible Location' }}
                  </p>
                </div>
                <span
                  class="px-2 py-0.5 rounded-full text-[11px] font-semibold"
                  :class="
                    cand.pii_unlocked
                      ? 'bg-emerald-50 text-emerald-700'
                      : 'bg-slate-100 text-slate-700'
                  "
                >
                  {{ cand.pii_unlocked ? 'Contact Unlocked' : 'PII Masked' }}
                </span>
              </div>
              <div v-if="cand.skills?.length" class="flex flex-wrap gap-1 pt-1">
                <span
                  v-for="sk in cand.skills.slice(0, 6)"
                  :key="sk"
                  class="px-2 py-0.5 bg-indigo-50 text-indigo-700 rounded-md text-[11px]"
                  >{{ sk }}</span
                >
              </div>
              <div
                v-if="cand.pii_unlocked"
                class="text-xs text-slate-700 bg-emerald-50 p-2.5 rounded-xl"
              >
                Email: <strong>{{ cand.email }}</strong> · Phone:
                <strong>{{ cand.phone || 'N/A' }}</strong>
              </div>
              <div v-else class="pt-2">
                <button
                  v-if="cand.request_status !== 'pending'"
                  type="button"
                  @click="requestCandidateReveal(cand.company_employee_id)"
                  class="px-3 py-1.5 bg-indigo-600 text-white rounded-xl text-xs font-semibold cursor-pointer"
                >
                  Request Contact Access
                </button>
                <span v-else class="text-xs text-amber-700 font-semibold"
                  >Contact request pending candidate approval</span
                >
              </div>
            </div>
          </div>
        </div>

        <!-- Filter & Bulk Action Bar -->
        <div
          v-if="viewTab === 'ats'"
          class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs flex flex-wrap items-center justify-between gap-3"
        >
          <form @submit.prevent="loadApplications" class="flex flex-wrap gap-2 flex-1">
            <input
              v-model="filters.q"
              type="text"
              placeholder="Search candidate..."
              class="px-3 py-2 border border-slate-300 rounded-xl text-sm min-w-[180px]"
            />
            <select
              v-model="filters.job_posting_id"
              @change="loadApplications"
              class="px-3 py-2 border border-slate-300 rounded-xl bg-white text-sm"
            >
              <option value="">All My Jobs</option>
              <option v-for="j in jobs" :key="j.id" :value="String(j.id)">{{ j.title }}</option>
            </select>
            <select
              v-model="filters.stage_id"
              @change="loadApplications"
              class="px-3 py-2 border border-slate-300 rounded-xl bg-white text-sm"
            >
              <option value="">All Stages</option>
              <option v-for="st in stages" :key="st.id" :value="String(st.id)">
                {{ st.name }}
              </option>
            </select>
            <button
              type="submit"
              class="px-4 py-2 bg-slate-900 text-white rounded-xl text-sm font-semibold cursor-pointer"
            >
              Filter
            </button>
          </form>

          <div v-if="selectedIds.length > 0" class="flex items-center gap-2">
            <select
              v-model="bulkStageId"
              class="px-3 py-2 border border-slate-300 rounded-xl bg-white text-xs"
            >
              <option value="">Bulk Move To...</option>
              <option v-for="st in stages" :key="st.id" :value="String(st.id)">
                {{ st.name }}
              </option>
            </select>
            <button
              type="button"
              @click="executeBulkMove"
              class="px-3 py-2 bg-primary-600 text-white rounded-xl text-xs font-semibold cursor-pointer"
            >
              Apply ({{ selectedIds.length }})
            </button>
          </div>
        </div>

        <div v-if="viewTab === 'ats'" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
          <!-- Left List -->
          <div
            class="lg:col-span-6 bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden"
          >
            <div v-if="loading" class="p-8 text-sm text-slate-500">Loading applications...</div>
            <div
              v-else-if="applications.length === 0"
              class="p-10 text-center text-sm text-slate-500"
            >
              No candidate applications found yet.
            </div>
            <div v-else class="divide-y divide-slate-100">
              <div
                v-for="app in applications"
                :key="app.id"
                class="p-4 flex items-start gap-3 hover:bg-slate-50 cursor-pointer"
                :class="activeApp?.id === app.id ? 'bg-primary-50/50' : ''"
                @click="selectApp(app.id)"
              >
                <input
                  type="checkbox"
                  :value="app.id"
                  v-model="selectedIds"
                  @click.stop
                  class="mt-1 rounded border-slate-300 text-primary-600"
                />
                <div class="flex-1 min-w-0">
                  <div class="flex items-center justify-between gap-2">
                    <p class="font-bold text-slate-900 truncate">{{ app.employee?.fullname }}</p>
                    <span
                      class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold text-white shrink-0"
                      :style="{ backgroundColor: app.current_stage?.color || '#4f46e5' }"
                    >
                      {{ app.current_stage?.name || app.status }}
                    </span>
                  </div>
                  <p class="text-xs text-slate-600 truncate">{{ app.job_posting?.title }}</p>
                  <p class="text-[11px] text-slate-400 mt-1">
                    {{ app.employee?.email }} • Applied
                    {{ new Date(app.applied_at || app.created_at).toLocaleDateString() }}
                  </p>
                </div>
              </div>
            </div>
          </div>

          <!-- Right Detail Inspector -->
          <div class="lg:col-span-6 space-y-5">
            <div
              v-if="!activeApp"
              class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-500 shadow-xs"
            >
              Select a candidate on the left to review answers, move pipeline stage, schedule
              interview, or send an offer letter.
            </div>

            <template v-else>
              <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
                <div
                  class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 pb-4"
                >
                  <div>
                    <h2 class="text-xl font-bold text-slate-900">
                      {{ activeApp.employee?.fullname }}
                    </h2>
                    <p class="text-xs text-slate-600">
                      {{ activeApp.employee?.email }} • {{ activeApp.employee?.mobile_number }}
                    </p>
                    <p class="text-xs text-primary-600 font-semibold mt-1">
                      {{ activeApp.job_posting?.title }}
                    </p>
                  </div>
                  <NuxtLink
                    :to="`/chat?application_id=${activeApp.id}`"
                    class="px-3 py-1.5 bg-slate-900 text-white text-xs font-semibold rounded-xl"
                  >
                    Message Candidate
                  </NuxtLink>
                </div>

                <!-- Stage Selector & Rating -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1"
                      >Move Pipeline Stage</label
                    >
                    <select
                      v-model="moveStageId"
                      @change="handleMoveStage"
                      class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white text-xs font-semibold"
                    >
                      <option v-for="st in stages" :key="st.id" :value="st.id">
                        {{ st.name }}
                      </option>
                    </select>
                  </div>
                  <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1"
                      >Candidate Rating</label
                    >
                    <select
                      v-model.number="ratingVal"
                      @change="handleUpdateRating"
                      class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white text-xs font-semibold"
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
                  class="p-3 bg-slate-50 rounded-xl space-y-1 text-xs"
                >
                  <p class="font-bold text-slate-700 uppercase">Screening Answers</p>
                  <div v-for="(val, key) in activeApp.screening_answers" :key="key">
                    <span class="text-slate-500 capitalize"
                      >{{ String(key).replace(/_/g, ' ') }}:</span
                    >
                    <strong class="ml-1 text-slate-900">{{ val }}</strong>
                  </div>
                </div>

                <!-- Notes -->
                <form @submit.prevent="addNote" class="flex gap-2">
                  <input
                    v-model="noteText"
                    type="text"
                    required
                    placeholder="Add evaluation note..."
                    class="flex-1 px-3 py-2 border border-slate-300 rounded-xl text-xs"
                  />
                  <button
                    type="submit"
                    class="px-3 py-2 bg-primary-600 text-white rounded-xl text-xs font-semibold cursor-pointer"
                  >
                    Save Note
                  </button>
                </form>
                <div
                  v-if="activeApp.notes && activeApp.notes.length > 0"
                  class="space-y-1.5 text-xs"
                >
                  <div v-for="n in activeApp.notes" :key="n.id" class="p-2 bg-slate-50 rounded-lg">
                    <strong>{{ n.author_name }}:</strong> {{ n.note }}
                  </div>
                </div>
              </div>

              <!-- Schedule Interview -->
              <form
                @submit.prevent="scheduleInterview"
                class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-3"
              >
                <h3 class="text-sm font-bold text-slate-900 uppercase">Schedule Interview</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                  <select
                    v-model="interviewForm.interview_type"
                    class="px-3 py-2 border border-slate-300 rounded-xl bg-white text-xs"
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
                    class="px-3 py-2 border border-slate-300 rounded-xl text-xs"
                  />
                </div>
                <input
                  v-model="interviewForm.meeting_url"
                  type="url"
                  placeholder="Meeting URL (Zoom/Meet)"
                  class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs"
                />
                <button
                  type="submit"
                  class="px-4 py-2 bg-primary-600 text-white rounded-xl text-xs font-semibold cursor-pointer"
                >
                  Schedule & Notify
                </button>
              </form>

              <!-- Issue Offer Letter -->
              <form
                @submit.prevent="sendOffer"
                class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-3"
              >
                <h3 class="text-sm font-bold text-slate-900 uppercase">Send Offer Letter</h3>
                <div class="grid grid-cols-2 gap-2">
                  <input
                    v-model.number="offerForm.offered_ctc"
                    type="number"
                    step="0.01"
                    placeholder="Annual CTC"
                    class="px-3 py-2 border border-slate-300 rounded-xl text-xs"
                  />
                  <input
                    v-model="offerForm.joining_date"
                    type="date"
                    class="px-3 py-2 border border-slate-300 rounded-xl text-xs"
                  />
                </div>
                <textarea
                  v-model="offerForm.letter_content"
                  rows="3"
                  required
                  placeholder="Offer details and terms..."
                  class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs"
                ></textarea>
                <button
                  type="submit"
                  class="px-4 py-2 bg-emerald-600 text-white rounded-xl text-xs font-semibold cursor-pointer"
                >
                  Generate PDF & Send Offer
                </button>
              </form>
            </template>
          </div>
        </div>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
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
const selectedIds = ref<number[]>([]);
const bulkStageId = ref('');
const moveStageId = ref<number | null>(null);
const ratingVal = ref<number | null>(null);
const noteText = ref('');

const loading = ref(true);
const viewTab = ref<'ats' | 'shared'>('ats');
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
