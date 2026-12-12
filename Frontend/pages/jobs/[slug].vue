<template>
  <NuxtLayout name="theme">
    <div class="py-12 bg-slate-50 min-h-[75vh]">
      <div class="container mx-auto px-4 max-w-5xl space-y-6">
        <div class="flex items-center justify-between">
          <NuxtLink to="/jobs" class="text-sm font-semibold text-primary-600 hover:underline">
            ← Back to All Jobs
          </NuxtLink>
        </div>

        <div
          v-if="pending"
          class="bg-white rounded-2xl border border-slate-200 p-8 animate-pulse space-y-4"
        >
          <div class="h-8 bg-slate-200 rounded w-2/3"></div>
          <div class="h-4 bg-slate-200 rounded w-1/3"></div>
          <div class="h-32 bg-slate-200 rounded"></div>
        </div>

        <div v-else-if="job" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
          <!-- Main Job Details -->
          <div class="lg:col-span-2 space-y-6">
            <div
              class="bg-white rounded-2xl border border-slate-200 p-6 md:p-8 shadow-xs space-y-5"
            >
              <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex items-center gap-4">
                  <img
                    v-if="job.employer?.logo_url"
                    :src="job.employer.logo_url"
                    :alt="job.display_company_name"
                    class="w-14 h-14 rounded-xl object-cover border border-slate-200"
                  />
                  <div>
                    <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900">
                      {{ job.title }}
                    </h1>
                    <p class="text-sm text-slate-600 mt-1">
                      {{ job.display_company_name }}
                      <span
                        v-if="job.employer?.is_verified"
                        class="ml-2 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold"
                        >Verified</span
                      >
                    </p>
                  </div>
                </div>
                <div class="flex gap-2">
                  <span
                    v-if="job.is_shared_network"
                    class="px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 text-xs font-bold"
                    >Partner Network</span
                  >
                  <span
                    v-if="job.is_urgent"
                    class="px-3 py-1 rounded-full bg-red-50 text-red-700 text-xs font-bold"
                    >Urgent Hiring</span
                  >
                  <span
                    v-if="job.is_featured"
                    class="px-3 py-1 rounded-full bg-amber-50 text-amber-700 text-xs font-bold"
                    >Featured</span
                  >
                </div>
              </div>

              <div
                class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-4 border-t border-slate-100 text-sm"
              >
                <div>
                  <span class="block text-xs text-slate-400">Location</span>
                  <span class="font-semibold text-slate-800">{{
                    job.location_text || job.city?.name || 'Remote'
                  }}</span>
                </div>
                <div>
                  <span class="block text-xs text-slate-400">Experience</span>
                  <span class="font-semibold text-slate-800"
                    >{{ job.exp_min_years
                    }}{{ job.exp_max_years ? ` - ${job.exp_max_years}` : '+' }} Years</span
                  >
                </div>
                <div>
                  <span class="block text-xs text-slate-400">Job Type</span>
                  <span class="font-semibold text-slate-800 capitalize"
                    >{{ job.employment_type.replace(/_/g, ' ') }} ({{ job.work_mode }})</span
                  >
                </div>
                <div>
                  <span class="block text-xs text-slate-400">Compensation</span>
                  <span class="font-semibold text-slate-800">
                    <template v-if="job.hide_salary">Disclosed in Interview</template>
                    <template v-else-if="job.salary_min || job.salary_max">
                      {{ job.currency }} {{ job.salary_min || 0 }} - {{ job.salary_max || '' }}
                    </template>
                    <template v-else>Open / Negotiable</template>
                  </span>
                </div>
              </div>

              <div class="pt-4 border-t border-slate-100 space-y-4">
                <h2 class="text-lg font-bold text-slate-900">Job Description</h2>
                <div class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">
                  {{ job.description }}
                </div>
              </div>

              <div v-if="job.responsibilities" class="pt-4 border-t border-slate-100 space-y-2">
                <h2 class="text-lg font-bold text-slate-900">Key Responsibilities</h2>
                <div class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">
                  {{ job.responsibilities }}
                </div>
              </div>

              <div v-if="job.eligibility" class="pt-4 border-t border-slate-100 space-y-2">
                <h2 class="text-lg font-bold text-slate-900">Eligibility & Requirements</h2>
                <div class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">
                  {{ job.eligibility }}
                </div>
              </div>

              <div
                v-if="job.skills && job.skills.length > 0"
                class="pt-4 border-t border-slate-100"
              >
                <h3 class="text-sm font-bold text-slate-900 mb-2">Required Skills</h3>
                <div class="flex flex-wrap gap-2">
                  <span
                    v-for="sk in job.skills"
                    :key="sk.id"
                    class="px-3 py-1 rounded-full bg-primary-50 text-primary-700 text-xs font-semibold"
                  >
                    {{ sk.name }}
                  </span>
                </div>
              </div>

              <div
                v-if="job.benefits && job.benefits.length > 0"
                class="pt-4 border-t border-slate-100"
              >
                <h3 class="text-sm font-bold text-slate-900 mb-2">Perks & Benefits</h3>
                <div class="flex flex-wrap gap-2">
                  <span
                    v-for="ben in job.benefits"
                    :key="ben"
                    class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold capitalize"
                  >
                    {{ String(ben).replace(/_/g, ' ') }}
                  </span>
                </div>
              </div>
            </div>

            <div
              v-if="job.screening_questions && job.screening_questions.length > 0"
              class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-3"
            >
              <h2 class="text-lg font-bold text-slate-900">
                Screening Questions Asked Upon Application
              </h2>
              <ul class="space-y-2 text-sm text-slate-700">
                <li v-for="q in job.screening_questions" :key="q.id" class="flex items-start gap-2">
                  <span class="text-primary-600 font-bold">•</span>
                  <span>
                    {{ q.question_text }}
                    <span v-if="q.is_required" class="text-xs text-red-600 font-semibold"
                      >(Required)</span
                    >
                  </span>
                </li>
              </ul>
            </div>
          </div>

          <!-- Sidebar CTA & Direct Call -->
          <aside class="space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
              <h3 class="text-lg font-bold text-slate-900">Interested in this role?</h3>
              <p class="text-xs text-slate-600">
                {{ job.vacancies }} opening(s) • {{ job.views_count }} views
              </p>

              <div
                v-if="applySuccess"
                class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium"
              >
                {{ applySuccess }}
              </div>
              <div
                v-if="applyError"
                class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-medium"
              >
                {{ applyError }}
              </div>

              <template v-if="employeeToken">
                <button
                  v-if="!showApplyForm && !applySuccess"
                  type="button"
                  @click="openApplyForm"
                  class="block w-full text-center py-3 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl text-sm transition cursor-pointer"
                >
                  Apply with Your Profile
                </button>

                <form
                  v-if="showApplyForm && !applySuccess"
                  @submit.prevent="submitApplication"
                  class="space-y-3 pt-2 border-t border-slate-100"
                >
                  <div v-if="candidateResumes.length > 0">
                    <label class="block text-xs font-bold text-slate-600 mb-1">Attach Resume</label>
                    <select
                      v-model="applyForm.resume_id"
                      class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white text-xs"
                    >
                      <option :value="null">Use Default Profile Resume</option>
                      <option v-for="r in candidateResumes" :key="r.id" :value="r.id">
                        {{ r.title }}
                      </option>
                    </select>
                  </div>

                  <div v-for="sq in job.screening_questions || []" :key="sq.id">
                    <label class="block text-xs font-bold text-slate-600 mb-1">
                      {{ sq.question_text }}
                      <span v-if="sq.is_required" class="text-red-500">*</span>
                    </label>
                    <select
                      v-if="sq.answer_type === 'select' && sq.options"
                      v-model="applyForm.screening_answers[sq.question_key]"
                      :required="sq.is_required"
                      class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white text-xs"
                    >
                      <option value="">Select option</option>
                      <option v-for="opt in sq.options" :key="opt" :value="opt">{{ opt }}</option>
                    </select>
                    <input
                      v-else
                      v-model="applyForm.screening_answers[sq.question_key]"
                      :type="sq.answer_type === 'number' ? 'number' : 'text'"
                      :required="sq.is_required"
                      class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs"
                    />
                  </div>

                  <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Cover Note</label>
                    <textarea
                      v-model="applyForm.cover_note"
                      rows="3"
                      placeholder="Brief note for the hiring team..."
                      class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs"
                    ></textarea>
                  </div>

                  <button
                    type="submit"
                    :disabled="applying"
                    class="w-full py-2.5 bg-primary-600 hover:bg-primary-700 disabled:opacity-60 text-white font-semibold rounded-xl text-sm cursor-pointer"
                  >
                    {{ applying ? 'Submitting...' : 'Submit Application' }}
                  </button>
                </form>

                <button
                  type="button"
                  @click="toggleSaveJob"
                  class="block w-full text-center py-2.5 border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold rounded-xl text-sm transition cursor-pointer"
                >
                  {{ isSaved ? 'Saved ✓ (Click to Unsave)' : 'Save Job for Later' }}
                </button>
              </template>

              <template v-else>
                <NuxtLink
                  :to="`/employee/login?redirect=/jobs/${job.slug}`"
                  class="block w-full text-center py-3 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl text-sm transition"
                >
                  Sign In as Candidate to Apply
                </NuxtLink>
                <NuxtLink
                  to="/employee/register"
                  class="block w-full text-center py-2.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold rounded-xl text-sm transition"
                >
                  Create Candidate Profile
                </NuxtLink>
              </template>
            </div>

            <div
              v-if="job.allow_direct_call && job.direct_call"
              class="bg-emerald-50 rounded-2xl border border-emerald-200 p-6 space-y-2"
            >
              <h3 class="text-sm font-bold text-emerald-900 uppercase tracking-wider">
                Direct Recruiter Contact
              </h3>
              <p class="text-sm font-semibold text-emerald-950">
                {{ job.direct_call.recruiter_name }}
              </p>
              <a
                :href="`tel:${job.direct_call.recruiter_phone}`"
                class="block text-base font-extrabold text-emerald-700 hover:underline"
              >
                {{ job.direct_call.recruiter_phone }}
              </a>
              <p class="text-xs text-emerald-800">Call Timing: {{ job.direct_call.call_timing }}</p>
            </div>

            <div
              v-if="job.employer"
              class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-2"
            >
              <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">
                About {{ job.employer.company_name }}
              </h3>
              <p v-if="job.employer.description" class="text-xs text-slate-600 leading-relaxed">
                {{ job.employer.description }}
              </p>
              <a
                v-if="job.employer.website"
                :href="job.employer.website"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-block text-xs font-semibold text-primary-600 hover:underline"
              >
                Visit Employer Website →
              </a>
            </div>
          </aside>
        </div>

        <div v-else class="bg-white rounded-2xl border border-slate-200 p-10 text-center space-y-4">
          <h1 class="text-2xl font-bold text-slate-900">Job Posting Not Found</h1>
          <p class="text-sm text-slate-600">This position may have been closed or removed.</p>
          <NuxtLink
            to="/jobs"
            class="inline-block px-5 py-2.5 bg-primary-600 text-white rounded-xl text-sm font-semibold"
          >
            Browse Other Openings
          </NuxtLink>
        </div>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { setResponseStatus } from 'h3';
import { useEmployeeAuth } from '~/composables/useEmployeeAuth';
import { getCurrentHostname, portalFetch } from '~/utils/api';

const route = useRoute();
const { company } = useThemeConfig();
const { token: employeeToken } = useEmployeeAuth();

const isSaved = ref(false);
const showApplyForm = ref(false);
const applying = ref(false);
const applySuccess = ref<string | null>(null);
const applyError = ref<string | null>(null);
const candidateResumes = ref<Array<Record<string, any>>>([]);
const applyForm = reactive({
  resume_id: null as number | null,
  cover_note: '',
  screening_answers: {} as Record<string, any>,
  referral_token: typeof route.query.ref === 'string' ? route.query.ref : '',
});

const openApplyForm = async () => {
  showApplyForm.value = true;
  if (employeeToken.value && candidateResumes.value.length === 0) {
    try {
      const res = await portalFetch<any>('/api/employee/resumes', { token: employeeToken.value });
      candidateResumes.value = res?.data || [];
    } catch {
      candidateResumes.value = [];
    }
  }
};

const submitApplication = async () => {
  if (!employeeToken.value || !job.value?.id) return;
  applying.value = true;
  applyError.value = null;
  try {
    const res = await portalFetch<any>(`/api/employee/jobs/${job.value.id}/apply`, {
      method: 'POST',
      token: employeeToken.value,
      body: { ...applyForm },
    });
    applySuccess.value = res?.message || 'Application submitted successfully.';
    showApplyForm.value = false;
  } catch (err: any) {
    applyError.value = err?.data?.message || 'Unable to submit application.';
  } finally {
    applying.value = false;
  }
};

const toggleSaveJob = async () => {
  if (!employeeToken.value || !job.value?.id) return;
  const res = await portalFetch<any>(`/api/employee/jobs/${job.value.id}/save`, {
    method: 'POST',
    token: employeeToken.value,
  });
  isSaved.value = Boolean(res?.saved);
};

definePageMeta({
  layout: false,
});

const slug = computed(() => String(route.params.slug || ''));
const hostname = getCurrentHostname();

const { data: job, pending } = await useAsyncData(
  () => `portal-job-${hostname}-${slug.value}`,
  async () => {
    try {
      const res = await portalFetch<any>(`/api/portal/jobs/${encodeURIComponent(slug.value)}`);
      return res?.data || null;
    } catch {
      return null;
    }
  },
  { watch: [slug] },
);

if (import.meta.server && !job.value) {
  const event = useRequestEvent();
  if (event) {
    setResponseStatus(event, 404);
  }
}

useHead({
  title: computed(() =>
    job.value
      ? `${job.value.title} at ${job.value.display_company_name} - ${company.value?.name || 'Job Portal'}`
      : `Job Not Found - ${company.value?.name || 'Job Portal'}`,
  ),
});
</script>
