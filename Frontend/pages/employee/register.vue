<template>
  <NuxtLayout name="theme">
    <component
      :is="registrationLayout"
      :company="company"
      title="Create your employee account"
      subtitle="Register directly inside your company-branded job portal and continue into a personalized employee dashboard."
    >
      <div>
        <div class="mb-8 flex items-start justify-between gap-4">
          <div>
            <p class="text-sm font-medium text-slate-500">Employee registration</p>
            <h2 class="mt-2 text-2xl font-semibold text-slate-900">Start your profile</h2>
          </div>
          <NuxtLink
            to="/employee/login"
            class="rounded-full border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 transition hover:border-slate-300 hover:text-slate-900"
          >
            Already registered?
          </NuxtLink>
        </div>

        <div
          v-if="authError"
          class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"
        >
          {{ authError }}
        </div>

        <form class="space-y-5" @submit.prevent="submitRegistration">
          <div>
            <label class="mb-2 block text-sm font-medium text-slate-700">Full name</label>
            <input
              v-model="form.fullname"
              type="text"
              class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-sky-400 focus:ring-4 focus:ring-sky-100"
              placeholder="Enter your full name"
              required
            />
          </div>

          <div class="grid gap-5 md:grid-cols-2">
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
              <label class="mb-2 block text-sm font-medium text-slate-700">Mobile number</label>
              <input
                v-model="form.mobileNumber"
                type="tel"
                class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-sky-400 focus:ring-4 focus:ring-sky-100"
                placeholder="+91 9876543210"
                required
              />
            </div>
          </div>

          <div class="grid gap-5 md:grid-cols-2">
            <div>
              <label class="mb-2 block text-sm font-medium text-slate-700">Password</label>
              <input
                v-model="form.password"
                type="password"
                class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-sky-400 focus:ring-4 focus:ring-sky-100"
                placeholder="Minimum 8 characters"
                required
              />
            </div>
            <div>
              <label class="mb-2 block text-sm font-medium text-slate-700">Confirm password</label>
              <input
                v-model="form.password_confirmation"
                type="password"
                class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-sky-400 focus:ring-4 focus:ring-sky-100"
                placeholder="Repeat password"
                required
              />
            </div>
          </div>

          <button
            type="submit"
            class="inline-flex w-full items-center justify-center rounded-2xl bg-slate-900 px-5 py-3.5 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-70"
            :disabled="loading"
          >
            {{ loading ? "Creating account..." : "Create employee account" }}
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
const { register, loading, authError, token } = useEmployeeAuth();

if (token.value) {
  await navigateTo("/employee/dashboard");
}

const registrationLayout = computed(() =>
  defineAsyncComponent(() =>
    import(
      `~/components/themes/${
        getComponentTheme("employee-registration") || "default-theme"
      }/EmployeeRegistration.vue`
    ).catch(() =>
      import("~/components/themes/default-theme/EmployeeRegistration.vue")
    )
  )
);

const form = reactive({
  fullname: "",
  email: "",
  password: "",
  password_confirmation: "",
  mobileNumber: "",
});

const submitRegistration = async () => {
  await register({ ...form });
  await navigateTo("/employee/dashboard");
};

useHead({
  title: "Employee Registration",
});
</script>
