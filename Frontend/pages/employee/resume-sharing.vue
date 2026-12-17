<template>
  <NuxtLayout name="theme">
    <component
      :is="dashboardLayout"
      :company="employee?.company || company"
      :employee="employee"
      kicker="Privacy & Access Control"
      page-title="Resume Sharing, Privacy & Access Requests"
      page-subtitle="Manage who can discover your profile, upload/retry resume parsing, review access requests with granular permission controls, and revoke shared access anytime."
    >
      <template #default="{ profile, cardClass }">
        <div class="space-y-6">
          <ThemeAlertBanner variant="success" :message="statusMsg" />
          <ThemeAlertBanner variant="error" :message="errorMsg" />

          <!-- Trust Posture KPI Bar (Across All Themes) -->
          <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="p-4 space-y-1" :class="cardClass">
              <span
                class="block text-[10px] font-bold uppercase tracking-wider"
                :class="profile.mutedTextClass"
              >
                Privacy Posture
              </span>
              <strong class="text-sm sm:text-base uppercase" :class="profile.headingClass">
                {{ privacyPostureLabel }}
              </strong>
            </div>
            <div class="p-4 space-y-1" :class="cardClass">
              <span
                class="block text-[10px] font-bold uppercase tracking-wider"
                :class="profile.mutedTextClass"
              >
                Uploaded Resume
              </span>
              <strong class="text-sm sm:text-base truncate block" :class="profile.headingClass">
                {{
                  resumeStatus?.has_resume
                    ? resumeStatus?.parsing_status || 'READY'
                    : 'Not Uploaded'
                }}
              </strong>
            </div>
            <div class="p-4 space-y-1" :class="cardClass">
              <span
                class="block text-[10px] font-bold uppercase tracking-wider"
                :class="profile.mutedTextClass"
              >
                Access Requests
              </span>
              <strong class="text-sm sm:text-base" :class="profile.headingClass">
                {{ accessRequests.length }} Total ({{ pendingRequestCount }} Pending)
              </strong>
            </div>
            <div class="p-4 space-y-1" :class="cardClass">
              <span
                class="block text-[10px] font-bold uppercase tracking-wider"
                :class="profile.mutedTextClass"
              >
                Audit Alerts
              </span>
              <strong class="text-sm sm:text-base" :class="profile.headingClass">
                {{ unreadCount }} Unread
              </strong>
            </div>
          </div>

          <!-- =================================================================
               CONCEPT 1: CORPORATE, BOLD, MODERN — Segmented Governance Console / Tabs
               ================================================================= -->
          <template v-if="['corporate-theme', 'bold', 'modern'].includes(uiProfile.slug)">
            <div class="p-2 sm:p-3 flex flex-wrap gap-2" :class="cardClass">
              <button
                v-for="tab in governanceTabs"
                :key="tab.id"
                type="button"
                class="px-4 py-2 text-xs font-bold cursor-pointer transition"
                :class="activeTab === tab.id ? profile.tabActiveClass : profile.tabInactiveClass"
                @click="activeTab = tab.id"
              >
                {{ tab.label }}
              </button>
            </div>

            <ResumeSharingPanels
              v-if="activeTab === 'requests'"
              panel="requests"
              :theme-profile="profile"
              :card-class="cardClass"
              :access-requests="accessRequests"
              :get-grant-state="getGrantState"
              :eyebrow="
                uiProfile.slug === 'bold'
                  ? 'SHIELD // 01 ACCESS QUEUE'
                  : '01 • ACCESS REQUESTS LEDGER'
              "
              @approve-request="approveRequest"
              @reject-request="rejectRequest"
              @revoke-permission="revokePermission"
            />
            <ResumeSharingPanels
              v-else-if="activeTab === 'privacy'"
              panel="privacy"
              :privacy-variant="uiProfile.slug === 'modern' ? 'cards-3up' : 'stacked'"
              :theme-profile="profile"
              :card-class="cardClass"
              :company-allows-sharing-options="companyAllowsSharingOptions"
              :privacy-form="privacyForm"
              :discoverable-companies="discoverableCompanies"
              :saving-privacy="savingPrivacy"
              :eyebrow="
                uiProfile.slug === 'bold' ? 'SHIELD // 02 POLICY RULES' : '02 • PRIVACY GOVERNANCE'
              "
              @save-privacy="savePrivacy"
              @confirm-deletion="confirmAccountDeletion"
            />
            <ResumeSharingPanels
              v-else-if="activeTab === 'resume'"
              v-model:new-resume-file="newResumeFile"
              v-model:show-own-preview="showOwnPreview"
              panel="resume"
              :theme-profile="profile"
              :card-class="cardClass"
              :auth-token="token"
              :resume-status="resumeStatus"
              :uploading="uploading"
              :upload-progress="uploadProgress"
              :eyebrow="
                uiProfile.slug === 'bold' ? 'SHIELD // 03 DOCUMENT VAULT' : '03 • DOCUMENT & PARSER'
              "
              @upload-replacement="uploadReplacementResume"
              @retry-parsing="retryParsing"
            />
            <ResumeSharingPanels
              v-else
              panel="notifications"
              :theme-profile="profile"
              :card-class="cardClass"
              :notifications="notifications"
              :unread-count="unreadCount"
              :eyebrow="
                uiProfile.slug === 'bold' ? 'SHIELD // 04 AUDIT FEED' : '04 • NOTIFICATION LOG'
              "
              @mark-read="markRead"
            />
          </template>

          <!-- =================================================================
               CONCEPT 2: CREATIVE — Full-Width 3-Up Interactive Privacy Deck + Dual Studio Panels
               ================================================================= -->
          <template v-else-if="uiProfile.slug === 'creative'">
            <ResumeSharingPanels
              panel="privacy"
              privacy-variant="cards-3up"
              :theme-profile="profile"
              :card-class="cardClass"
              :company-allows-sharing-options="companyAllowsSharingOptions"
              :privacy-form="privacyForm"
              :discoverable-companies="discoverableCompanies"
              :saving-privacy="savingPrivacy"
              eyebrow="Tier Selector Studio"
              @save-privacy="savePrivacy"
              @confirm-deletion="confirmAccountDeletion"
            />

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
              <div class="xl:col-span-7 space-y-6">
                <ResumeSharingPanels
                  panel="requests"
                  :theme-profile="profile"
                  :card-class="cardClass"
                  :access-requests="accessRequests"
                  :get-grant-state="getGrantState"
                  @approve-request="approveRequest"
                  @reject-request="rejectRequest"
                  @revoke-permission="revokePermission"
                />
              </div>
              <div class="xl:col-span-5 space-y-6">
                <ResumeSharingPanels
                  v-model:new-resume-file="newResumeFile"
                  v-model:show-own-preview="showOwnPreview"
                  panel="resume"
                  :theme-profile="profile"
                  :card-class="cardClass"
                  :auth-token="token"
                  :resume-status="resumeStatus"
                  :uploading="uploading"
                  :upload-progress="uploadProgress"
                  @upload-replacement="uploadReplacementResume"
                  @retry-parsing="retryParsing"
                />
                <ResumeSharingPanels
                  panel="notifications"
                  :theme-profile="profile"
                  :card-class="cardClass"
                  :notifications="notifications"
                  :unread-count="unreadCount"
                  @mark-read="markRead"
                />
              </div>
            </div>
          </template>

          <!-- =================================================================
               CONCEPT 3: CLASSIC — Confidentiality Covenant & Dispatch Ledger (4 / 8 Split)
               ================================================================= -->
          <template v-else-if="uiProfile.slug === 'classic'">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
              <div class="lg:col-span-5 space-y-6">
                <ResumeSharingPanels
                  v-model:new-resume-file="newResumeFile"
                  v-model:show-own-preview="showOwnPreview"
                  panel="resume"
                  :theme-profile="profile"
                  :card-class="cardClass"
                  :auth-token="token"
                  :resume-status="resumeStatus"
                  :uploading="uploading"
                  :upload-progress="uploadProgress"
                  eyebrow="Exhibit I • Master Document"
                  @upload-replacement="uploadReplacementResume"
                  @retry-parsing="retryParsing"
                />
                <ResumeSharingPanels
                  panel="notifications"
                  :theme-profile="profile"
                  :card-class="cardClass"
                  :notifications="notifications"
                  :unread-count="unreadCount"
                  eyebrow="Exhibit II • Audit Journal"
                  @mark-read="markRead"
                />
              </div>
              <div class="lg:col-span-7 space-y-6">
                <ResumeSharingPanels
                  panel="privacy"
                  :theme-profile="profile"
                  :card-class="cardClass"
                  :company-allows-sharing-options="companyAllowsSharingOptions"
                  :privacy-form="privacyForm"
                  :discoverable-companies="discoverableCompanies"
                  :saving-privacy="savingPrivacy"
                  eyebrow="Article I • Confidentiality Terms"
                  @save-privacy="savePrivacy"
                  @confirm-deletion="confirmAccountDeletion"
                />
                <ResumeSharingPanels
                  panel="requests"
                  :theme-profile="profile"
                  :card-class="cardClass"
                  :access-requests="accessRequests"
                  :get-grant-state="getGrantState"
                  eyebrow="Article II • External Access Docket"
                  @approve-request="approveRequest"
                  @reject-request="rejectRequest"
                  @revoke-permission="revokePermission"
                />
              </div>
            </div>
          </template>

          <!-- =================================================================
               CONCEPT 4: DARK, LIGHT, DEFAULT, PROFESSIONAL
               - Dark / Light / Default / Professional: Split 7/5 Vault (Controls + Requests Left, Resume Vault + Audit Right)
               ================================================================= -->
          <template v-else>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
              <div class="lg:col-span-7 space-y-6">
                <ResumeSharingPanels
                  panel="requests"
                  :theme-profile="profile"
                  :card-class="cardClass"
                  :access-requests="accessRequests"
                  :get-grant-state="getGrantState"
                  @approve-request="approveRequest"
                  @reject-request="rejectRequest"
                  @revoke-permission="revokePermission"
                />
                <ResumeSharingPanels
                  panel="privacy"
                  :theme-profile="profile"
                  :card-class="cardClass"
                  :company-allows-sharing-options="companyAllowsSharingOptions"
                  :privacy-form="privacyForm"
                  :discoverable-companies="discoverableCompanies"
                  :saving-privacy="savingPrivacy"
                  @save-privacy="savePrivacy"
                  @confirm-deletion="confirmAccountDeletion"
                />
              </div>

              <aside class="lg:col-span-5 space-y-6 lg:sticky lg:top-28">
                <ResumeSharingPanels
                  v-model:new-resume-file="newResumeFile"
                  v-model:show-own-preview="showOwnPreview"
                  panel="resume"
                  :theme-profile="profile"
                  :card-class="cardClass"
                  :auth-token="token"
                  :resume-status="resumeStatus"
                  :uploading="uploading"
                  :upload-progress="uploadProgress"
                  @upload-replacement="uploadReplacementResume"
                  @retry-parsing="retryParsing"
                />
                <ResumeSharingPanels
                  panel="notifications"
                  :theme-profile="profile"
                  :card-class="cardClass"
                  :notifications="notifications"
                  :unread-count="unreadCount"
                  @mark-read="markRead"
                />
              </aside>
            </div>
          </template>
        </div>
      </template>
    </component>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import ResumeSharingPanels from '~/components/portal/sharing/ResumeSharingPanels.vue';
import ThemeAlertBanner from '~/components/ui/ThemeAlertBanner.vue';
import { portalFetch, uploadWithProgress } from '~/utils/api';

definePageMeta({
  layout: false,
  middleware: 'employee-auth',
});

const { authSettings, resolveThemeComponent } = useThemeConfig();
const { token, employee, logout } = useEmployeeAuth();
const { profile: uiProfile } = useResolvedSectionTheme('employee-dashboard');
const dashboardLayout = computed(() => resolveThemeComponent('employee-dashboard'));

const activeTab = ref<'requests' | 'privacy' | 'resume' | 'notifications'>('requests');
const privacyPolicyEnabledByApi = ref<boolean | null>(null);
const companyAllowsSharingOptions = computed(() => {
  if (privacyPolicyEnabledByApi.value !== null) {
    return privacyPolicyEnabledByApi.value;
  }
  return Boolean(
    authSettings.value?.discovery_globally_enabled !== false &&
    authSettings.value?.allow_candidate_sharing_options,
  );
});

const statusMsg = ref<string | null>(null);
const errorMsg = ref<string | null>(null);
const resumeStatus = ref<Record<string, any> | null>(null);
const newResumeFile = ref<File | null>(null);
const uploading = ref(false);
const uploadProgress = ref(0);
const showOwnPreview = ref(false);
const savingPrivacy = ref(false);
const discoverableCompanies = ref<Array<{ id: number; name: string }>>([]);
const accessRequests = ref<Array<Record<string, any>>>([]);
const notifications = ref<Array<Record<string, any>>>([]);
const unreadCount = ref(0);

const privacyForm = reactive({
  privacy_mode: 'private',
  selected_discovery_company_ids: [] as number[],
  notify_on_access_requests: true,
  notify_on_resume_access: true,
  revoke_existing_permissions: false,
});

const grantChoices = reactive<Record<number, Record<string, boolean>>>({});

const pendingRequestCount = computed(
  () => accessRequests.value.filter((r) => r.status === 'PENDING').length,
);

const privacyPostureLabel = computed(() => {
  if (!companyAllowsSharingOptions.value || privacyForm.privacy_mode === 'private') {
    return 'Locked Private';
  }
  if (privacyForm.privacy_mode === 'selected_companies') return 'Selected Partners';
  return 'Discoverable';
});

const governanceTabs = computed<
  Array<{ id: 'requests' | 'privacy' | 'resume' | 'notifications'; label: string }>
>(() => [
  { id: 'requests', label: `Access Requests (${accessRequests.value.length})` },
  { id: 'privacy', label: 'Privacy Controls' },
  { id: 'resume', label: 'Uploaded Resume' },
  { id: 'notifications', label: `Audit Alerts (${unreadCount.value})` },
]);

const getGrantState = (requestId: number) => {
  if (!grantChoices[requestId]) {
    grantChoices[requestId] = {
      access_profile: true,
      access_preview_permission: true,
      access_email: false,
      access_mobile: false,
      access_download_permission: false,
    };
  }
  return grantChoices[requestId];
};

const loadAll = async () => {
  try {
    const [privRes, reqRes, statusRes, compRes, notifRes] = await Promise.all([
      portalFetch<any>('/api/candidate/privacy', { token: token.value }),
      portalFetch<any>('/api/candidate/resume-access-requests', { token: token.value }),
      portalFetch<any>('/api/employee/profile/resume/status', { token: token.value }),
      portalFetch<any>('/api/employee/discoverable-companies'),
      portalFetch<any>('/api/candidate/notifications', { token: token.value }),
    ]);

    const p = privRes?.data || {};
    privacyPolicyEnabledByApi.value = Boolean(p.company_allows_sharing_options);
    privacyForm.privacy_mode = p.privacy_mode || 'private';
    privacyForm.selected_discovery_company_ids = p.selected_discovery_company_ids || [];
    privacyForm.notify_on_access_requests = p.notify_on_access_requests ?? true;
    privacyForm.notify_on_resume_access = p.notify_on_resume_access ?? true;

    accessRequests.value = reqRes?.data?.data || [];
    resumeStatus.value = statusRes?.data || null;
    discoverableCompanies.value = compRes?.data || [];
    notifications.value = notifRes?.data?.items || [];
    unreadCount.value = notifRes?.data?.unread_count || 0;
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Unable to load resume sharing settings.';
  }
};

const uploadReplacementResume = async () => {
  if (!newResumeFile.value) return;
  uploading.value = true;
  uploadProgress.value = 0;
  errorMsg.value = null;
  statusMsg.value = null;
  try {
    const fd = new FormData();
    fd.append('resume', newResumeFile.value);
    fd.append('apply_parsed', '1');
    const res = await uploadWithProgress<any>('/api/employee/profile/resume', fd, {
      token: token.value,
      onProgress: (pct) => {
        uploadProgress.value = pct;
      },
    });
    statusMsg.value = res?.message || 'Resume updated cleanly.';
    newResumeFile.value = null;
    await loadAll();
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Resume upload failed.';
  } finally {
    uploading.value = false;
  }
};

const retryParsing = async () => {
  errorMsg.value = null;
  const res = await portalFetch<any>('/api/employee/profile/resume/retry', {
    method: 'POST',
    token: token.value,
  });
  statusMsg.value = res?.message || 'Resume parsing re-queued.';
  await loadAll();
};

const savePrivacy = async () => {
  savingPrivacy.value = true;
  errorMsg.value = null;
  statusMsg.value = null;
  try {
    const res = await portalFetch<any>('/api/candidate/privacy', {
      method: 'PUT',
      token: token.value,
      body: {
        ...privacyForm,
        sharing_consent: privacyForm.privacy_mode !== 'private',
      },
    });
    statusMsg.value = res?.message || 'Privacy preferences saved.';
    privacyForm.revoke_existing_permissions = false;
    await loadAll();
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Failed to update privacy settings.';
  } finally {
    savingPrivacy.value = false;
  }
};

const approveRequest = async (id: number) => {
  errorMsg.value = null;
  const state = getGrantState(id);
  const res = await portalFetch<any>(`/api/candidate/resume-access-requests/${id}/approve`, {
    method: 'POST',
    token: token.value,
    body: { ...state },
  });
  statusMsg.value = res?.message || 'Access approved.';
  await loadAll();
};

const rejectRequest = async (id: number) => {
  errorMsg.value = null;
  const res = await portalFetch<any>(`/api/candidate/resume-access-requests/${id}/reject`, {
    method: 'POST',
    token: token.value,
  });
  statusMsg.value = res?.message || 'Request rejected.';
  await loadAll();
};

const revokePermission = async (permissionId: number) => {
  errorMsg.value = null;
  const res = await portalFetch<any>(
    `/api/candidate/resume-access-permissions/${permissionId}/revoke`,
    {
      method: 'POST',
      token: token.value,
    },
  );
  statusMsg.value = res?.message || 'Permission revoked.';
  await loadAll();
};

const markRead = async (id: string) => {
  await portalFetch(`/api/candidate/notifications/${id}/read`, {
    method: 'POST',
    token: token.value,
  });
  await loadAll();
};

const confirmAccountDeletion = async () => {
  if (!import.meta.client) return;
  if (
    !window.confirm(
      'Disable all cross-company discovery, revoke all active resume permissions, and deactivate your account?',
    )
  ) {
    return;
  }
  await portalFetch('/api/candidate/account-deletion', {
    method: 'POST',
    token: token.value,
  });
  await logout();
  await navigateTo('/employee/login');
};

onMounted(loadAll);
useHead({ title: 'Resume Sharing & Privacy' });
</script>
