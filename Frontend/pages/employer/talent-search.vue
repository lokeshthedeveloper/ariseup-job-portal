<template>
  <NuxtLayout name="theme">
    <EmployerDashboardShell
      page-title="Resume Search, Unlock & Recruiter Wallet"
      page-subtitle="Search internal tenant candidates or cross-company Talent Network profiles with privacy and credit governance."
    >
      <template #default="{ profile, cardClass, inputClass, selectClass, buttonClass }">
        <ThemeAlertBanner variant="success" :message="statusMsg" />
        <ThemeAlertBanner variant="error" :message="errorMsg" />

        <!-- Recruiter Wallet Telemetry -->
        <ThemeStatsGrid :items="walletStatCards" columns="4" compact />

        <div class="p-5 flex flex-wrap items-center justify-between gap-4" :class="cardClass">
          <div class="space-y-1">
            <h2 class="text-base" :class="profile.headingClass">Recruiter Wallet Breakdown</h2>
            <p class="text-xs" :class="profile.mutedTextClass">
              Allocated: <strong>{{ wallet.allocated_company_credits ?? 0 }}</strong> &bull;
              Purchased: <strong>{{ wallet.self_purchased_credits ?? 0 }}</strong> &bull; Reward:
              <strong>{{ wallet.reward_credits ?? 0 }}</strong>
            </p>
          </div>
          <form class="flex flex-wrap items-center gap-2" @submit.prevent="topUpWallet">
            <select
              v-model="topUpForm.credit_unit"
              class="px-3 py-1.5 text-xs"
              :class="selectClass"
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
              class="w-24 px-3 py-1.5 text-xs"
              :class="inputClass"
            />
            <button type="submit" class="px-3.5 py-1.5 text-xs" :class="buttonClass">
              + Top Up
            </button>
          </form>
        </div>

        <ThemeAlertBanner
          v-if="expiringLots.length"
          variant="warning"
          :message="`Next expiring allocation: ${expiringLots[0].remaining_amount} ${expiringLots[0].credit_unit} credits${expiringLots[0].expires_at ? ' on ' + new Date(expiringLots[0].expires_at).toLocaleDateString() : ''}.`"
        />

        <!-- Search Mode & Filter Bar -->
        <div class="p-5 space-y-4" :class="cardClass">
          <ThemeTabs
            v-model="searchModeModel"
            :items="[
              { key: 'internal', label: 'Internal Candidate Pool' },
              { key: 'network', label: 'Cross-Company Talent Network' },
              { key: 'discover', label: 'Discover Candidates & Permissions' },
            ]"
            @update:model-value="onModeSwitch"
          />

          <form class="grid grid-cols-1 md:grid-cols-5 gap-3" @submit.prevent="runSearch">
            <input
              v-model="query.q"
              type="text"
              :placeholder="
                searchMode === 'discover'
                  ? 'Full-text resume search (keywords, projects, companies)...'
                  : 'Skills, headline, or candidate name...'
              "
              class="md:col-span-2 px-3 py-2 text-sm"
              :class="inputClass"
            />
            <input
              v-if="searchMode === 'discover'"
              v-model="query.skills"
              type="text"
              placeholder="Skills (e.g. Laravel, React)"
              class="px-3 py-2 text-sm"
              :class="inputClass"
            />
            <input
              v-if="searchMode === 'discover'"
              v-model="query.education"
              type="text"
              placeholder="Education (e.g. B.Tech)"
              class="px-3 py-2 text-sm"
              :class="inputClass"
            />
            <input
              v-model.number="query.min_exp"
              type="number"
              min="0"
              max="40"
              placeholder="Min Years Experience"
              class="px-3 py-2 text-sm"
              :class="inputClass"
            />
            <button type="submit" class="px-4 py-2 text-sm" :class="buttonClass">
              {{ loading ? 'Searching...' : 'Search Resumes' }}
            </button>
          </form>
        </div>

        <!-- Inline Resume Preview Modal/Card -->
        <div
          v-if="activePreview"
          class="p-5 space-y-4 border-2 border-primary-500/40"
          :class="cardClass"
        >
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h3 class="text-base font-bold" :class="profile.headingClass">
                {{ activePreview.title }}
              </h3>
              <p class="text-xs" :class="profile.mutedTextClass">
                Secure inline resume viewer &middot; no public storage URL exposed
              </p>
            </div>
            <button
              type="button"
              class="px-3 py-1 text-xs cursor-pointer"
              :class="profile.outlineBtnClass"
              @click="activePreview = null"
            >
              Close Preview
            </button>
          </div>
          <div
            v-if="activeAuthorizedProfile"
            class="p-3 text-xs border grid grid-cols-1 sm:grid-cols-3 gap-2"
            :class="[profile.subPanelClass, profile.dividerClass]"
          >
            <div><strong>Name:</strong> {{ activeAuthorizedProfile.fullname }}</div>
            <div><strong>Email:</strong> {{ activeAuthorizedProfile.email || 'Restricted' }}</div>
            <div>
              <strong>Mobile:</strong> {{ activeAuthorizedProfile.mobile_number || 'Restricted' }}
            </div>
          </div>
          <CandidateResumePreview
            :preview-url="activePreview.previewUrl"
            :auth-token="token"
            :download-url="activePreview.downloadUrl"
            :can-download="activePreview.canDownload"
            :can-request-access="Boolean(activePreview.candidateId)"
            :filename="activePreview.filename"
            @request-access="
              activePreview.candidateId && requestDiscoverAccess(activePreview.candidateId)
            "
          />
        </div>

        <ThemeSkeleton v-if="loading" variant="cards" :count="4" />

        <ThemeEmptyState
          v-else-if="activeResultList.length === 0"
          icon="search"
          title="No candidate profiles matched"
          description="Try broadening your keyword or minimum experience filters."
        />

        <!-- Cross-Tenant Consented Discovery Cards -->
        <div v-else-if="searchMode === 'discover'" class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div
            v-for="cand in discoveredCandidates"
            :key="cand.candidate_id"
            class="p-5 space-y-3"
            :class="[cardClass, profile.cardHoverClass]"
          >
            <div class="flex items-start justify-between gap-2">
              <div>
                <h3 class="text-base font-bold" :class="profile.headingClass">
                  {{ cand.display_name }}
                </h3>
                <p class="text-xs" :class="profile.mutedTextClass">
                  {{ cand.headline }} &bull; {{ cand.total_experience_years ?? 0 }} yrs exp
                  <span v-if="cand.location">&bull; {{ cand.location }}</span>
                </p>
              </div>
              <ThemeStatusBadge
                :label="cand.permission_status || 'NONE'"
                :tone="
                  cand.permission_status === 'APPROVED'
                    ? 'success'
                    : cand.permission_status === 'PENDING'
                      ? 'warning'
                      : 'neutral'
                "
                dot
              />
            </div>

            <div v-if="cand.skills?.length" class="flex flex-wrap gap-1">
              <span
                v-for="sk in cand.skills.slice(0, 6)"
                :key="sk"
                class="px-2 py-0.5 text-[11px] border rounded"
                :class="[profile.subPanelClass, profile.dividerClass, profile.bodyTextClass]"
              >
                {{ sk }}
              </span>
            </div>

            <p v-if="cand.educations?.length" class="text-xs" :class="profile.mutedTextClass">
              Education: {{ cand.educations.join(', ') }}
            </p>

            <div class="text-xs p-3 space-y-1" :class="profile.subPanelClass">
              <div>
                Email: <strong>{{ cand.email || 'Requires Candidate Permission' }}</strong>
              </div>
              <div>
                Mobile: <strong>{{ cand.mobile_number || 'Requires Candidate Permission' }}</strong>
              </div>
            </div>

            <div class="flex flex-wrap gap-2">
              <button
                v-if="cand.can_request_access"
                type="button"
                class="px-3.5 py-1.5 text-xs cursor-pointer"
                :class="buttonClass"
                @click="requestDiscoverAccess(cand.candidate_id)"
              >
                Request Resume Access
              </button>
              <button
                v-if="cand.permission_status === 'APPROVED' && cand.permission_id"
                type="button"
                class="px-3.5 py-1.5 text-xs cursor-pointer"
                :class="profile.primaryBtnClass"
                @click="openAuthorizedCandidatePreview(cand)"
              >
                View Profile &amp; Preview Resume
              </button>
            </div>
          </div>
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div
            v-for="cand in candidates"
            :key="cand.company_employee_id"
            class="p-5 space-y-3"
            :class="[cardClass, profile.cardHoverClass]"
          >
            <div class="flex items-start justify-between gap-2">
              <div>
                <div class="flex items-center gap-2 flex-wrap">
                  <h3 class="text-base" :class="profile.headingClass">
                    {{
                      cand.display_name || cand.fullname || 'Candidate #' + cand.company_employee_id
                    }}
                  </h3>
                  <ThemeStatusBadge
                    :label="cand.is_cross_company ? 'Talent Network' : 'Internal Pool'"
                    :tone="cand.is_cross_company ? 'info' : 'neutral'"
                  />
                </div>
                <p class="text-xs mt-0.5" :class="profile.mutedTextClass">
                  {{ cand.headline || 'Profile' }} &bull; {{ cand.total_experience_years ?? 0 }} yrs
                  exp
                </p>
                <p
                  v-if="cand.source_company_name"
                  class="text-[11px] font-medium mt-0.5"
                  :class="profile.isDark ? 'text-primary-400' : 'text-primary-600'"
                >
                  Source Portal: {{ cand.source_company_name }}
                </p>
              </div>
              <ThemeStatusBadge
                :label="cand.is_unlocked ? 'Unlocked' : 'Locked Preview'"
                :tone="cand.is_unlocked ? 'success' : 'warning'"
                dot
              />
            </div>

            <div class="text-xs p-3 space-y-1" :class="profile.subPanelClass">
              <div>
                Email: <strong :class="profile.headingClass">{{ cand.email || 'Masked' }}</strong>
              </div>
              <div>
                Mobile:
                <strong :class="profile.headingClass">{{ cand.mobile_number || 'Masked' }}</strong>
              </div>
              <div v-if="cand.resume_url">
                Resume:
                <a
                  :href="cand.resume_url"
                  target="_blank"
                  class="font-semibold hover:underline"
                  :class="profile.isDark ? 'text-primary-400' : 'text-primary-600'"
                >
                  Download Resume
                </a>
              </div>
            </div>

            <div class="flex flex-wrap gap-2">
              <button
                v-if="!cand.is_unlocked"
                type="button"
                class="px-3.5 py-1.5 text-xs"
                :class="buttonClass"
                @click="unlockCandidate(cand.company_employee_id)"
              >
                Unlock Resume
              </button>
              <template v-else>
                <button
                  type="button"
                  class="px-3 py-1.5 text-xs cursor-pointer"
                  :class="profile.primaryBtnClass"
                  @click="openInternalResumePreview(cand)"
                >
                  Preview Resume
                </button>
                <button
                  type="button"
                  class="px-3 py-1.5 text-xs"
                  :class="profile.outlineBtnClass"
                  @click="revealAction(cand.company_employee_id, 'view_email')"
                >
                  Reveal Email
                </button>
                <button
                  type="button"
                  class="px-3 py-1.5 text-xs"
                  :class="profile.outlineBtnClass"
                  @click="revealAction(cand.company_employee_id, 'view_mobile')"
                >
                  Reveal Mobile
                </button>
                <button
                  type="button"
                  class="px-3 py-1.5 text-xs"
                  :class="profile.outlineBtnClass"
                  @click="revealAction(cand.company_employee_id, 'download_resume')"
                >
                  Download Link
                </button>
                <button
                  type="button"
                  class="px-3 py-1.5 text-xs"
                  :class="buttonClass"
                  @click="sendComm(cand.company_employee_id, 'email')"
                >
                  Send Email
                </button>
                <button
                  type="button"
                  class="px-3 py-1.5 text-xs"
                  :class="profile.secondaryBtnClass"
                  @click="sendComm(cand.company_employee_id, 'sms')"
                >
                  Send SMS
                </button>
              </template>
            </div>
          </div>
        </div>
      </template>
    </EmployerDashboardShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import CandidateResumePreview from '~/components/portal/CandidateResumePreview.vue';
import ThemeAlertBanner from '~/components/ui/ThemeAlertBanner.vue';
import ThemeSkeleton from '~/components/ui/ThemeSkeleton.vue';
import ThemeStatsGrid, { type StatItem } from '~/components/ui/ThemeStatsGrid.vue';
import ThemeStatusBadge from '~/components/ui/ThemeStatusBadge.vue';
import ThemeTabs from '~/components/ui/ThemeTabs.vue';
import EmployerDashboardShell from '~/components/website/EmployerDashboardShell.vue';
import ThemeEmptyState from '~/components/website/shared/ThemeEmptyState.vue';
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
const discoveredCandidates = ref<Array<Record<string, any>>>([]);
const searchMode = ref<'internal' | 'network' | 'discover'>('internal');
const loading = ref(false);
const statusMsg = ref<string | null>(null);
const errorMsg = ref<string | null>(null);
const activePreview = ref<{
  title: string;
  previewUrl: string;
  downloadUrl?: string | null;
  canDownload?: boolean;
  filename?: string;
  candidateId?: number;
} | null>(null);
const activeAuthorizedProfile = ref<Record<string, any> | null>(null);

const query = reactive({ q: '', skills: '', education: '', min_exp: null as number | null });
const topUpForm = reactive({ credit_unit: 'resume', amount: 10 });

const activeResultList = computed(() =>
  searchMode.value === 'discover' ? discoveredCandidates.value : candidates.value,
);

const walletStatCards = computed<StatItem[]>(() => [
  {
    key: 'resume',
    label: 'Resume Credits',
    value: wallet.value?.total_credits ?? 0,
    caption: 'Available unlock balance',
    accent: 'primary',
  },
  {
    key: 'allocated',
    label: 'Company Allocated',
    value: wallet.value?.allocated_company_credits ?? 0,
    caption: 'Assigned by tenant admin',
    accent: 'default',
  },
  {
    key: 'email',
    label: 'Email Credits',
    value: wallet.value?.email_credits ?? 0,
    caption: 'Candidate outreach',
    accent: 'success',
  },
  {
    key: 'sms',
    label: 'SMS Credits',
    value: wallet.value?.sms_credits ?? 0,
    caption: 'Direct SMS dispatch',
    accent: 'warning',
  },
]);

const searchModeModel = computed({
  get: () => searchMode.value,
  set: (val: string) => {
    searchMode.value = val === 'network' ? 'network' : val === 'discover' ? 'discover' : 'internal';
  },
});

const onModeSwitch = async (val: string) => {
  await switchMode(val === 'network' ? 'network' : val === 'discover' ? 'discover' : 'internal');
};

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
    if (searchMode.value === 'discover') {
      const params: Record<string, any> = {};
      if (query.q) params.q = query.q;
      if (query.skills) params.skills = query.skills;
      if (query.education) params.education = query.education;
      if (query.min_exp !== null && query.min_exp >= 0) params.min_experience = query.min_exp;
      const res = await portalFetch<any>('/api/company/candidates/discover', {
        token: token.value,
        query: params,
      });
      if (res?.discovery_enabled === false) {
        errorMsg.value = res?.reason || 'Cross-tenant candidate discovery is disabled.';
      }
      const paged = res?.data;
      discoveredCandidates.value = Array.isArray(paged?.data) ? paged.data : [];
      return;
    }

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
    discoveredCandidates.value = [];
  } finally {
    loading.value = false;
  }
};

const switchMode = async (mode: 'internal' | 'network' | 'discover') => {
  searchMode.value = mode;
  activePreview.value = null;
  activeAuthorizedProfile.value = null;
  await runSearch();
};

const requestDiscoverAccess = async (candidateId: number) => {
  statusMsg.value = null;
  errorMsg.value = null;
  try {
    const res = await portalFetch<any>(
      `/api/company/candidates/${candidateId}/request-resume-access`,
      {
        method: 'POST',
        token: token.value,
        body: {
          request_reason: 'Recruiter talent discovery inquiry',
          request_email: true,
          request_mobile: true,
        },
      },
    );
    statusMsg.value = res?.message || 'Resume access request sent cleanly.';
    await runSearch();
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Unable to send resume access request.';
  }
};

const openAuthorizedCandidatePreview = async (cand: Record<string, any>) => {
  if (!cand.permission_id) return;
  activeAuthorizedProfile.value = null;
  errorMsg.value = null;
  try {
    const res = await portalFetch<any>(
      `/api/company/resume-access-permissions/${cand.permission_id}/candidate`,
      { token: token.value },
    );
    activeAuthorizedProfile.value = res?.data?.candidate || null;
  } catch {
    activeAuthorizedProfile.value = null;
  }
  activePreview.value = {
    title: `${cand.display_name} — Approved Resume Preview`,
    previewUrl: `/api/company/resume-access-permissions/${cand.permission_id}/preview`,
    downloadUrl: cand.download_endpoint || null,
    canDownload: Boolean(cand.permissions?.access_download_permission),
    filename: `${cand.display_name}.pdf`,
    candidateId: cand.candidate_id,
  };
};

const openInternalResumePreview = (cand: Record<string, any>) => {
  activeAuthorizedProfile.value = null;
  activePreview.value = {
    title: `${cand.display_name || cand.fullname} — Resume Preview`,
    previewUrl: `/api/employer/candidates/${cand.company_employee_id}/resume-preview`,
    filename: `${cand.display_name || cand.fullname || 'Candidate'}.pdf`,
    canDownload: false,
  };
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
