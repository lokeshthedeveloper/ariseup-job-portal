<template>
  <section
    v-if="isVisible"
    :class="[profile.pageBgClass, 'py-10 min-h-[75vh]', profile.fontClass]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-6']">
      <!-- Branded Employer Header Card -->
      <div class="p-6 flex flex-wrap items-center justify-between gap-4" :class="cardClass">
        <div class="flex items-center gap-4 min-w-0">
          <img
            v-if="employer?.logo_url"
            :src="employer.logo_url"
            :alt="employer.company_name || employer.fullname"
            class="w-12 h-12 rounded-xl object-cover border border-current/15 shrink-0"
          />
          <div
            v-else
            class="w-12 h-12 rounded-xl font-bold text-base flex items-center justify-center shrink-0"
            :class="profile.badgeClass"
          >
            {{ (employer?.company_name || employer?.fullname || 'EM').slice(0, 2).toUpperCase() }}
          </div>
          <div class="min-w-0">
            <span :class="profile.kickerClass">{{ headingText || 'Employer Workspace' }}</span>
            <h1
              class="text-xl sm:text-2xl truncate"
              :class="profile.headingClass"
              :style="headingStyle"
            >
              {{
                pageTitle || employer?.company_name || employer?.fullname || 'Employer Dashboard'
              }}
            </h1>
            <p
              class="text-xs sm:text-sm truncate"
              :class="profile.mutedTextClass"
              :style="subheadingStyle"
            >
              {{
                pageSubtitle ||
                `${employer?.email || ''} • ${(employer?.role_label || 'owner').replace(/_/g, ' ')}`
              }}
            </p>
          </div>
        </div>

        <nav v-if="sidebarPosition === 'top'" class="flex flex-wrap gap-2">
          <NuxtLink
            v-for="link in employerLinks"
            :key="link.to"
            :to="link.to"
            class="px-3.5 py-2 text-xs font-semibold transition"
            :class="route.path === link.to ? profile.primaryBtnClass : profile.outlineBtnClass"
          >
            {{ link.label }}
          </NuxtLink>
        </nav>
      </div>

      <!-- Content + Optional Side Nav -->
      <div
        class="grid gap-6"
        :class="
          sidebarPosition === 'top'
            ? 'grid-cols-1'
            : sidebarPosition === 'right'
              ? 'lg:grid-cols-[1fr_240px]'
              : 'lg:grid-cols-[240px_1fr]'
        "
      >
        <aside
          v-if="sidebarPosition !== 'top'"
          class="p-4 space-y-2 h-fit"
          :class="[cardClass, sidebarPosition === 'right' ? 'lg:order-2' : '']"
        >
          <p
            class="text-xs font-bold uppercase tracking-wider px-2 pb-2"
            :class="profile.mutedTextClass"
          >
            Recruiter Navigation
          </p>
          <nav class="flex flex-col gap-1">
            <NuxtLink
              v-for="link in employerLinks"
              :key="link.to"
              :to="link.to"
              class="px-3 py-2 text-xs font-semibold transition"
              :class="route.path === link.to ? profile.primaryBtnClass : profile.outlineBtnClass"
            >
              {{ link.label }}
            </NuxtLink>
          </nav>
        </aside>

        <div class="space-y-6 min-w-0">
          <slot
            :profile="profile"
            :card-class="cardClass"
            :input-class="inputClass"
            :button-class="buttonClass"
            :is-dark="isDark"
          />
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';

interface Props {
  pageTitle?: string;
  pageSubtitle?: string;
}

defineProps<Props>();

const route = useRoute();
const { employer } = useEmployerAuth();

const {
  isVisible,
  headingText,
  containerStyle,
  headingStyle,
  subheadingStyle,
  profile,
  cardClass,
  inputClass,
  buttonClass,
  containerClass,
  sidebarPosition,
  isDark,
} = useResolvedSectionTheme('employer-dashboard', {
  heading_text: 'Employer Workspace',
});

const employerLinks = computed(() => {
  const links = [
    { label: 'Overview', to: '/employer/dashboard' },
    { label: '+ Post Job', to: '/employer/jobs/create' },
    { label: 'My Jobs', to: '/employer/jobs' },
    { label: 'Applicants (ATS)', to: '/employer/candidates' },
    { label: 'Talent Search', to: '/employer/talent-search' },
    { label: 'Messages', to: '/chat' },
    { label: 'Company Profile', to: '/employer/profile' },
  ];
  if (!employer.value?.parent_employer_id) {
    links.splice(5, 0, { label: 'Team', to: '/employer/team' });
  }
  return links;
});
</script>
