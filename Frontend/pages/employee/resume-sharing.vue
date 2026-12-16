<template>
  <NuxtLayout name="theme">
    <EmployeeDashboardShell :company="employee?.company" :employee="employee">
      <template #default="{ profile, cardClass }">
        <div class="space-y-6">
          <div class="p-6 space-y-2" :class="cardClass">
            <h2 class="text-xl font-bold" :class="profile.headingClass">
              Resume Sharing, Privacy &amp; Access Requests
            </h2>
            <p class="text-sm" :class="profile.mutedTextClass">
              Manage who can discover your profile, upload/retry resume parsing, review access
              requests with granular permission controls, and revoke shared access anytime.
            </p>
          </div>

          <ThemeAlertBanner variant="success" :message="statusMsg" />
          <ThemeAlertBanner variant="error" :message="errorMsg" />

          <!-- Uploaded Resume & Parsing Status -->
          <div class="p-6 space-y-4" :class="cardClass">
            <div class="flex flex-wrap items-center justify-between gap-3">
              <div>
                <h3 class="text-base font-bold" :class="profile.headingClass">
                  My Uploaded Resume &amp; Parser Status
                </h3>
                <p class="text-xs mt-0.5" :class="profile.mutedTextClass">
                  {{ resumeStatus?.original_filename || 'No uploaded resume yet' }}
                  <span v-if="resumeStatus?.parsing_status" class="ml-2 font-semibold">
                    &bull; {{ resumeStatus.parsing_status }} (Attempts:
                    {{ resumeStatus.parsing_attempts ?? 0 }})
                  </span>
                </p>
              </div>
              <div class="flex flex-wrap gap-2">
                <button
                  v-if="resumeStatus?.has_resume"
                  type="button"
                  class="px-3 py-1.5 text-xs cursor-pointer"
                  :class="profile.outlineBtnClass"
                  @click="showOwnPreview = !showOwnPreview"
                >
                  {{ showOwnPreview ? 'Hide Preview' : 'Preview My Resume' }}
                </button>
                <button
                  v-if="
                    resumeStatus?.has_resume &&
                    ['FAILED', 'RETRYING'].includes(resumeStatus?.parsing_status)
                  "
                  type="button"
                  class="px-3 py-1.5 text-xs cursor-pointer"
                  :class="profile.primaryBtnClass"
                  @click="retryParsing"
                >
                  Retry Parsing
                </button>
              </div>
            </div>

            <ResumeUploadField
              v-model="newResumeFile"
              :uploading="uploading"
              :upload-progress="uploadProgress"
              :parsing-status="resumeStatus?.parsing_status"
              :parsing-error="resumeStatus?.parsing_error"
            />
            <button
              v-if="newResumeFile"
              type="button"
              class="px-4 py-2 text-xs cursor-pointer disabled:opacity-50"
              :class="profile.primaryBtnClass"
              :disabled="uploading"
              @click="uploadReplacementResume"
            >
              {{ uploading ? 'Uploading...' : 'Save Replacement Resume' }}
            </button>

            <div
              v-if="showOwnPreview && resumeStatus?.id"
              class="pt-3 border-t"
              :class="profile.dividerClass"
            >
              <CandidateResumePreview
                :preview-url="`/api/candidate/resumes/${resumeStatus.id}/preview`"
                :auth-token="token"
                :filename="resumeStatus.original_filename || 'My Resume'"
                :can-download="false"
              />
            </div>
          </div>

          <!-- Privacy Preferences -->
          <form class="p-6 space-y-4" :class="cardClass" @submit.prevent="savePrivacy">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <h3 class="text-base font-bold" :class="profile.headingClass">
                Resume &amp; Profile Privacy Controls
              </h3>
              <NuxtLink
                to="/privacy-policy"
                class="text-xs font-semibold underline text-primary-600 hover:text-primary-700"
              >
                Privacy &amp; Policy
              </NuxtLink>
            </div>

            <div
              v-if="!companyAllowsSharingOptions"
              class="p-4 border rounded-lg space-y-2 text-sm"
              :class="[profile.subPanelClass, profile.dividerClass]"
            >
              <div class="flex items-start gap-2.5">
                <input
                  type="radio"
                  name="resume_sharing_privacy_mode"
                  value="private"
                  checked
                  disabled
                  class="mt-1"
                />
                <span>
                  <strong :class="profile.headingClass"
                    >A. Private (Default &mdash; Company Policy)</strong
                  >
                  <span class="block text-xs mt-1" :class="profile.mutedTextClass">
                    Your company policy enforces Private Only profiles. Only companies where you
                    directly apply can access your application details and resume.
                  </span>
                </span>
              </div>
            </div>

            <template v-else>
              <div
                v-if="privacyForm.privacy_mode === 'private'"
                class="p-3 text-xs border border-amber-300 bg-amber-50 text-amber-900 rounded-lg"
              >
                Warning: When Private is selected, future cross-tenant searches cannot discover your
                profile. Existing approved permissions remain active until expiry unless you check
                "Revoke existing active permissions" below.
              </div>

              <div class="grid gap-3 text-sm">
                <label
                  class="flex items-start gap-2.5 cursor-pointer"
                  :class="profile.bodyTextClass"
                >
                  <input
                    v-model="privacyForm.privacy_mode"
                    type="radio"
                    name="resume_sharing_privacy_mode"
                    value="private"
                    class="mt-1 accent-primary-600 cursor-pointer"
                  />
                  <span>
                    <strong>A. Private (Default)</strong> &mdash; Only companies where you apply can
                    view your resume.
                  </span>
                </label>
                <label
                  class="flex items-start gap-2.5 cursor-pointer"
                  :class="profile.bodyTextClass"
                >
                  <input
                    v-model="privacyForm.privacy_mode"
                    type="radio"
                    name="resume_sharing_privacy_mode"
                    value="discoverable"
                    class="mt-1 accent-primary-600 cursor-pointer"
                  />
                  <span>
                    <strong>B. Discoverable With My Permission</strong> &mdash; Verified companies
                    can find your masked profile and request resume access.
                  </span>
                </label>
                <label
                  class="flex items-start gap-2.5 cursor-pointer"
                  :class="profile.bodyTextClass"
                >
                  <input
                    v-model="privacyForm.privacy_mode"
                    type="radio"
                    name="resume_sharing_privacy_mode"
                    value="selected_companies"
                    class="mt-1 accent-primary-600 cursor-pointer"
                  />
                  <span>
                    <strong>C. Selected Companies</strong> &mdash; Allow only selected verified
                    companies to discover you and request access.
                  </span>
                </label>
              </div>

              <div
                v-if="privacyForm.privacy_mode === 'selected_companies'"
                class="p-3 border space-y-2"
                :class="[profile.subPanelClass, profile.dividerClass]"
              >
                <p class="text-xs font-semibold" :class="profile.headingClass">Allowed Companies</p>
                <div
                  class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 text-xs max-h-40 overflow-y-auto"
                >
                  <label
                    v-for="comp in discoverableCompanies"
                    :key="comp.id"
                    class="flex items-center gap-2 p-1.5 border rounded cursor-pointer"
                    :class="profile.dividerClass"
                  >
                    <input
                      v-model="privacyForm.selected_discovery_company_ids"
                      type="checkbox"
                      :value="comp.id"
                    />
                    <span :class="profile.bodyTextClass">{{ comp.name }}</span>
                  </label>
                </div>
              </div>

              <div
                class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs pt-2 border-t"
                :class="profile.dividerClass"
              >
                <label
                  class="flex items-center gap-2 cursor-pointer"
                  :class="profile.bodyTextClass"
                >
                  <input v-model="privacyForm.notify_on_access_requests" type="checkbox" />
                  Notify me when a company requests access
                </label>
                <label
                  class="flex items-center gap-2 cursor-pointer"
                  :class="profile.bodyTextClass"
                >
                  <input v-model="privacyForm.notify_on_resume_access" type="checkbox" />
                  Notify me when my resume preview is viewed
                </label>
                <label
                  class="flex items-center gap-2 cursor-pointer sm:col-span-2 text-rose-600 font-medium"
                >
                  <input v-model="privacyForm.revoke_existing_permissions" type="checkbox" />
                  Also revoke existing active permissions that conflict with this privacy change
                </label>
              </div>

              <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                <button
                  type="submit"
                  class="px-4 py-2 text-xs cursor-pointer disabled:opacity-50"
                  :class="profile.primaryBtnClass"
                  :disabled="savingPrivacy"
                >
                  {{ savingPrivacy ? 'Saving...' : 'Save Privacy Preferences' }}
                </button>
                <button
                  type="button"
                  class="px-3.5 py-2 text-xs border border-rose-300 text-rose-600 rounded hover:bg-rose-50 cursor-pointer"
                  @click="confirmAccountDeletion"
                >
                  Disable Discovery &amp; Request Account Deletion
                </button>
              </div>
            </template>
          </form>

          <!-- Incoming Resume Access Requests -->
          <div class="p-6 space-y-4" :class="cardClass">
            <h3 class="text-base font-bold" :class="profile.headingClass">
              Incoming Resume Access Requests ({{ accessRequests.length }})
            </h3>

            <p v-if="accessRequests.length === 0" class="text-sm" :class="profile.mutedTextClass">
              No companies have requested resume access yet.
            </p>

            <div v-else class="space-y-4">
              <div
                v-for="req in accessRequests"
                :key="req.id"
                class="p-4 border space-y-3"
                :class="[profile.subPanelClass, profile.dividerClass]"
              >
                <div class="flex flex-wrap items-start justify-between gap-2">
                  <div>
                    <h4 class="text-sm font-bold" :class="profile.headingClass">
                      {{ req.requesting_company?.name || 'Registered Company' }}
                    </h4>
                    <p class="text-xs" :class="profile.mutedTextClass">
                      {{ req.requesting_company?.city || '' }}
                      <span v-if="req.job?.title">&bull; Role: {{ req.job.title }}</span>
                      &bull; Requested {{ new Date(req.created_at).toLocaleString() }}
                    </p>
                    <p
                      v-if="req.request_reason"
                      class="text-xs mt-1"
                      :class="profile.bodyTextClass"
                    >
                      Reason: {{ req.request_reason }}
                    </p>
                  </div>
                  <ThemeStatusBadge
                    :label="req.status"
                    :tone="
                      req.status === 'APPROVED'
                        ? 'success'
                        : req.status === 'PENDING'
                          ? 'warning'
                          : 'danger'
                    "
                  />
                </div>

                <!-- Pending: Granular approval toggles + approve/reject -->
                <div
                  v-if="req.status === 'PENDING'"
                  class="space-y-3 pt-2 border-t"
                  :class="profile.dividerClass"
                >
                  <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs">
                    <label
                      class="flex items-center gap-1.5 cursor-pointer"
                      :class="profile.bodyTextClass"
                    >
                      <input v-model="getGrantState(req.id).access_profile" type="checkbox" /> Full
                      Profile
                    </label>
                    <label
                      class="flex items-center gap-1.5 cursor-pointer"
                      :class="profile.bodyTextClass"
                    >
                      <input
                        v-model="getGrantState(req.id).access_preview_permission"
                        type="checkbox"
                      />
                      Resume Preview
                    </label>
                    <label
                      class="flex items-center gap-1.5 cursor-pointer"
                      :class="profile.bodyTextClass"
                    >
                      <input v-model="getGrantState(req.id).access_email" type="checkbox" /> Email
                      Address
                    </label>
                    <label
                      class="flex items-center gap-1.5 cursor-pointer"
                      :class="profile.bodyTextClass"
                    >
                      <input v-model="getGrantState(req.id).access_mobile" type="checkbox" /> Mobile
                      Number
                    </label>
                    <label
                      class="flex items-center gap-1.5 cursor-pointer"
                      :class="profile.bodyTextClass"
                    >
                      <input
                        v-model="getGrantState(req.id).access_download_permission"
                        type="checkbox"
                      />
                      Allow Download
                    </label>
                  </div>

                  <div class="flex flex-wrap gap-2">
                    <button
                      type="button"
                      class="px-3.5 py-1.5 text-xs cursor-pointer"
                      :class="profile.primaryBtnClass"
                      @click="approveRequest(req.id)"
                    >
                      Approve Selected Permissions
                    </button>
                    <button
                      type="button"
                      class="px-3.5 py-1.5 text-xs border border-rose-300 text-rose-600 rounded hover:bg-rose-50 cursor-pointer"
                      @click="rejectRequest(req.id)"
                    >
                      Reject
                    </button>
                  </div>
                </div>

                <!-- Approved: Summary & Revoke button -->
                <div
                  v-else-if="req.permission && req.status === 'APPROVED'"
                  class="space-y-2 pt-2 border-t"
                  :class="profile.dividerClass"
                >
                  <p class="text-xs" :class="profile.mutedTextClass">
                    Granted:
                    {{ req.permission.access_profile ? 'Profile ' : '' }}
                    {{ req.permission.access_preview_permission ? 'Preview ' : '' }}
                    {{ req.permission.access_email ? 'Email ' : '' }}
                    {{ req.permission.access_mobile ? 'Mobile ' : '' }}
                    {{ req.permission.access_download_permission ? 'Download' : '' }}
                    <span v-if="req.permission.expires_at">
                      &bull; Expires {{ new Date(req.permission.expires_at).toLocaleString() }}
                    </span>
                  </p>
                  <button
                    type="button"
                    class="px-3 py-1 text-xs border border-rose-400 text-rose-600 rounded hover:bg-rose-50 cursor-pointer"
                    @click="revokePermission(req.permission.id)"
                  >
                    Revoke Access Immediately
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Notifications -->
          <div class="p-6 space-y-3" :class="cardClass">
            <h3 class="text-base font-bold" :class="profile.headingClass">
              Recent Activity &amp; Notifications ({{ unreadCount }} unread)
            </h3>
            <p v-if="notifications.length === 0" class="text-sm" :class="profile.mutedTextClass">
              No notifications yet.
            </p>
            <div v-else class="space-y-2">
              <div
                v-for="n in notifications"
                :key="n.id"
                class="p-3 border flex items-center justify-between gap-2 text-xs"
                :class="[profile.subPanelClass, profile.dividerClass]"
              >
                <div>
                  <strong :class="profile.headingClass">{{ n.data?.title || 'Update' }}:</strong>
                  <span class="ml-1" :class="profile.bodyTextClass">{{ n.data?.message }}</span>
                </div>
                <button
                  v-if="!n.read_at"
                  type="button"
                  class="px-2 py-1 text-[11px] shrink-0 cursor-pointer"
                  :class="profile.outlineBtnClass"
                  @click="markRead(n.id)"
                >
                  Mark Read
                </button>
              </div>
            </div>
          </div>
        </div>
      </template>
    </EmployeeDashboardShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import CandidateResumePreview from '~/components/portal/CandidateResumePreview.vue';
import EmployeeDashboardShell from '~/components/portal/EmployeeDashboardShell.vue';
import ResumeUploadField from '~/components/portal/ResumeUploadField.vue';
import ThemeAlertBanner from '~/components/ui/ThemeAlertBanner.vue';
import ThemeStatusBadge from '~/components/ui/ThemeStatusBadge.vue';
import { portalFetch, uploadWithProgress } from '~/utils/api';

definePageMeta({
  layout: false,
  middleware: 'employee-auth',
});

const { authSettings } = useThemeConfig();
const { token, employee, fetchEmployee, logout } = useEmployeeAuth();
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
    await Promise.all([fetchEmployee(true), loadAll()]);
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
