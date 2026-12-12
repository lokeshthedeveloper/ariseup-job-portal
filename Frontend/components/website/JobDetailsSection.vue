<template>
  <section
    v-if="isVisible"
    :class="[
      profile.pageBgClass,
      spacingClass,
      profile.fontClass,
      sectionFrameClass,
      'min-h-[75vh]',
    ]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-6']">
      <div class="flex items-center justify-between gap-4">
        <ThemeBreadcrumb
          :theme-slug="themeSlug"
          :items="[
            { label: 'Home', to: '/' },
            { label: 'Jobs', to: '/jobs' },
            { label: job?.title || 'Role Details' },
          ]"
        />
        <NuxtLink
          to="/jobs"
          class="text-sm font-semibold text-primary-600 hover:underline shrink-0"
        >
          &larr; All Jobs
        </NuxtLink>
      </div>

      <div v-if="pending" class="p-8 animate-pulse space-y-4" :class="cardClass">
        <div class="h-8 bg-current opacity-15 rounded w-2/3" />
        <div class="h-4 bg-current opacity-10 rounded w-1/3" />
        <div class="h-32 bg-current opacity-10 rounded" />
      </div>

      <div v-else-if="job" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
          <div class="p-6 md:p-8 space-y-5" :class="cardClass">
            <div class="flex flex-wrap items-start justify-between gap-4">
              <div class="flex items-center gap-4">
                <img
                  v-if="job.employer?.logo_url"
                  :src="job.employer.logo_url"
                  :alt="job.display_company_name"
                  class="w-14 h-14 rounded-xl object-cover border border-current/15 shrink-0"
                />
                <div>
                  <h1
                    class="text-2xl md:text-3xl"
                    :class="profile.headingClass"
                    :style="headingStyle"
                  >
                    {{ job.title }}
                  </h1>
                  <p class="text-sm mt-1" :class="profile.mutedTextClass">
                    {{ job.display_company_name }}
                    <span
                      v-if="job.employer?.is_verified"
                      class="ml-2 px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-600 text-xs font-semibold"
                    >
                      Verified
                    </span>
                  </p>
                </div>
              </div>
              <div class="flex flex-wrap gap-2">
                <span
                  v-if="job.is_shared_network"
                  class="px-3 py-1 text-xs font-bold"
                  :class="profile.badgeClass"
                >
                  Partner Network
                </span>
                <span
                  v-if="job.is_urgent"
                  class="px-3 py-1 rounded-full bg-rose-500/15 text-rose-600 text-xs font-bold"
                >
                  Urgent Hiring
                </span>
                <span
                  v-if="job.is_featured"
                  class="px-3 py-1 text-xs font-bold"
                  :class="profile.badgeClass"
                >
                  Featured
                </span>
              </div>
            </div>

            <div
              class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-4 border-t text-sm"
              :class="profile.dividerClass"
            >
              <div>
                <span class="block text-xs" :class="profile.mutedTextClass">Location</span>
                <span class="font-semibold" :class="profile.headingClass">
                  {{ job.location_text || job.city?.name || 'Remote' }}
                </span>
              </div>
              <div>
                <span class="block text-xs" :class="profile.mutedTextClass">Experience</span>
                <span class="font-semibold" :class="profile.headingClass">
                  {{ job.exp_min_years
                  }}{{ job.exp_max_years ? ` - ${job.exp_max_years}` : '+' }} Years
                </span>
              </div>
              <div>
                <span class="block text-xs" :class="profile.mutedTextClass">Job Type</span>
                <span class="font-semibold capitalize" :class="profile.headingClass">
                  {{ String(job.employment_type || '').replace(/_/g, ' ') }} ({{ job.work_mode }})
                </span>
              </div>
              <div>
                <span class="block text-xs" :class="profile.mutedTextClass">Compensation</span>
                <span class="font-semibold" :class="profile.headingClass">
                  <template v-if="job.hide_salary">Disclosed in Interview</template>
                  <template v-else-if="job.salary_min || job.salary_max">
                    {{ job.currency }} {{ job.salary_min || 0 }} - {{ job.salary_max || '' }}
                  </template>
                  <template v-else>Open / Negotiable</template>
                </span>
              </div>
            </div>

            <div class="pt-4 border-t space-y-3" :class="profile.dividerClass">
              <h2 class="text-lg" :class="profile.headingClass">Job Description</h2>
              <div
                class="text-sm leading-relaxed whitespace-pre-line"
                :class="profile.bodyTextClass"
              >
                {{ job.description }}
              </div>
            </div>

            <div
              v-if="job.responsibilities"
              class="pt-4 border-t space-y-2"
              :class="profile.dividerClass"
            >
              <h2 class="text-lg" :class="profile.headingClass">Key Responsibilities</h2>
              <div
                class="text-sm leading-relaxed whitespace-pre-line"
                :class="profile.bodyTextClass"
              >
                {{ job.responsibilities }}
              </div>
            </div>

            <div
              v-if="job.eligibility"
              class="pt-4 border-t space-y-2"
              :class="profile.dividerClass"
            >
              <h2 class="text-lg" :class="profile.headingClass">Eligibility &amp; Requirements</h2>
              <div
                class="text-sm leading-relaxed whitespace-pre-line"
                :class="profile.bodyTextClass"
              >
                {{ job.eligibility }}
              </div>
            </div>

            <div
              v-if="job.skills && job.skills.length > 0"
              class="pt-4 border-t"
              :class="profile.dividerClass"
            >
              <h3 class="text-sm font-bold mb-2" :class="profile.headingClass">Required Skills</h3>
              <div class="flex flex-wrap gap-2">
                <span
                  v-for="sk in job.skills"
                  :key="sk.id"
                  class="px-3 py-1 text-xs font-semibold"
                  :class="profile.badgeClass"
                >
                  {{ sk.name }}
                </span>
              </div>
            </div>

            <div
              v-if="job.benefits && job.benefits.length > 0"
              class="pt-4 border-t"
              :class="profile.dividerClass"
            >
              <h3 class="text-sm font-bold mb-2" :class="profile.headingClass">
                Perks &amp; Benefits
              </h3>
              <div class="flex flex-wrap gap-2">
                <span
                  v-for="ben in job.benefits"
                  :key="ben"
                  class="px-3 py-1 rounded-full bg-emerald-500/15 text-emerald-600 text-xs font-semibold capitalize"
                >
                  {{ String(ben).replace(/_/g, ' ') }}
                </span>
              </div>
            </div>
          </div>

          <div
            v-if="job.screening_questions && job.screening_questions.length > 0"
            class="p-6 space-y-3"
            :class="cardClass"
          >
            <h2 class="text-lg" :class="profile.headingClass">
              Screening Questions Asked Upon Application
            </h2>
            <ul class="space-y-2 text-sm" :class="profile.bodyTextClass">
              <li v-for="q in job.screening_questions" :key="q.id" class="flex items-start gap-2">
                <span class="text-primary-600 font-bold">&bull;</span>
                <span>
                  {{ q.question_text }}
                  <span v-if="q.is_required" class="text-xs text-rose-500 font-semibold"
                    >(Required)</span
                  >
                </span>
              </li>
            </ul>
          </div>
        </div>

        <aside class="space-y-6">
          <div class="p-6 space-y-4" :class="cardClass">
            <h3 class="text-lg" :class="profile.headingClass">Interested in this role?</h3>
            <p class="text-xs" :class="profile.mutedTextClass">
              {{ job.vacancies }} opening(s) &bull; {{ job.views_count }} views
            </p>

            <div v-if="applySuccess" :class="successBannerClass">{{ applySuccess }}</div>
            <div v-if="applyError" :class="errorBannerClass">{{ applyError }}</div>

            <template v-if="employeeToken">
              <button
                v-if="!showApplyForm && !applySuccess"
                type="button"
                class="block w-full text-center py-3 text-sm cursor-pointer"
                :class="buttonClass"
                :style="buttonStyle"
                @click="openApplyForm"
              >
                {{ buttonText || 'Apply with Your Profile' }}
              </button>

              <form
                v-if="showApplyForm && !applySuccess"
                class="space-y-3 pt-2 border-t"
                :class="profile.dividerClass"
                @submit.prevent="submitApplication"
              >
                <div v-if="candidateResumes.length > 0">
                  <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass">
                    Attach Resume
                  </label>
                  <select
                    v-model="applyForm.resume_id"
                    class="w-full px-3 py-2 text-xs outline-none"
                    :class="inputClass"
                  >
                    <option :value="null">Use Default Profile Resume</option>
                    <option v-for="r in candidateResumes" :key="r.id" :value="r.id">
                      {{ r.title }}
                    </option>
                  </select>
                </div>

                <div v-for="sq in job.screening_questions || []" :key="sq.id">
                  <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass">
                    {{ sq.question_text }}
                    <span v-if="sq.is_required" class="text-rose-500">*</span>
                  </label>
                  <select
                    v-if="sq.answer_type === 'select' && sq.options"
                    v-model="applyForm.screening_answers[sq.question_key]"
                    :required="sq.is_required"
                    class="w-full px-3 py-2 text-xs outline-none"
                    :class="inputClass"
                  >
                    <option value="">Select option</option>
                    <option v-for="opt in sq.options" :key="opt" :value="opt">{{ opt }}</option>
                  </select>
                  <input
                    v-else
                    v-model="applyForm.screening_answers[sq.question_key]"
                    :type="sq.answer_type === 'number' ? 'number' : 'text'"
                    :required="sq.is_required"
                    class="w-full px-3 py-2 text-xs outline-none"
                    :class="inputClass"
                  />
                </div>

                <div>
                  <label class="block text-xs font-bold mb-1" :class="profile.bodyTextClass">
                    Cover Note
                  </label>
                  <textarea
                    v-model="applyForm.cover_note"
                    rows="3"
                    placeholder="Brief note for the hiring team..."
                    class="w-full px-3 py-2 text-xs outline-none"
                    :class="inputClass"
                  />
                </div>

                <button
                  type="submit"
                  :disabled="applying"
                  class="w-full py-2.5 text-sm cursor-pointer disabled:opacity-60"
                  :class="buttonClass"
                  :style="buttonStyle"
                >
                  {{ applying ? 'Submitting...' : 'Submit Application' }}
                </button>
              </form>

              <button
                type="button"
                class="block w-full text-center py-2.5 text-sm transition cursor-pointer"
                :class="profile.outlineBtnClass"
                @click="toggleSaveJob"
              >
                {{ isSaved ? 'Saved ✓ (Click to Unsave)' : 'Save Job for Later' }}
              </button>
            </template>

            <template v-else>
              <NuxtLink
                :to="`/employee/login?redirect=/jobs/${job.slug}`"
                class="block w-full text-center py-3 text-sm"
                :class="buttonClass"
                :style="buttonStyle"
              >
                Sign In as Candidate to Apply
              </NuxtLink>
              <NuxtLink
                to="/employee/register"
                class="block w-full text-center py-2.5 text-sm transition"
                :class="profile.outlineBtnClass"
              >
                Create Candidate Profile
              </NuxtLink>
            </template>
          </div>

          <div
            v-if="job.allow_direct_call && job.direct_call"
            class="bg-emerald-500/10 border border-emerald-500/30 rounded-2xl p-6 space-y-2"
          >
            <h3 class="text-sm font-bold text-emerald-600 uppercase tracking-wider">
              Direct Recruiter Contact
            </h3>
            <p class="text-sm font-semibold" :class="profile.headingClass">
              {{ job.direct_call.recruiter_name }}
            </p>
            <a
              :href="`tel:${job.direct_call.recruiter_phone}`"
              class="block text-base font-extrabold text-emerald-600 hover:underline"
            >
              {{ job.direct_call.recruiter_phone }}
            </a>
            <p class="text-xs" :class="profile.mutedTextClass">
              Call Timing: {{ job.direct_call.call_timing }}
            </p>
          </div>

          <div v-if="job.employer" class="p-6 space-y-2" :class="cardClass">
            <h3 class="text-sm font-bold uppercase tracking-wider" :class="profile.headingClass">
              About {{ job.employer.company_name }}
            </h3>
            <p
              v-if="job.employer.description"
              class="text-xs leading-relaxed"
              :class="profile.bodyTextClass"
            >
              {{ job.employer.description }}
            </p>
            <a
              v-if="job.employer.website"
              :href="job.employer.website"
              target="_blank"
              rel="noopener noreferrer"
              class="inline-block text-xs font-semibold text-primary-600 hover:underline"
            >
              Visit Employer Website &rarr;
            </a>
          </div>
        </aside>
      </div>

      <ThemeEmptyState
        v-else
        :theme-slug="themeSlug"
        title="Job Posting Not Found"
        description="This position may have been closed or removed."
        action-label="Browse Other Openings"
        action-to="/jobs"
      />
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { useEmployeeAuth } from '~/composables/useEmployeeAuth';
import { portalFetch } from '~/utils/api';
import ThemeBreadcrumb from './shared/ThemeBreadcrumb.vue';
import ThemeEmptyState from './shared/ThemeEmptyState.vue';

const props = defineProps<{
  job: any;
  pending: boolean;
}>();

const route = useRoute();
const { token: employeeToken } = useEmployeeAuth();

const {
  isVisible,
  buttonText,
  containerStyle,
  headingStyle,
  buttonStyle,
  themeSlug,
  profile,
  cardClass,
  inputClass,
  buttonClass,
  containerClass,
  sectionFrameClass,
  spacingClass,
  errorBannerClass,
  successBannerClass,
} = useResolvedSectionTheme('job-details', {
  button_text: 'Apply with Your Profile',
});

const job = computed(() => props.job);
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
</script>
