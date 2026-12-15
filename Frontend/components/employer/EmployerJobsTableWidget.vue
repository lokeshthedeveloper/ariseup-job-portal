<template>
  <ThemeDataTable
    v-model:search-query="localSearch"
    v-model:sort-by="localSort"
    title="Recent Job Postings"
    subtitle="Live performance of your latest open roles."
    searchable
    search-placeholder="Filter title or mode..."
    :sort-options="[
      { label: 'Sort: Latest', value: 'latest' },
      { label: 'Sort: Most Viewed', value: 'views' },
    ]"
    :loading="loading"
    :is-empty="filteredJobs.length === 0"
    :skeleton-rows="3"
    empty-title="No matching jobs"
    :empty-description="
      localSearch
        ? 'Try clearing the search query to inspect all recent job postings.'
        : 'Create your first job opening to start receiving candidate applications.'
    "
    :empty-action-label="canCreateJob && !localSearch ? 'Create First Job' : ''"
    :empty-action-to="canCreateJob && !localSearch ? '/employer/jobs/create' : ''"
  >
    <template #toolbarActions>
      <div class="flex flex-wrap items-center gap-1.5">
        <NuxtLink
          to="/employer/candidates"
          class="px-3 py-1 text-xs"
          :class="profile.outlineBtnClass"
        >
          Applicants
        </NuxtLink>
        <NuxtLink
          v-if="canCreateJob"
          to="/employer/jobs/create"
          class="px-3 py-1 text-xs"
          :class="buttonClass"
        >
          + Post
        </NuxtLink>
      </div>
    </template>

    <template #headerAction>
      <ThemeViewAllLink to="/employer/jobs" label="View All" :count="totalCount" />
    </template>

    <template #head>
      <th class="py-3 px-6">Title</th>
      <th class="py-3 px-4">Type / Mode</th>
      <th class="py-3 px-4">Views</th>
      <th class="py-3 px-4">Status</th>
      <th class="py-3 px-6 text-right">Actions</th>
    </template>

    <tr v-for="job in filteredJobs" :key="job.id" :class="profile.tableRowClass">
      <td class="py-3.5 px-6 font-semibold" :class="profile.headingClass">
        {{ job.title }}
      </td>
      <td class="py-3.5 px-4 capitalize" :class="profile.bodyTextClass">
        {{ String(job.employment_type || '').replace(/_/g, ' ') }} &bull; {{ job.work_mode }}
      </td>
      <td class="py-3.5 px-4 tabular-nums" :class="profile.bodyTextClass">
        {{ job.views_count }}
      </td>
      <td class="py-3.5 px-4">
        <ThemeStatusBadge
          :label="job.status"
          :tone="job.status === 'active' ? 'success' : 'neutral'"
          dot
        />
      </td>
      <td class="py-3.5 px-6 text-right space-x-3 whitespace-nowrap">
        <NuxtLink
          :to="`/jobs/${job.slug}`"
          class="text-xs font-semibold hover:underline"
          :class="profile.isDark ? 'text-primary-400' : 'text-primary-600'"
        >
          Preview
        </NuxtLink>
        <NuxtLink
          :to="`/employer/jobs/${job.id}/edit`"
          class="px-2.5 py-1 text-xs inline-block"
          :class="buttonClass"
        >
          Edit
        </NuxtLink>
      </td>
    </tr>
  </ThemeDataTable>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import ThemeDataTable from '~/components/ui/ThemeDataTable.vue';
import ThemeStatusBadge from '~/components/ui/ThemeStatusBadge.vue';
import ThemeViewAllLink from '~/components/ui/ThemeViewAllLink.vue';

interface Props {
  jobs: Array<Record<string, any>>;
  loading?: boolean;
  totalCount?: number;
  canCreateJob?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  loading: false,
  totalCount: 0,
  canCreateJob: true,
});

const { profile, buttonClass } = useResolvedSectionTheme('employer-dashboard');

const localSearch = ref('');
const localSort = ref('latest');

const filteredJobs = computed(() => {
  const q = localSearch.value.trim().toLowerCase();
  const base = q
    ? (props.jobs || []).filter(
        (j) =>
          String(j.title || '')
            .toLowerCase()
            .includes(q) ||
          String(j.work_mode || '')
            .toLowerCase()
            .includes(q) ||
          String(j.status || '')
            .toLowerCase()
            .includes(q),
      )
    : [...(props.jobs || [])];

  if (localSort.value === 'views') {
    return [...base].sort((a, b) => Number(b.views_count || 0) - Number(a.views_count || 0));
  }
  return base;
});
</script>
