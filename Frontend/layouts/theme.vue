<template>
  <div
    ref="layoutRootRef"
    class="min-h-screen flex flex-col overflow-x-clip"
    :class="[`theme-${activeThemeSlug}`, profile.pageBgClass, profile.fontClass]"
    :style="layoutCssVars"
  >
    <div class="flex flex-col min-h-screen">
      <EmployeePortalHeader v-if="workspacePersona === 'employee'" />
      <EmployerPortalHeader v-else-if="workspacePersona === 'employer'" />
      <template v-else>
        <component :is="headerComponent" v-if="headerComponent" data-component="header" />
        <component :is="navComponent" v-if="navComponent" data-component="navigation" />
      </template>

      <div
        class="flex-grow flex flex-col lg:flex-row"
        :class="sidebarPosition === 'right' ? 'lg:flex-row-reverse' : ''"
        :style="
          !isWorkspaceRoute && isDirectHeroOverlay
            ? { marginTop: 'calc(-1 * var(--portal-hero-header-h, 0px))' }
            : {}
        "
      >
        <component
          :is="sidebarComponent"
          v-if="sidebarComponent && !isWorkspaceRoute"
          data-component="sidebar"
        />

        <main class="flex-1 min-w-0">
          <slot />
        </main>
      </div>

      <component :is="footerComponent" v-if="footerComponent" data-component="footer" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import EmployeePortalHeader from '~/components/portal/EmployeePortalHeader.vue';
import EmployerPortalHeader from '~/components/portal/EmployerPortalHeader.vue';
import { useComponentSettings } from '~/composables/useComponentSettings';
import { useThemeConfig } from '~/composables/useThemeConfig';
import {
  isEmployeeWorkspacePath,
  isEmployerWorkspacePath,
} from '~/composables/useWorkspaceNavigation';
import { getEstimatedHeaderHeight, getThemeProfile } from '~/utils/themeTokens';

const { themeSlug, resolveThemeComponent, isComponentVisible } = useThemeConfig();
const { token: employeeToken } = useEmployeeAuth();
const { token: employerToken } = useEmployerAuth();

const route = useRoute();
const workspacePersona = computed<'employee' | 'employer' | null>(() => {
  const path = route.path || '';
  if (isEmployerWorkspacePath(path, Boolean(employerToken.value))) {
    return 'employer';
  }
  if (isEmployeeWorkspacePath(path, Boolean(employeeToken.value), Boolean(employerToken.value))) {
    return 'employee';
  }
  return null;
});

const { resolvedThemeSlug: employeeThemeSlug } = useComponentSettings('employee-dashboard');
const { resolvedThemeSlug: employerThemeSlug } = useComponentSettings('employer-dashboard');

const activeThemeSlug = computed(() => {
  if (workspacePersona.value === 'employee') return employeeThemeSlug.value;
  if (workspacePersona.value === 'employer') return employerThemeSlug.value;
  return themeSlug.value;
});

const profile = computed(() => getThemeProfile(activeThemeSlug.value));

const { sidebarPosition: sidebarPosSetting } = useComponentSettings('sidebar');
const sidebarPosition = computed(() => (sidebarPosSetting.value === 'right' ? 'right' : 'left'));

const {
  resolvedThemeSlug: headerThemeSlug,
  headerHeight: headerHeightSetting,
  logoSize: headerLogoSize,
  isDirectHeroOverlay,
} = useComponentSettings('header');

const isHeaderScrolled = useState<boolean>('portalHeaderScrolled', () => false);
const layoutRootRef = ref<HTMLElement | null>(null);
const measuredHeaderHeightPx = ref<number | null>(null);

const layoutCssVars = computed(() => {
  const fallbackPx = getEstimatedHeaderHeight(
    headerThemeSlug.value,
    headerHeightSetting.value,
    headerLogoSize.value,
  );
  return {
    '--portal-hero-header-h': `${measuredHeaderHeightPx.value ?? fallbackPx}px`,
  };
});

let resizeObserver: ResizeObserver | null = null;
const updateScrolled = () => {
  isHeaderScrolled.value = typeof window !== 'undefined' && window.scrollY > 24;
};

onMounted(() => {
  updateScrolled();
  window.addEventListener('scroll', updateScrolled, { passive: true });

  const headerEl = layoutRootRef.value?.querySelector('header');
  if (headerEl && typeof ResizeObserver !== 'undefined') {
    const syncHeight = () => {
      const h = Math.ceil(headerEl.getBoundingClientRect().height);
      if (h > 0) measuredHeaderHeightPx.value = h;
    };
    syncHeight();
    resizeObserver = new ResizeObserver(syncHeight);
    resizeObserver.observe(headerEl);
  }
});

onBeforeUnmount(() => {
  if (typeof window !== 'undefined') {
    window.removeEventListener('scroll', updateScrolled);
  }
  resizeObserver?.disconnect();
  isHeaderScrolled.value = false;
});

const headerComponent = computed(() => {
  if (!isComponentVisible('header', true)) return null;
  return resolveThemeComponent('header');
});

const navComponent = computed(() => {
  if (!isComponentVisible('navigation', true)) return null;
  return resolveThemeComponent('navigation');
});

const sidebarComponent = computed(() => {
  if (!isComponentVisible('sidebar', true)) return null;
  return resolveThemeComponent('sidebar');
});

const isWorkspaceRoute = computed(() => {
  const path = route.path || '';
  if (workspacePersona.value !== null) return true;
  if (
    path.startsWith('/referral/') &&
    !path.startsWith('/referral/login') &&
    !path.startsWith('/referral/register')
  ) {
    return true;
  }
  return path === '/chat' || path === '/seeker/dashboard' || path === '/provider/dashboard';
});

const footerComponent = computed(() => {
  if (!isComponentVisible('footer', true)) return null;
  return resolveThemeComponent('footer');
});
</script>
