<template>
  <NuxtLayout name="theme">
    <component :is="dashboardLayout" :company="employee?.company" :employee="employee">
      <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <article
          v-for="card in statCards"
          :key="card.key"
          class="rounded-[1.5rem] border border-slate-200 bg-white p-5 shadow-lg shadow-slate-100/80"
        >
          <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-500">
            {{ card.label }}
          </p>
          <p class="mt-3 text-3xl font-semibold text-slate-900">{{ card.value }}</p>
          <p class="mt-2 text-sm text-slate-500">{{ card.caption }}</p>
        </article>
      </div>

      <div class="grid gap-6 lg:grid-cols-[1.15fr_0.85fr]">
        <section class="rounded-[1.75rem] border border-slate-200 bg-white p-6 shadow-lg shadow-slate-100/80">
          <p class="text-sm font-semibold uppercase tracking-[0.24em] text-slate-500">Next steps</p>
          <div class="mt-5 space-y-4">
            <div class="rounded-2xl bg-slate-50 p-4">
              <h3 class="text-lg font-semibold text-slate-900">Complete your profile</h3>
              <p class="mt-2 text-sm leading-6 text-slate-600">
                Add resume details, work history, and preferences so the portal can personalize jobs for you.
              </p>
            </div>
            <div class="rounded-2xl bg-sky-50 p-4">
              <h3 class="text-lg font-semibold text-slate-900">Review recommended openings</h3>
              <p class="mt-2 text-sm leading-6 text-slate-600">
                Your employer portal can now surface roles, saved jobs, and application progress on this dashboard.
              </p>
            </div>
          </div>
        </section>

        <section class="rounded-[1.75rem] border border-slate-200 bg-white p-6 shadow-lg shadow-slate-100/80">
          <p class="text-sm font-semibold uppercase tracking-[0.24em] text-slate-500">Portal details</p>
          <dl class="mt-5 space-y-4 text-sm text-slate-600">
            <div>
              <dt class="font-medium text-slate-500">Employee name</dt>
              <dd class="mt-1 text-base font-semibold text-slate-900">{{ employee?.fullname }}</dd>
            </div>
            <div>
              <dt class="font-medium text-slate-500">Email</dt>
              <dd class="mt-1 break-all text-base font-semibold text-slate-900">{{ employee?.email }}</dd>
            </div>
            <div>
              <dt class="font-medium text-slate-500">Mobile number</dt>
              <dd class="mt-1 text-base font-semibold text-slate-900">{{ employee?.mobile_number }}</dd>
            </div>
            <div>
              <dt class="font-medium text-slate-500">Domain</dt>
              <dd class="mt-1 break-all text-base font-semibold text-slate-900">
                {{ portalInfo?.companyWebsite || employee?.company?.website || "Custom domain" }}
              </dd>
            </div>
          </dl>

          <button
            type="button"
            class="mt-6 inline-flex w-full items-center justify-center rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800"
            @click="handleLogout"
          >
            Logout
          </button>
        </section>
      </div>
    </component>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, defineAsyncComponent } from "vue";

definePageMeta({
  layout: false,
  middleware: ["employee-auth"],
});

const { getComponentTheme } = useThemeConfig();
const { employee, dashboardStats, portalInfo, fetchDashboard, logout } = useEmployeeAuth();

await fetchDashboard();

const dashboardLayout = computed(() =>
  defineAsyncComponent(() =>
    import(
      `~/components/themes/${
        getComponentTheme("employee-dashboard") || "default-theme"
      }/EmployeeDashboard.vue`
    ).catch(() =>
      import("~/components/themes/default-theme/EmployeeDashboard.vue")
    )
  )
);

const statCards = computed(() => [
  {
    key: "profileCompletion",
    label: "Profile completion",
    value: `${dashboardStats.value?.profileCompletion || 0}%`,
    caption: "Keep your account ready for faster applications.",
  },
  {
    key: "recommendedJobs",
    label: "Recommended jobs",
    value: dashboardStats.value?.recommendedJobs || 0,
    caption: "Fresh matches based on your company portal.",
  },
  {
    key: "savedJobs",
    label: "Saved jobs",
    value: dashboardStats.value?.savedJobs || 0,
    caption: "Shortlisted opportunities across the portal.",
  },
  {
    key: "applications",
    label: "Applications",
    value: dashboardStats.value?.applications || 0,
    caption: "Track the roles you have already pursued.",
  },
]);

const handleLogout = async () => {
  await logout();
  await navigateTo("/employee/login");
};

useHead({
  title: "Employee Dashboard",
});
</script>
