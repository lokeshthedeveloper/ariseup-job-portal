<template>
  <section v-if="panel === 'resume'" class="p-6 space-y-4" :class="cardClass">
    <!-- 1. UPLOADED RESUME & PARSER STATUS PANEL -->
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <span
          v-if="eyebrow"
          class="block text-[10px] font-bold uppercase tracking-widest mb-1"
          :class="themeProfile.mutedTextClass"
        >
          {{ eyebrow }}
        </span>
        <h3 class="text-base font-bold" :class="themeProfile.headingClass">
          My Uploaded Resume &amp; Parser Status
        </h3>
        <p class="text-xs mt-0.5" :class="themeProfile.mutedTextClass">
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
          :class="themeProfile.outlineBtnClass"
          @click="internalShowOwnPreview = !internalShowOwnPreview"
        >
          {{ internalShowOwnPreview ? 'Hide Preview' : 'Preview My Resume' }}
        </button>
        <button
          v-if="
            resumeStatus?.has_resume &&
            ['FAILED', 'RETRYING'].includes(resumeStatus?.parsing_status)
          "
          type="button"
          class="px-3 py-1.5 text-xs cursor-pointer"
          :class="themeProfile.primaryBtnClass"
          @click="$emit('retry-parsing')"
        >
          Retry Parsing
        </button>
      </div>
    </div>

    <ResumeUploadField
      v-model="internalNewResumeFile"
      :uploading="uploading"
      :upload-progress="uploadProgress"
      :parsing-status="resumeStatus?.parsing_status"
      :parsing-error="resumeStatus?.parsing_error"
    />

    <button
      v-if="internalNewResumeFile"
      type="button"
      class="px-4 py-2 text-xs cursor-pointer disabled:opacity-50"
      :class="themeProfile.primaryBtnClass"
      :disabled="uploading"
      @click="$emit('upload-replacement')"
    >
      {{ uploading ? 'Uploading...' : 'Save Replacement Resume' }}
    </button>

    <div
      v-if="internalShowOwnPreview && resumeStatus?.id"
      class="pt-3 border-t"
      :class="themeProfile.dividerClass"
    >
      <CandidateResumePreview
        :preview-url="`/api/candidate/resumes/${resumeStatus.id}/preview`"
        :auth-token="authToken"
        :filename="resumeStatus.original_filename || 'My Resume'"
        :can-download="false"
      />
    </div>
  </section>

  <form
    v-else-if="panel === 'privacy'"
    class="p-6 space-y-5"
    :class="cardClass"
    @submit.prevent="$emit('save-privacy')"
  >
    <!-- 2. PRIVACY PREFERENCES PANEL (Supports stacked radios or 3-up Interactive Tier Cards) -->
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <span
          v-if="eyebrow"
          class="block text-[10px] font-bold uppercase tracking-widest mb-1"
          :class="themeProfile.mutedTextClass"
        >
          {{ eyebrow }}
        </span>
        <h3 class="text-base font-bold" :class="themeProfile.headingClass">
          Resume &amp; Profile Privacy Controls
        </h3>
      </div>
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
      :class="[themeProfile.subPanelClass, themeProfile.dividerClass]"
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
          <strong :class="themeProfile.headingClass"
            >A. Private (Default &mdash; Company Policy)</strong
          >
          <span class="block text-xs mt-1" :class="themeProfile.mutedTextClass">
            Your company policy enforces Private Only profiles. Only companies where you directly
            apply can access your application details and resume.
          </span>
        </span>
      </div>
    </div>

    <template v-else>
      <div
        v-if="internalPrivacyForm.privacy_mode === 'private'"
        class="p-3 text-xs border border-amber-300 bg-amber-50 text-amber-900 rounded-lg"
      >
        Warning: When Private is selected, future cross-tenant searches cannot discover your
        profile. Existing approved permissions remain active until expiry unless you check "Revoke
        existing active permissions" below.
      </div>

      <!-- 3-Up Interactive Deck OR Stacked Choice Cards -->
      <div
        :class="
          privacyVariant === 'cards-3up'
            ? 'grid grid-cols-1 md:grid-cols-3 gap-4'
            : 'grid gap-3 text-sm'
        "
      >
        <label
          v-for="opt in privacyModeOptions"
          :key="opt.value"
          class="p-3.5 border transition cursor-pointer flex items-start gap-2.5"
          :class="[
            internalPrivacyForm.privacy_mode === opt.value
              ? 'border-primary-600 ring-1 ring-primary-500/30 ' + themeProfile.subPanelClass
              : themeProfile.dividerClass,
            privacyVariant === 'cards-3up' ? 'rounded-2xl flex-col' : 'rounded-xl',
            themeProfile.bodyTextClass,
          ]"
        >
          <div class="flex items-center gap-2">
            <input
              v-model="internalPrivacyForm.privacy_mode"
              type="radio"
              name="resume_sharing_privacy_mode"
              :value="opt.value"
              class="accent-primary-600 cursor-pointer"
            />
            <strong class="text-sm" :class="themeProfile.headingClass">{{ opt.title }}</strong>
          </div>
          <span class="text-xs leading-relaxed" :class="themeProfile.mutedTextClass">
            {{ opt.description }}
          </span>
        </label>
      </div>

      <div
        v-if="internalPrivacyForm.privacy_mode === 'selected_companies'"
        class="p-3.5 border space-y-2"
        :class="[themeProfile.subPanelClass, themeProfile.dividerClass]"
      >
        <p class="text-xs font-semibold" :class="themeProfile.headingClass">Allowed Companies</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 text-xs max-h-40 overflow-y-auto">
          <label
            v-for="comp in discoverableCompanies"
            :key="comp.id"
            class="flex items-center gap-2 p-1.5 border rounded cursor-pointer"
            :class="themeProfile.dividerClass"
          >
            <input
              v-model="internalPrivacyForm.selected_discovery_company_ids"
              type="checkbox"
              :value="comp.id"
            />
            <span :class="themeProfile.bodyTextClass">{{ comp.name }}</span>
          </label>
        </div>
      </div>

      <div
        class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs pt-2 border-t"
        :class="themeProfile.dividerClass"
      >
        <label class="flex items-center gap-2 cursor-pointer" :class="themeProfile.bodyTextClass">
          <input v-model="internalPrivacyForm.notify_on_access_requests" type="checkbox" />
          Notify me when a company requests access
        </label>
        <label class="flex items-center gap-2 cursor-pointer" :class="themeProfile.bodyTextClass">
          <input v-model="internalPrivacyForm.notify_on_resume_access" type="checkbox" />
          Notify me when my resume preview is viewed
        </label>
        <label
          class="flex items-center gap-2 cursor-pointer sm:col-span-2 text-rose-600 font-medium"
        >
          <input v-model="internalPrivacyForm.revoke_existing_permissions" type="checkbox" />
          Also revoke existing active permissions that conflict with this privacy change
        </label>
      </div>

      <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
        <button
          type="submit"
          class="px-4 py-2 text-xs cursor-pointer disabled:opacity-50"
          :class="themeProfile.primaryBtnClass"
          :disabled="savingPrivacy"
        >
          {{ savingPrivacy ? 'Saving...' : 'Save Privacy Preferences' }}
        </button>
        <button
          type="button"
          class="px-3.5 py-2 text-xs border border-rose-300 text-rose-600 rounded hover:bg-rose-50 cursor-pointer"
          @click="$emit('confirm-deletion')"
        >
          Disable Discovery &amp; Request Account Deletion
        </button>
      </div>
    </template>
  </form>

  <section v-else-if="panel === 'requests'" class="p-6 space-y-4" :class="cardClass">
    <!-- 3. INCOMING RESUME ACCESS REQUESTS (Cards OR Ledger Table) -->
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <span
          v-if="eyebrow"
          class="block text-[10px] font-bold uppercase tracking-widest mb-1"
          :class="themeProfile.mutedTextClass"
        >
          {{ eyebrow }}
        </span>
        <h3 class="text-base font-bold" :class="themeProfile.headingClass">
          Incoming Resume Access Requests ({{ accessRequests.length }})
        </h3>
      </div>
    </div>

    <p v-if="accessRequests.length === 0" class="text-sm" :class="themeProfile.mutedTextClass">
      No companies have requested resume access yet.
    </p>

    <div v-else class="space-y-4">
      <div
        v-for="req in accessRequests"
        :key="req.id"
        class="p-4 border space-y-3"
        :class="[themeProfile.subPanelClass, themeProfile.dividerClass]"
      >
        <div class="flex flex-wrap items-start justify-between gap-2">
          <div>
            <h4 class="text-sm font-bold" :class="themeProfile.headingClass">
              {{ req.requesting_company?.name || 'Registered Company' }}
            </h4>
            <p class="text-xs" :class="themeProfile.mutedTextClass">
              {{ req.requesting_company?.city || '' }}
              <span v-if="req.job?.title">&bull; Role: {{ req.job.title }}</span>
              &bull; Requested {{ new Date(req.created_at).toLocaleString() }}
            </p>
            <p v-if="req.request_reason" class="text-xs mt-1" :class="themeProfile.bodyTextClass">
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

        <div
          v-if="req.status === 'PENDING'"
          class="space-y-3 pt-2 border-t"
          :class="themeProfile.dividerClass"
        >
          <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs">
            <label
              class="flex items-center gap-1.5 cursor-pointer"
              :class="themeProfile.bodyTextClass"
            >
              <input v-model="getGrantState(req.id).access_profile" type="checkbox" /> Full Profile
            </label>
            <label
              class="flex items-center gap-1.5 cursor-pointer"
              :class="themeProfile.bodyTextClass"
            >
              <input v-model="getGrantState(req.id).access_preview_permission" type="checkbox" />
              Resume Preview
            </label>
            <label
              class="flex items-center gap-1.5 cursor-pointer"
              :class="themeProfile.bodyTextClass"
            >
              <input v-model="getGrantState(req.id).access_email" type="checkbox" /> Email Address
            </label>
            <label
              class="flex items-center gap-1.5 cursor-pointer"
              :class="themeProfile.bodyTextClass"
            >
              <input v-model="getGrantState(req.id).access_mobile" type="checkbox" /> Mobile Number
            </label>
            <label
              class="flex items-center gap-1.5 cursor-pointer"
              :class="themeProfile.bodyTextClass"
            >
              <input v-model="getGrantState(req.id).access_download_permission" type="checkbox" />
              Allow Download
            </label>
          </div>

          <div class="flex flex-wrap gap-2">
            <button
              type="button"
              class="px-3.5 py-1.5 text-xs cursor-pointer"
              :class="themeProfile.primaryBtnClass"
              @click="$emit('approve-request', req.id)"
            >
              Approve Selected Permissions
            </button>
            <button
              type="button"
              class="px-3.5 py-1.5 text-xs border border-rose-300 text-rose-600 rounded hover:bg-rose-50 cursor-pointer"
              @click="$emit('reject-request', req.id)"
            >
              Reject
            </button>
          </div>
        </div>

        <div
          v-else-if="req.permission && req.status === 'APPROVED'"
          class="space-y-2 pt-2 border-t"
          :class="themeProfile.dividerClass"
        >
          <p class="text-xs" :class="themeProfile.mutedTextClass">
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
            @click="$emit('revoke-permission', req.permission.id)"
          >
            Revoke Access Immediately
          </button>
        </div>
      </div>
    </div>
  </section>

  <section v-else class="p-6 space-y-3" :class="cardClass">
    <!-- 4. RECENT ACTIVITY & NOTIFICATIONS PANEL -->
    <div>
      <span
        v-if="eyebrow"
        class="block text-[10px] font-bold uppercase tracking-widest mb-1"
        :class="themeProfile.mutedTextClass"
      >
        {{ eyebrow }}
      </span>
      <h3 class="text-base font-bold" :class="themeProfile.headingClass">
        Recent Activity &amp; Notifications ({{ unreadCount }} unread)
      </h3>
    </div>

    <p v-if="notifications.length === 0" class="text-sm" :class="themeProfile.mutedTextClass">
      No notifications yet.
    </p>
    <div v-else class="space-y-2">
      <div
        v-for="n in notifications"
        :key="n.id"
        class="p-3 border flex items-center justify-between gap-2 text-xs"
        :class="[themeProfile.subPanelClass, themeProfile.dividerClass]"
      >
        <div>
          <strong :class="themeProfile.headingClass">{{ n.data?.title || 'Update' }}:</strong>
          <span class="ml-1" :class="themeProfile.bodyTextClass">{{ n.data?.message }}</span>
        </div>
        <button
          v-if="!n.read_at"
          type="button"
          class="px-2 py-1 text-[11px] shrink-0 cursor-pointer"
          :class="themeProfile.outlineBtnClass"
          @click="$emit('mark-read', n.id)"
        >
          Mark Read
        </button>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import CandidateResumePreview from '~/components/portal/CandidateResumePreview.vue';
import ResumeUploadField from '~/components/portal/ResumeUploadField.vue';
import ThemeStatusBadge from '~/components/ui/ThemeStatusBadge.vue';
import type { ThemeVisualProfile } from '~/utils/themeTokens';

const props = withDefaults(
  defineProps<{
    panel: 'resume' | 'privacy' | 'requests' | 'notifications';
    themeProfile: ThemeVisualProfile;
    cardClass: string;
    authToken?: string | null;
    resumeStatus?: Record<string, any> | null;
    newResumeFile?: File | null;
    uploading?: boolean;
    uploadProgress?: number;
    showOwnPreview?: boolean;
    companyAllowsSharingOptions?: boolean;
    privacyForm?: Record<string, any>;
    discoverableCompanies?: Array<{ id: number; name: string }>;
    savingPrivacy?: boolean;
    accessRequests?: Array<Record<string, any>>;
    getGrantState?: (requestId: number) => Record<string, boolean>;
    notifications?: Array<Record<string, any>>;
    unreadCount?: number;
    privacyVariant?: 'stacked' | 'cards-3up';
    eyebrow?: string;
  }>(),
  {
    authToken: null,
    resumeStatus: null,
    newResumeFile: null,
    uploading: false,
    uploadProgress: 0,
    showOwnPreview: false,
    companyAllowsSharingOptions: false,
    privacyForm: () => ({}),
    discoverableCompanies: () => [],
    savingPrivacy: false,
    accessRequests: () => [],
    getGrantState: () => ({}),
    notifications: () => [],
    unreadCount: 0,
    privacyVariant: 'stacked',
    eyebrow: '',
  },
);

const emit = defineEmits<{
  'update:newResumeFile': [f: File | null];
  'update:showOwnPreview': [val: boolean];
  'upload-replacement': [];
  'retry-parsing': [];
  'save-privacy': [];
  'confirm-deletion': [];
  'approve-request': [id: number];
  'reject-request': [id: number];
  'revoke-permission': [id: number];
  'mark-read': [id: string];
}>();

const internalNewResumeFile = computed({
  get: () => props.newResumeFile,
  set: (v: File | null) => emit('update:newResumeFile', v),
});

const internalShowOwnPreview = computed({
  get: () => props.showOwnPreview,
  set: (v: boolean) => emit('update:showOwnPreview', v),
});

const internalPrivacyForm = computed(() => props.privacyForm);

const privacyModeOptions = [
  {
    value: 'private',
    title: 'A. Private (Default)',
    description: 'Only companies where you apply can view your resume.',
  },
  {
    value: 'discoverable',
    title: 'B. Discoverable With Permission',
    description: 'Verified companies can find your masked profile and request resume access.',
  },
  {
    value: 'selected_companies',
    title: 'C. Selected Companies',
    description: 'Allow only specific verified companies to discover you and request access.',
  },
];
</script>
