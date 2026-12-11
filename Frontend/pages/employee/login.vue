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
            <h2 :class="titleClass">Continue your session</h2>
          </div>
          <NuxtLink
            to="/employee/register"
            :class="linkClass"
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

        <div
          v-if="approvalNotice"
          class="mb-6 rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900"
        >
          {{ approvalNotice }}
        </div>

        <form class="space-y-5" @submit.prevent="submitLogin">
          <div>
            <label :class="labelClass">Email address</label>
            <input
              v-model="form.email"
              type="email"
              :class="inputClass"
              placeholder="you@company.com"
              required
            />
          </div>

          <div>
            <label :class="labelClass">Password</label>
            <input
              v-model="form.password"
              type="password"
              :class="inputClass"
              placeholder="Enter your password"
              required
            />
          </div>

          <div
            v-if="pendingActivation"
            class="rounded-2xl border border-sky-200 bg-sky-50 p-4 space-y-3"
          >
            <p class="text-sm text-sky-900">
              Your verified profile was found. Activate your profile on <strong>{{ company?.name }}</strong> to continue.
            </p>
            <button
              type="button"
              :class="buttonClass"
              :disabled="loading"
              @click="activateAndSignIn"
            >
              {{ loading ? "Activating..." : `Activate & Sign in to ${company?.name || 'Portal'}` }}
            </button>
          </div>

          <div
            v-else-if="profileChoices.length > 0"
            class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-3"
          >
            <p class="text-sm font-semibold text-slate-800">Select which profile to open:</p>
            <div class="space-y-2">
              <button
                v-for="choice in profileChoices"
                :key="choice.employee_profile_id"
                type="button"
                class="w-full text-left px-4 py-3 rounded-xl border border-slate-200 bg-white hover:border-primary-500 transition flex items-center justify-between"
                @click="selectProfile(choice.employee_profile_id)"
              >
                <span class="font-medium text-slate-900">{{ choice.headline }}</span>
                <span class="text-xs font-mono text-slate-500">{{ choice.employee_code }}</span>
              </button>
            </div>
          </div>

          <button
            v-else
            type="submit"
            :class="buttonClass"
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
import { computed, reactive, ref } from "vue";

definePageMeta({
  layout: false,
});

const route = useRoute();
const { company, themeSlug, getComponentPath, getThemeComponent } = useThemeConfig();
const { login, loading, authError, token } = useEmployeeAuth();

const safeRedirectTarget = computed(() => {
  const q = typeof route.query.redirect === "string" ? route.query.redirect : "";
  return q.startsWith("/") && !q.startsWith("//") ? q : "/employee/dashboard";
});

if (token.value) {
  await navigateTo(safeRedirectTarget.value);
}

const loginLayout = computed(() => {
  const path = getComponentPath("employee-login") || "default-theme.components.employee-login";
  return getThemeComponent(path) || getThemeComponent("default-theme.components.employee-login");
});

const inputClass = computed(() => {
  if (themeSlug.value === 'bold') {
    return 'w-full rounded-none border-4 border-primary-500 bg-white px-4 py-3 text-primary-950 font-bold uppercase shadow-[4px_4px_0px_0px_rgba(var(--color-secondary-500),1)] outline-none focus:translate-x-[2px] focus:translate-y-[2px] focus:shadow-none transition';
  } else if (themeSlug.value === 'classic') {
    return 'w-full rounded-none border-b-2 border-slate-300 bg-transparent px-2 py-3 text-slate-950 font-serif outline-none focus:border-primary-600 transition placeholder-slate-450';
  } else if (themeSlug.value === 'modern') {
    return 'w-full rounded-md border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 outline-none focus:bg-white focus:border-slate-800 transition';
  }
  return 'w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-primary-400 focus:ring-4 focus:ring-primary-100';
});

const labelClass = computed(() => {
  if (themeSlug.value === 'bold') {
    return 'mb-2 block text-xs font-black uppercase tracking-wider text-primary-700';
  } else if (themeSlug.value === 'classic') {
    return 'mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500 font-serif';
  }
  return 'mb-2 block text-sm font-medium text-slate-700';
});

const buttonClass = computed(() => {
  if (themeSlug.value === 'bold') {
    return 'inline-flex w-full items-center justify-center rounded-none border-4 border-primary-600 bg-secondary-500 px-5 py-3.5 text-sm font-black uppercase text-white shadow-[4px_4px_0px_0px_rgba(var(--color-primary-600),1)] hover:translate-x-[2px] hover:translate-y-[2px] hover:shadow-none transition disabled:opacity-50 disabled:cursor-not-allowed';
  } else if (themeSlug.value === 'classic') {
    return 'inline-flex w-full items-center justify-center rounded-none bg-primary-600 px-5 py-3.5 text-sm font-bold text-white hover:bg-primary-700 font-serif tracking-widest uppercase transition disabled:opacity-50';
  } else if (themeSlug.value === 'modern') {
    return 'inline-flex w-full items-center justify-center rounded-md bg-black px-5 py-3.5 text-sm font-medium text-white hover:bg-slate-900 transition disabled:opacity-50';
  }
  return 'inline-flex w-full items-center justify-center rounded-2xl bg-primary-600 px-5 py-3.5 text-sm font-semibold text-white transition hover:bg-primary-700 shadow-md hover:shadow-primary-500/25 disabled:opacity-50';
});

const linkClass = computed(() => {
  if (themeSlug.value === 'bold') {
    return 'rounded-none border-4 border-primary-500 bg-white px-4 py-2 text-sm font-black uppercase text-secondary-600 shadow-[4px_4px_0px_0px_rgba(var(--color-secondary-300),1)] hover:translate-x-[2px] hover:translate-y-[2px] hover:shadow-none transition';
  } else if (themeSlug.value === 'classic') {
    return 'text-sm font-semibold text-primary-600 hover:text-primary-700 font-serif underline underline-offset-4';
  } else if (themeSlug.value === 'modern') {
    return 'text-sm font-medium text-slate-600 hover:text-black hover:underline underline-offset-4 transition';
  }
  return 'rounded-full border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 transition hover:border-slate-300 hover:text-slate-900';
});

const titleClass = computed(() => {
  if (themeSlug.value === 'bold') {
    return 'mt-2 text-2xl font-black uppercase tracking-wider text-primary-700';
  } else if (themeSlug.value === 'classic') {
    return 'mt-2 text-2xl font-bold font-serif text-slate-900';
  }
  return 'mt-2 text-2xl font-semibold text-slate-900';
});

const form = reactive({
  email: "",
  password: "",
});
const pendingActivation = ref(false);
const approvalNotice = ref<string | null>(null);
const profileChoices = ref<Array<{
  employee_profile_id: number;
  employee_code: string;
  headline: string;
  public_slug: string;
}>>([]);

const handleLoginResponse = async (response: any) => {
  if (response?.requires_approval) {
    pendingActivation.value = false;
    approvalNotice.value =
      response?.message || "Your membership request is pending company administrator approval.";
    return;
  }

  if (response?.requires_profile_selection && response?.data?.profiles) {
    profileChoices.value = response.data.profiles;
    return;
  }

  await navigateTo(safeRedirectTarget.value);
};

const submitLogin = async () => {
  pendingActivation.value = false;
  approvalNotice.value = null;
  profileChoices.value = [];

  try {
    const response = await login({ ...form });
    await handleLoginResponse(response);
  } catch (err: any) {
    if (err?.data?.error_code === "ACCOUNT_NOT_LINKED_TO_PORTAL") {
      pendingActivation.value = true;
    }
  }
};

const activateAndSignIn = async () => {
  const response = await login({ ...form, activate_portal: true });
  await handleLoginResponse(response);
};

const selectProfile = async (employeeProfileId: number) => {
  const response = await login({ ...form, employee_profile_id: employeeProfileId });
  await handleLoginResponse(response);
};

useHead({
  title: "Employee Login",
});
</script>
