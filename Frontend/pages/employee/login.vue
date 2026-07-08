<template>
  <NuxtLayout name="theme">
    <component
      :is="loginLayout"
      :company="company"
      title="Welcome back to your employee portal"
      subtitle="Sign in on your company domain to continue with the dashboard selected by your employer."
    >
      <div>
        <div class="mb-8 flex items-start justify-between gap-4">
          <div>
            <p class="text-sm font-medium text-slate-500">Employee login</p>
            <h2 class="mt-2 text-2xl font-semibold text-slate-900">Continue your session</h2>
          </div>
          <NuxtLink
            to="/employee/register"
            class="rounded-full border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 transition hover:border-slate-300 hover:text-slate-900"
          >
            Create account
          </NuxtLink>
        </div>

        <div
          v-if="authError"
          class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"
        >
          {{ authError }}
        </div>

        <form class="space-y-5" @submit.prevent="submitLogin">
          <div>
            <label class="mb-2 block text-sm font-medium text-slate-700">Email address</label>
            <input
              v-model="form.email"
              type="email"
              class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-sky-400 focus:ring-4 focus:ring-sky-100"
              placeholder="you@company.com"
              required
            />
          </div>

          <div>
            <label class="mb-2 block text-sm font-medium text-slate-700">Password</label>
            <input
              v-model="form.password"
              type="password"
              class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-sky-400 focus:ring-4 focus:ring-sky-100"
              placeholder="Enter your password"
              required
            />
          </div>

          <button
            type="submit"
            class="inline-flex w-full items-center justify-center rounded-2xl bg-slate-900 px-5 py-3.5 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-70"
            :disabled="loading"
          >
            {{ loading ? "Signing in..." : "Sign in" }}
          </button>
        </form>
      </div>
    </component>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, defineAsyncComponent, reactive } from "vue";

definePageMeta({
  layout: false,
});

const { company, getComponentTheme } = useThemeConfig();
const { login, loading, authError, token } = useEmployeeAuth();

if (token.value) {
  await navigateTo("/employee/dashboard");
}

const loginLayout = computed(() =>
  defineAsyncComponent(() =>
    import(
      `~/components/themes/${
        getComponentTheme("employee-login") || "default-theme"
      }/EmployeeLogin.vue`
    ).catch(() =>
      import("~/components/themes/default-theme/EmployeeLogin.vue")
    )
  )
);

const form = reactive({
  email: "",
  password: "",
});

const submitLogin = async () => {
  await login({ ...form });
  await navigateTo("/employee/dashboard");
};

useHead({
  title: "Employee Login",
});
</script>
