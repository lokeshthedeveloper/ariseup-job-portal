<template>
  <section :class="[profile.pageBgClass, 'py-8 md:py-12 min-h-[75vh]', profile.fontClass]">
    <div :class="[containerClass, maxWidthClass, 'space-y-6']">
      <!-- Optional Persona Quick Workspace Nav -->
      <nav
        v-if="workspaceLinks.length > 0"
        class="flex flex-wrap items-center gap-2 p-2"
        :class="profile.surfaceClass"
      >
        <NuxtLink
          v-for="item in workspaceLinks"
          :key="item.to"
          :to="item.to"
          class="px-3.5 py-2 text-xs transition"
          :class="route.path === item.to ? profile.navActiveClass : profile.navInactiveClass"
        >
          {{ item.label }}
        </NuxtLink>
      </nav>

      <PortalPageHeader
        v-if="title"
        :title="title"
        :subtitle="subtitle"
        :kicker="kicker"
        :breadcrumbs="breadcrumbs"
      >
        <template v-if="$slots['header-actions']" #actions>
          <slot name="header-actions" />
        </template>
      </PortalPageHeader>

      <slot
        :profile="profile"
        :card-class="cardClass"
        :input-class="profile.inputClass"
        :select-class="profile.selectClass"
        :textarea-class="profile.textareaClass"
        :primary-btn-class="profile.primaryBtnClass"
        :outline-btn-class="profile.outlineBtnClass"
        :sub-panel-class="profile.subPanelClass"
        :is-dark="profile.isDark"
      />
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import PortalPageHeader from '~/components/ui/PortalPageHeader.vue';
import type { BreadcrumbItem } from '~/components/website/shared/ThemeBreadcrumb.vue';
import { getCardVariantClass, getLayoutContainerClass, getThemeProfile } from '~/utils/themeTokens';

interface Props {
  title?: string;
  subtitle?: string;
  kicker?: string;
  narrow?: boolean;
  persona?: 'employee' | 'referral' | 'none';
  breadcrumbs?: BreadcrumbItem[];
}

const props = withDefaults(defineProps<Props>(), {
  title: '',
  subtitle: '',
  kicker: '',
  narrow: false,
  persona: 'none',
  breadcrumbs: undefined,
});

const route = useRoute();
const { themeSlug, layoutStructure } = useThemeConfig();
const profile = computed(() => getThemeProfile(themeSlug.value));
const cardClass = computed(() => getCardVariantClass(undefined, themeSlug.value));
const containerClass = computed(() =>
  getLayoutContainerClass(layoutStructure.value, props.narrow ? 'narrow' : 'standard'),
);
const maxWidthClass = computed(() => (props.narrow ? 'max-w-4xl' : ''));

const workspaceLinks = computed(() => {
  if (props.persona === 'employee') {
    return [
      { label: 'Overview', to: '/employee/dashboard' },
      { label: 'Candidate Profile', to: '/employee/profile' },
      { label: 'Resume Builder', to: '/employee/resume-builder' },
      { label: 'Browse Jobs', to: '/jobs' },
      { label: 'Messages', to: '/chat' },
    ];
  }
  if (props.persona === 'referral') {
    return [
      { label: 'Partner Overview', to: '/referral/dashboard' },
      { label: 'Referral Links & Campaigns', to: '/referral/links' },
      { label: 'Earnings & Payouts', to: '/referral/earnings' },
    ];
  }
  return [];
});
</script>
