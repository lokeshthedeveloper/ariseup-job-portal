<template>
  <NuxtLayout name="theme">
    <div class="py-12 bg-slate-50 min-h-[75vh]">
      <div class="container mx-auto px-4 max-w-4xl">
        <div
          v-if="pending"
          class="bg-white rounded-2xl border border-slate-200 p-8 animate-pulse space-y-4"
        >
          <div class="h-8 bg-slate-200 rounded w-1/2"></div>
          <div class="h-4 bg-slate-200 rounded w-1/3"></div>
          <div class="h-28 bg-slate-200 rounded"></div>
        </div>

        <div
          v-else-if="profile"
          class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden"
          :class="wrapperClasses"
        >
          <!-- Header Banner -->
          <div class="p-8 border-b border-slate-100" :class="headerClasses">
            <div class="flex flex-wrap items-start justify-between gap-4">
              <div class="space-y-2">
                <span
                  class="inline-block px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-primary-50 text-primary-700"
                >
                  {{ profile.industry || 'Candidate Portfolio' }}
                </span>
                <h1 class="text-3xl font-extrabold text-slate-900">{{ profile.fullname }}</h1>
                <p class="text-base text-slate-600 font-medium">
                  {{ profile.headline || 'Open to Opportunities' }}
                </p>
                <div class="flex flex-wrap gap-3 text-xs text-slate-500 pt-1">
                  <span v-if="profile.location">{{ profile.location }}</span>
                  <span
                    >{{ profile.total_experience_years || 0 }}y
                    {{ profile.total_experience_months || 0 }}m Experience</span
                  >
                  <span
                    v-if="profile.availability_status"
                    class="text-emerald-700 font-semibold capitalize"
                  >
                    {{ profile.availability_status.replace(/_/g, ' ') }}
                  </span>
                </div>
              </div>

              <div class="flex flex-col items-end gap-2">
                <a
                  v-if="profile.resume_download_url"
                  :href="profile.resume_download_url"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl text-sm transition"
                >
                  Download Resume
                </a>
                <span
                  v-if="profile.is_contact_protected"
                  class="px-3 py-1 rounded-full bg-amber-50 text-amber-800 text-xs font-semibold"
                >
                  Private Contact Mode
                </span>
                <div v-if="profile.qr_code_token" class="text-[11px] font-mono text-slate-400">
                  Verified Profile Badge: {{ profile.qr_code_token.slice(0, 10) }}
                </div>
              </div>
            </div>

            <div
              v-if="profile.email || profile.mobile_number"
              class="flex flex-wrap gap-4 mt-4 pt-4 border-t border-slate-100 text-sm text-slate-700"
            >
              <span v-if="profile.email">Email: {{ profile.email }}</span>
              <span v-if="profile.mobile_number">Phone: {{ profile.mobile_number }}</span>
            </div>
          </div>

          <div class="p-8 space-y-8">
            <section v-if="profile.summary" class="space-y-2">
              <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">About</h2>
              <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">
                {{ profile.summary }}
              </p>
            </section>

            <section v-if="profile.skills && profile.skills.length > 0" class="space-y-3">
              <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">Core Skills</h2>
              <div class="flex flex-wrap gap-2">
                <span
                  v-for="(sk, idx) in profile.skills"
                  :key="idx"
                  class="px-3 py-1 rounded-full bg-primary-50 text-primary-700 text-xs font-semibold"
                >
                  {{ sk.skill_name
                  }}<template v-if="sk.experience_years"> • {{ sk.experience_years }}y</template>
                </span>
              </div>
            </section>

            <section v-if="profile.employments && profile.employments.length > 0" class="space-y-4">
              <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">
                Work Experience
              </h2>
              <div class="space-y-4">
                <div
                  v-for="(emp, idx) in profile.employments"
                  :key="idx"
                  class="border-l-2 border-primary-200 pl-4 space-y-1"
                >
                  <h3 class="font-bold text-slate-900">{{ emp.designation_name }}</h3>
                  <p class="text-sm font-medium text-slate-700">{{ emp.organization_name }}</p>
                  <p v-if="emp.start_date || emp.end_date" class="text-xs text-slate-500">
                    {{ emp.start_date ? String(emp.start_date).slice(0, 10) : '' }} —
                    {{ emp.end_date ? String(emp.end_date).slice(0, 10) : 'Present' }}
                  </p>
                  <p v-if="emp.job_description" class="text-sm text-slate-600 pt-1">
                    {{ emp.job_description }}
                  </p>
                </div>
              </div>
            </section>

            <section v-if="profile.projects && profile.projects.length > 0" class="space-y-3">
              <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">
                Highlighted Projects
              </h2>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div
                  v-for="(proj, idx) in profile.projects"
                  :key="idx"
                  class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-1"
                >
                  <h3 class="font-bold text-slate-900">{{ proj.project_title }}</h3>
                  <p v-if="proj.technologies_used" class="text-xs text-primary-600 font-medium">
                    {{ proj.technologies_used }}
                  </p>
                  <p v-if="proj.project_details" class="text-xs text-slate-600">
                    {{ proj.project_details }}
                  </p>
                  <a
                    v-if="proj.project_url"
                    :href="proj.project_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-block text-xs font-semibold text-primary-600 hover:underline pt-1"
                  >
                    Project Link →
                  </a>
                </div>
              </div>
            </section>

            <section v-if="profile.educations && profile.educations.length > 0" class="space-y-3">
              <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">Education</h2>
              <div class="space-y-2">
                <div v-for="(ed, idx) in profile.educations" :key="idx" class="text-sm">
                  <span class="font-bold text-slate-900">{{ ed.course_name }}</span>
                  <span v-if="ed.specialization_name" class="text-slate-600">
                    ({{ ed.specialization_name }})</span
                  >
                  <div class="text-xs text-slate-500">
                    {{ ed.institute_name }}
                    <span v-if="ed.completion_year">• {{ ed.completion_year }}</span>
                  </div>
                </div>
              </div>
            </section>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">
              <section v-if="profile.languages && profile.languages.length > 0" class="space-y-2">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">Languages</h2>
                <div class="flex flex-wrap gap-2">
                  <span
                    v-for="(lg, idx) in profile.languages"
                    :key="idx"
                    class="px-3 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-medium"
                  >
                    {{ lg.language_name }} ({{ lg.proficiency }})
                  </span>
                </div>
              </section>
              <section
                v-if="profile.online_profiles && profile.online_profiles.length > 0"
                class="space-y-2"
              >
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">
                  Online Links
                </h2>
                <div class="flex flex-wrap gap-3">
                  <a
                    v-for="(link, idx) in profile.online_profiles"
                    :key="idx"
                    :href="link.url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="text-xs font-semibold text-primary-600 hover:underline"
                  >
                    {{ link.platform }} →
                  </a>
                </div>
              </section>
            </div>
          </div>
        </div>

        <div v-else class="bg-white rounded-2xl border border-slate-200 p-10 text-center space-y-4">
          <h1 class="text-2xl font-bold text-slate-900">Candidate Profile Not Found</h1>
          <p class="text-sm text-slate-600">
            This profile is private or does not exist on {{ company?.name || 'this portal' }}.
          </p>
          <NuxtLink
            to="/"
            class="inline-block px-5 py-2.5 bg-primary-600 text-white rounded-xl text-sm font-semibold"
          >
            Return Home
          </NuxtLink>
        </div>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { setResponseStatus } from 'h3';
import { getCurrentHostname, portalFetch } from '~/utils/api';

const props = defineProps({
  slug: {
    type: String,
    required: true,
  },
});

const { company } = useThemeConfig();
const hostname = getCurrentHostname();
const cleanSlug = computed(() => props.slug.replace(/^@/, ''));

const { data: profile, pending } = await useAsyncData(
  () => `public-profile-${hostname}-${cleanSlug.value}`,
  async () => {
    try {
      const res = await portalFetch<any>(
        `/api/portal/profiles/${encodeURIComponent(cleanSlug.value)}`,
      );
      return res?.data || null;
    } catch {
      return null;
    }
  },
  { watch: [cleanSlug] },
);

if (import.meta.server && !profile.value) {
  const event = useRequestEvent();
  if (event) {
    setResponseStatus(event, 404);
  }
}

const wrapperClasses = computed(() => {
  const layout = profile.value?.public_layout || 'classic';
  if (layout === 'modern') return 'ring-1 ring-primary-200';
  if (layout === 'creative') return 'border-2 border-primary-300';
  return '';
});

const headerClasses = computed(() => {
  const layout = profile.value?.public_layout || 'classic';
  if (layout === 'modern' || layout === 'creative')
    return 'bg-gradient-to-r from-primary-50/70 to-slate-50';
  return 'bg-white';
});

useHead({
  title: computed(() =>
    profile.value
      ? `${profile.value.fullname} - ${profile.value.headline || 'Candidate Profile'} | ${company.value?.name || 'Job Portal'}`
      : `Profile Not Found - ${company.value?.name || 'Job Portal'}`,
  ),
});
</script>
