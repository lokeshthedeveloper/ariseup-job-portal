<template>
  <NuxtLayout name="theme">
    <div class="py-10 bg-slate-50 min-h-[75vh]">
      <div class="container mx-auto px-4 max-w-6xl space-y-6">
        <div
          class="flex flex-wrap items-center justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200 shadow-xs"
        >
          <div>
            <h1 class="text-2xl font-extrabold text-slate-900">
              Resume Search, Unlock &amp; Recruiter Wallet
            </h1>
            <p class="text-sm text-slate-600">
              Search internal tenant candidates or cross-company Talent Network profiles with
              privacy and credit governance.
            </p>
          </div>
          <div class="flex flex-wrap gap-2">
            <NuxtLink
              to="/employer/candidates"
              class="px-4 py-2 bg-white border border-slate-300 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-50"
            >
              Applicants (ATS)
            </NuxtLink>
            <NuxtLink
              to="/employer/dashboard"
              class="px-4 py-2 bg-white border border-slate-300 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-50"
            >
              ← Dashboard
            </NuxtLink>
          </div>
        </div>

        <div
          v-if="statusMsg"
          class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium"
        >
          {{ statusMsg }}
        </div>
        <div
          v-if="errorMsg"
          class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm font-medium"
        >
          {{ errorMsg }}
        </div>

        <!-- Recruiter Wallet Card -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
          <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
              <h2 class="text-base font-bold text-slate-900">Your Recruiter Credit Wallet</h2>
              <p class="text-xs text-slate-600">
                Resume Credits:
                <strong class="text-primary-600">{{ wallet.total_credits ?? 0 }}</strong>
                (Allocated: {{ wallet.allocated_company_credits ?? 0 }} • Purchased:
                {{ wallet.self_purchased_credits ?? 0 }} • Reward: {{ wallet.reward_credits ?? 0 }})
                • Email Credits: <strong>{{ wallet.email_credits ?? 0 }}</strong> • SMS Credits:
                <strong>{{ wallet.sms_credits ?? 0 }}</strong>
              </p>
            </div>
            <form @submit.prevent="topUpWallet" class="flex flex-wrap items-center gap-2">
              <select
                v-model="topUpForm.credit_unit"
                class="px-3 py-1.5 border border-slate-300 rounded-xl text-xs bg-white"
              >
                <option value="resume">Resume Credits</option>
                <option value="email">Email Credits</option>
                <option value="sms">SMS Credits</option>
              </select>
              <input
                v-model.number="topUpForm.amount"
                type="number"
                min="1"
                max="5000"
                required
                class="w-24 px-3 py-1.5 border border-slate-300 rounded-xl text-xs"
              />
              <button
                type="submit"
                class="px-3.5 py-1.5 bg-slate-900 text-white rounded-xl text-xs font-semibold cursor-pointer"
              >
                + Top Up
              </button>
            </form>
          </div>
          <div
            v-if="expiringLots.length"
            class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2"
          >
            Next expiring allocation: <strong>{{ expiringLots[0].remaining_amount }}</strong>
            {{ expiringLots[0].credit_unit }} credits
            <span v-if="expiringLots[0].expires_at">
              on {{ new Date(expiringLots[0].expires_at).toLocaleDateString() }}</span
            >.
          </div>
        </div>

        <!-- Search Mode & Filter Bar -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
          <div class="flex flex-wrap items-center gap-2">
            <button
              type="button"
              @click="switchMode('internal')"
              class="px-4 py-2 rounded-xl text-sm font-semibold cursor-pointer"
              :class="
                searchMode === 'internal'
                  ? 'bg-slate-900 text-white'
                  : 'bg-slate-100 text-slate-700'
              "
            >
              Internal Candidate Pool
            </button>
            <button
              type="button"
              @click="switchMode('network')"
              class="px-4 py-2 rounded-xl text-sm font-semibold cursor-pointer"
              :class="
                searchMode === 'network'
                  ? 'bg-indigo-600 text-white'
                  : 'bg-indigo-50 text-indigo-700'
              "
            >
              Cross-Company Talent Network
            </button>
          </div>

          <form @submit.prevent="runSearch" class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <input
              v-model="query.q"
              type="text"
              placeholder="Skills, headline, or candidate name..."
              class="md:col-span-2 px-3 py-2 border border-slate-300 rounded-xl text-sm"
            />
            <input
              v-model.number="query.min_exp"
              type="number"
              min="0"
              max="40"
              placeholder="Min Years Experience"
              class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
            />
            <button
              type="submit"
              class="px-4 py-2 bg-primary-600 text-white rounded-xl text-sm font-semibold cursor-pointer"
            >
              {{ loading ? 'Searching...' : 'Search Resumes' }}
            </button>
          </form>
        </div>

        <!-- Candidate Results -->
        <div
          v-if="candidates.length === 0 && !loading"
          class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500"
        >
          No candidate profiles matched your search filters.
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div
            v-for="cand in candidates"
            :key="cand.company_employee_id"
            class="bg-white rounded-2xl border p-5 shadow-xs space-y-3"
            :class="
              cand.is_cross_company ? 'border-indigo-200 bg-indigo-50/20' : 'border-slate-200'
            "
          >
            <div class="flex items-start justify-between gap-2">
              <div>
                <div class="flex items-center gap-2 flex-wrap">
                  <h3 class="font-bold text-slate-900">
                    {{
                      cand.display_name || cand.fullname || 'Candidate #' + cand.company_employee_id
                    }}
                  </h3>
                  <span
                    class="px-2 py-0.5 rounded-full text-[11px] font-semibold"
                    :class="
                      cand.is_cross_company
                        ? 'bg-indigo-100 text-indigo-800'
                        : 'bg-slate-100 text-slate-700'
                    "
                  >
                    {{ cand.is_cross_company ? 'Talent Network (External)' : 'Internal Pool' }}
                  </span>
                </div>
                <p class="text-xs text-slate-600 mt-0.5">
                  {{ cand.headline || 'Profile' }} • {{ cand.total_experience_years ?? 0 }} yrs exp
                </p>
                <p v-if="cand.source_company_name" class="text-[11px] text-indigo-700 font-medium">
                  Source Portal: {{ cand.source_company_name }}
                </p>
              </div>
              <span
                class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold"
                :class="
                  cand.is_unlocked ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800'
                "
              >
                {{ cand.is_unlocked ? 'Unlocked' : 'Locked Preview' }}
              </span>
            </div>

            <div
              class="text-xs text-slate-700 bg-slate-50 border border-slate-200 rounded-xl p-3 space-y-1"
            >
              <div>
                Email: <strong>{{ cand.email || 'Masked' }}</strong>
              </div>
              <div>
                Mobile: <strong>{{ cand.mobile_number || 'Masked' }}</strong>
              </div>
              <div v-if="cand.resume_url">
                Resume:
                <a
                  :href="cand.resume_url"
                  target="_blank"
                  class="text-primary-600 font-semibold hover:underline"
                  >Download Resume</a
                >
              </div>
            </div>

            <div class="flex flex-wrap gap-2">
              <button
                v-if="!cand.is_unlocked"
                type="button"
                @click="unlockCandidate(cand.company_employee_id)"
                class="px-3.5 py-1.5 bg-primary-600 text-white rounded-xl text-xs font-semibold cursor-pointer"
              >
                Unlock Resume
              </button>
              <template v-else>
                <button
                  type="button"
                  @click="revealAction(cand.company_employee_id, 'view_email')"
                  class="px-3 py-1.5 bg-white border border-slate-300 rounded-xl text-xs font-semibold cursor-pointer"
                >
                  Reveal Email
                </button>
                <button
                  type="button"
                  @click="revealAction(cand.company_employee_id, 'view_mobile')"
                  class="px-3 py-1.5 bg-white border border-slate-300 rounded-xl text-xs font-semibold cursor-pointer"
                >
                  Reveal Mobile
                </button>
                <button
                  type="button"
                  @click="revealAction(cand.company_employee_id, 'download_resume')"
                  class="px-3 py-1.5 bg-white border border-slate-300 rounded-xl text-xs font-semibold cursor-pointer"
                >
                  Download Link
                </button>
                <button
                  type="button"
                  @click="sendComm(cand.company_employee_id, 'email')"
                  class="px-3 py-1.5 bg-emerald-600 text-white rounded-xl text-xs font-semibold cursor-pointer"
                >
                  Send Email
                </button>
                <button
                  type="button"
                  @click="sendComm(cand.company_employee_id, 'sms')"
                  class="px-3 py-1.5 bg-slate-800 text-white rounded-xl text-xs font-semibold cursor-pointer"
                >
                  Send SMS
                </button>
              </template>
            </div>
          </div>
        </div>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { portalFetch } from '~/utils/api';

const { company } = useThemeConfig();
const { token } = useEmployerAuth();

definePageMeta({
  layout: false,
  middleware: 'employer-auth',
});

const wallet = ref<Record<string, any>>({});
const expiringLots = ref<Array<Record<string, any>>>([]);
const candidates = ref<Array<Record<string, any>>>([]);
const searchMode = ref<'internal' | 'network'>('internal');
const loading = ref(false);
const statusMsg = ref<string | null>(null);
const errorMsg = ref<string | null>(null);

const query = reactive({ q: '', min_exp: null as number | null });
const topUpForm = reactive({ credit_unit: 'resume', amount: 10 });

const loadWallet = async () => {
  try {
    const res = await portalFetch<any>('/api/employer/wallet', { token: token.value });
    wallet.value = res?.data?.personal_wallet || {};
    expiringLots.value = res?.data?.expiring_lots || [];
  } catch {
    wallet.value = {};
  }
};

const runSearch = async () => {
  loading.value = true;
  errorMsg.value = null;
  try {
    const endpoint =
      searchMode.value === 'network'
        ? '/api/employer/candidates/network'
        : '/api/employer/candidates/internal';
    const params: Record<string, any> = {};
    if (query.q) params.q = query.q;
    if (query.min_exp !== null && query.min_exp >= 0) params.min_exp = query.min_exp;
    const res = await portalFetch<any>(endpoint, { token: token.value, query: params });
    const paged = res?.data;
    candidates.value = Array.isArray(paged?.data) ? paged.data : Array.isArray(paged) ? paged : [];
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Unable to run search.';
    candidates.value = [];
  } finally {
    loading.value = false;
  }
};

const switchMode = async (mode: 'internal' | 'network') => {
  searchMode.value = mode;
  await runSearch();
};

const topUpWallet = async () => {
  statusMsg.value = null;
  errorMsg.value = null;
  try {
    const res = await portalFetch<any>('/api/employer/wallet/topup', {
      method: 'POST',
      token: token.value,
      body: { ...topUpForm },
    });
    statusMsg.value = res?.message || 'Wallet topped up.';
    await loadWallet();
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Top-up failed.';
  }
};

const updateCandidateRow = (companyEmployeeId: number, payload: Record<string, any>) => {
  const idx = candidates.value.findIndex(
    (c) => Number(c.company_employee_id) === Number(companyEmployeeId),
  );
  if (idx !== -1 && payload) {
    candidates.value[idx] = { ...candidates.value[idx], ...payload, is_unlocked: true };
  }
};

const unlockCandidate = async (companyEmployeeId: number) => {
  statusMsg.value = null;
  errorMsg.value = null;
  try {
    const res = await portalFetch<any>(`/api/employer/candidates/${companyEmployeeId}/unlock`, {
      method: 'POST',
      token: token.value,
      body: {},
    });
    updateCandidateRow(companyEmployeeId, res?.data);
    statusMsg.value = res?.already_unlocked
      ? 'Already unlocked (0 extra credits charged).'
      : `Resume unlocked cleanly (${res?.credits_charged ?? 1} credit charged).`;
    await loadWallet();
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Unable to unlock resume.';
  }
};

const revealAction = async (
  companyEmployeeId: number,
  action: 'view_email' | 'view_mobile' | 'download_resume',
) => {
  statusMsg.value = null;
  errorMsg.value = null;
  try {
    const res = await portalFetch<any>(
      `/api/employer/candidates/${companyEmployeeId}/reveal-action`,
      {
        method: 'POST',
        token: token.value,
        body: { action },
      },
    );
    updateCandidateRow(companyEmployeeId, res?.data);
    statusMsg.value = `${action.replace(/_/g, ' ')} processed (${res?.credits_charged ?? 0} extra credits charged).`;
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Action restricted by privacy policy.';
  }
};

const sendComm = async (companyEmployeeId: number, channel: 'email' | 'sms') => {
  statusMsg.value = null;
  errorMsg.value = null;
  try {
    const res = await portalFetch<any>(
      `/api/employer/candidates/${companyEmployeeId}/communicate`,
      {
        method: 'POST',
        token: token.value,
        body: {
          channel,
          subject: channel === 'email' ? 'Interview Opportunity' : undefined,
          message: 'We reviewed your profile and would like to discuss an open position.',
        },
      },
    );
    statusMsg.value = res?.message || `${channel.toUpperCase()} queued.`;
    await loadWallet();
  } catch (err: any) {
    errorMsg.value = err?.data?.message || `Unable to dispatch ${channel}.`;
  }
};

onMounted(async () => {
  await Promise.all([loadWallet(), runSearch()]);
});

useHead({
  title: computed(() => `Resume Search & Wallet - ${company.value?.name || 'Job Portal'}`),
});
</script>
