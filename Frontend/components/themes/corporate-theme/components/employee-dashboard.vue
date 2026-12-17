<template>
  <EmployeeDashboardShell
    theme-slug="corporate-theme"
    :company="company"
    :employee="employee"
    :page-title="pageTitle"
    :page-subtitle="pageSubtitle"
    :kicker="kicker"
    :show-welcome-card="showWelcomeCard"
  >
    <template v-if="$slots['header-actions']" #header-actions>
      <slot name="header-actions" />
    </template>
    <template #default="slotProps">
      <slot v-bind="slotProps" />
    </template>
  </EmployeeDashboardShell>
</template>

<script setup lang="ts">
import EmployeeDashboardShell from '~/components/portal/EmployeeDashboardShell.vue';

withDefaults(
  defineProps<{
    company?: { name?: string | null; website?: string | null } | null;
    employee?: Record<string, any> | null;
    pageTitle?: string;
    pageSubtitle?: string;
    kicker?: string;
    showWelcomeCard?: boolean;
  }>(),
  { showWelcomeCard: true },
);
</script>
