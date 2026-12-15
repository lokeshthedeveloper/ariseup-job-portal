<template>
  <EmployeeDashboardShell theme-slug="corporate-theme" :company="company" :employee="employee">
    <slot />
  </EmployeeDashboardShell>
</template>

<script setup lang="ts">
import EmployeeDashboardShell from '~/components/portal/EmployeeDashboardShell.vue';

defineProps<{
  company?: { name?: string | null; website?: string | null } | null;
  employee?: Record<string, any> | null;
}>();
</script>
