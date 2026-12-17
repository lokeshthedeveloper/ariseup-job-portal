<template>
  <NuxtLayout name="theme">
    <div
      :class="[
        themeProfile.pageBgClass,
        spacingClass,
        themeProfile.fontClass,
        sectionFrameClass,
        'min-h-[75vh]',
      ]"
    >
      <div :class="containerClass">
        <div v-if="pending" class="p-8 animate-pulse space-y-4" :class="cardClass">
          <div class="h-8 bg-current opacity-15 rounded w-1/2" />
          <div class="h-4 bg-current opacity-10 rounded w-1/3" />
          <div class="h-28 bg-current opacity-10 rounded" />
        </div>

        <div
          v-else-if="profile"
          class="overflow-hidden"
          :class="[cardClass, wrapperClasses]"
          :style="cardSurfaceStyle"
        >
          <div class="p-8 border-b" :class="[themeProfile.dividerClass, headerClasses]">
            <div class="flex flex-wrap items-start justify-between gap-4">
              <div class="space-y-2">
                <span
                  class="inline-block px-3 py-1 text-xs font-bold uppercase tracking-wider"
                  :class="themeProfile.badgeClass"
                >
                  {{ profile.industry || 'Candidate Portfolio' }}
                </span>
                <h1 class="text-3xl" :class="themeProfile.headingClass" :style="headingStyle">
                  {{ profile.fullname }}
                </h1>
                <p class="text-base font-medium" :class="themeProfile.bodyTextClass">
                  {{ profile.headline || 'Open to Opportunities' }}
                </p>
                <div class="flex flex-wrap gap-3 text-xs pt-1" :class="themeProfile.mutedTextClass">
                  <span v-if="profile.location">{{ profile.location }}</span>
                  <span>
                    {{ profile.total_experience_years || 0 }}y
                    {{ profile.total_experience_months || 0 }}m Experience
                  </span>
                  <span
                    v-if="profile.availability_status"
                    class="text-emerald-600 font-semibold capitalize"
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
                  class="px-5 py-2.5 text-sm"
                  :class="buttonClass"
                >
                  Download Resume
                </a>
                <span
                  v-if="profile.is_contact_protected"
                  class="px-3 py-1 rounded-full bg-amber-500/15 text-amber-600 text-xs font-semibold"
                >
                  Private Contact Mode
                </span>
                <div
                  v-if="profile.qr_code_token"
                  class="text-[11px] font-mono"
                  :class="themeProfile.mutedTextClass"
                >
                  Verified Profile Badge: {{ profile.qr_code_token.slice(0, 10) }}
                </div>
              </div>
            </div>

            <div
              v-if="profile.email || profile.mobile_number"
              class="flex flex-wrap gap-4 mt-4 pt-4 border-t text-sm"
              :class="[themeProfile.dividerClass, themeProfile.bodyTextClass]"
            >
              <span v-if="profile.email">Email: {{ profile.email }}</span>
              <span v-if="profile.mobile_number">Phone: {{ profile.mobile_number }}</span>
            </div>
          </div>

          <div class="p-8 space-y-8">
            <section v-if="profile.summary" class="space-y-2">
              <h2
                class="text-sm font-bold uppercase tracking-wider"
                :class="themeProfile.mutedTextClass"
              >
                About
              </h2>
              <p
                class="text-sm leading-relaxed whitespace-pre-line"
                :class="themeProfile.bodyTextClass"
              >
                {{ profile.summary }}
              </p>
            </section>

            <section v-if="profile.skills && profile.skills.length > 0" class="space-y-3">
              <h2
                class="text-sm font-bold uppercase tracking-wider"
                :class="themeProfile.mutedTextClass"
              >
                Core Skills
              </h2>
              <div class="flex flex-wrap gap-2">
                <span
                  v-for="(sk, idx) in profile.skills"
                  :key="idx"
                  class="px-3 py-1 text-xs font-semibold"
                  :class="themeProfile.badgeClass"
                >
                  {{ sk.skill_name
                  }}<template v-if="sk.experience_years">
                    &bull; {{ sk.experience_years }}y</template
                  >
                </span>
              </div>
            </section>

            <section v-if="profile.employments && profile.employments.length > 0" class="space-y-4">
              <h2
                class="text-sm font-bold uppercase tracking-wider"
                :class="themeProfile.mutedTextClass"
              >
                Work Experience
              </h2>
              <div class="space-y-4">
                <div
                  v-for="(emp, idx) in profile.employments"
                  :key="idx"
                  class="border-l-2 border-primary-500/40 pl-4 space-y-1"
                >
                  <h3 :class="themeProfile.headingClass">{{ emp.designation_name }}</h3>
                  <p class="text-sm font-medium" :class="themeProfile.bodyTextClass">
                    {{ emp.organization_name }}
                  </p>
                  <p
                    v-if="emp.start_date || emp.end_date"
                    class="text-xs"
                    :class="themeProfile.mutedTextClass"
                  >
                    {{ emp.start_date ? String(emp.start_date).slice(0, 10) : '' }} &mdash;
                    {{ emp.end_date ? String(emp.end_date).slice(0, 10) : 'Present' }}
                  </p>
                  <p
                    v-if="emp.job_description"
                    class="text-sm pt-1"
                    :class="themeProfile.mutedTextClass"
                  >
                    {{ emp.job_description }}
                  </p>
                </div>
              </div>
            </section>

            <section v-if="profile.projects && profile.projects.length > 0" class="space-y-3">
              <h2
                class="text-sm font-bold uppercase tracking-wider"
                :class="themeProfile.mutedTextClass"
              >
                Highlighted Projects
              </h2>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div
                  v-for="(proj, idx) in profile.projects"
                  :key="idx"
                  class="p-4 border rounded-xl space-y-1"
                  :class="themeProfile.dividerClass"
                >
                  <h3 :class="themeProfile.headingClass">{{ proj.project_title }}</h3>
                  <p v-if="proj.technologies_used" class="text-xs text-primary-600 font-medium">
                    {{ proj.technologies_used }}
                  </p>
                  <p
                    v-if="proj.project_details"
                    class="text-xs"
                    :class="themeProfile.bodyTextClass"
                  >
                    {{ proj.project_details }}
                  </p>
                  <a
                    v-if="proj.project_url"
                    :href="proj.project_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-block text-xs font-semibold text-primary-600 hover:underline pt-1"
                  >
                    Project Link &rarr;
                  </a>
                </div>
              </div>
            </section>

            <section v-if="profile.educations && profile.educations.length > 0" class="space-y-3">
              <h2
                class="text-sm font-bold uppercase tracking-wider"
                :class="themeProfile.mutedTextClass"
              >
                Education
              </h2>
              <div class="space-y-2">
                <div v-for="(ed, idx) in profile.educations" :key="idx" class="text-sm">
                  <span :class="themeProfile.headingClass">{{ ed.course_name }}</span>
                  <span v-if="ed.specialization_name" :class="themeProfile.bodyTextClass">
                    ({{ ed.specialization_name }})
                  </span>
                  <div class="text-xs" :class="themeProfile.mutedTextClass">
                    {{ ed.institute_name }}
                    <span v-if="ed.completion_year">&bull; {{ ed.completion_year }}</span>
                  </div>
                </div>
              </div>
            </section>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">
              <section v-if="profile.languages && profile.languages.length > 0" class="space-y-2">
                <h2
                  class="text-sm font-bold uppercase tracking-wider"
                  :class="themeProfile.mutedTextClass"
                >
                  Languages
                </h2>
                <div class="flex flex-wrap gap-2">
                  <span
                    v-for="(lg, idx) in profile.languages"
                    :key="idx"
                    class="px-3 py-1 text-xs font-medium"
                    :class="themeProfile.badgeClass"
                  >
                    {{ lg.language_name }} ({{ lg.proficiency }})
                  </span>
                </div>
              </section>
              <section
                v-if="profile.online_profiles && profile.online_profiles.length > 0"
                class="space-y-2"
              >
                <h2
                  class="text-sm font-bold uppercase tracking-wider"
                  :class="themeProfile.mutedTextClass"
                >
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
                    {{ link.platform }} &rarr;
                  </a>
                </div>
              </section>
            </div>
          </div>
        </div>

        <ThemeEmptyState
          v-else
          :theme-slug="resolvedThemeSlug"
          title="Candidate Profile Not Found"
          :description="`This profile is private or does not exist on ${company?.name || 'this portal'}.`"
          action-label="Return Home"
          action-to="/"
        />
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { setResponseStatus } from 'h3';
import ThemeEmptyState from '~/components/website/shared/ThemeEmptyState.vue';
import { getCurrentHostname, portalFetch } from '~/utils/api';

const props = defineProps({
  slug: {
    type: String,
    required: true,
  },
});

const { company } = useThemeConfig();

const {
  themeSlug: resolvedThemeSlug,
  profile: themeProfile,
  cardClass,
  cardSurfaceStyle,
  buttonClass,
  containerClass,
  sectionFrameClass,
  spacingClass,
  headingStyle,
} = useResolvedSectionTheme('candidate-profile');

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
  if (layout === 'modern') return 'ring-1 ring-primary-400';
  if (layout === 'creative') return 'border-2 border-primary-400';
  return '';
});

const headerClasses = computed(() => {
  const layout = profile.value?.public_layout || 'classic';
  if (layout === 'modern' || layout === 'creative') {
    return themeProfile.value.isDark
      ? 'bg-gradient-to-r from-primary-950/60 to-slate-900'
      : 'bg-gradient-to-r from-primary-50/70 to-transparent';
  }
  return '';
});

useHead({
  title: computed(() =>
    profile.value
      ? `${profile.value.fullname} - ${profile.value.headline || 'Candidate Profile'} | ${company.value?.name || 'Job Portal'}`
      : `Profile Not Found - ${company.value?.name || 'Job Portal'}`,
  ),
});
</script>
