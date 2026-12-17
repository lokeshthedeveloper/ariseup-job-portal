<template>
  <section
    v-if="section === 'privacy'"
    id="sec-privacy"
    class="p-6 md:p-7 space-y-5 scroll-mt-36"
    :class="cardClass"
  >
    <!-- 1. RESUME & PROFILE PRIVACY SECTION -->
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div>
        <span
          v-if="eyebrow"
          class="block text-[10px] font-bold uppercase tracking-widest mb-1"
          :class="themeProfile.mutedTextClass"
        >
          {{ eyebrow }}
        </span>
        <h2 class="text-lg" :class="themeProfile.headingClass">Resume &amp; Profile Privacy</h2>
        <p class="text-xs mt-0.5" :class="themeProfile.mutedTextClass">
          Choose who can discover your profile. Private is enabled by default.
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-3 text-xs">
        <NuxtLink
          to="/privacy-policy"
          class="font-semibold underline text-primary-600 hover:text-primary-700"
        >
          Privacy &amp; Policy
        </NuxtLink>
        <NuxtLink
          to="/employee/resume-sharing"
          class="px-3 py-1.5 font-semibold"
          :class="outlineBtnClass"
        >
          Access Requests &amp; Audit
        </NuxtLink>
      </div>
    </div>

    <div
      v-if="!companyAllowsSharingOptions"
      class="p-4 border rounded-xl space-y-2 text-sm"
      :class="[subPanelClass, themeProfile.dividerClass]"
    >
      <div class="flex items-start gap-2.5">
        <input
          type="radio"
          name="profile_privacy_mode"
          value="private"
          checked
          disabled
          class="mt-1 accent-primary-600"
        />
        <div>
          <strong :class="themeProfile.headingClass"
            >A. Private (Default &mdash; Company Policy)</strong
          >
          <p class="text-xs mt-1" :class="themeProfile.mutedTextClass">
            Only companies where you apply can access the relevant application information and
            resume. Your company policy keeps profiles Private Only, so cross-company discovery
            options are currently disabled.
          </p>
        </div>
      </div>
    </div>

    <template v-else>
      <div class="space-y-3 text-sm">
        <label class="flex items-start gap-2.5 cursor-pointer" :class="themeProfile.bodyTextClass">
          <input
            v-model="internalPrivacyForm.privacy_mode"
            type="radio"
            name="profile_privacy_mode"
            value="private"
            class="mt-1 accent-primary-600 cursor-pointer"
          />
          <span>
            <strong :class="themeProfile.headingClass">A. Private (Default)</strong><br />
            <span class="text-xs" :class="themeProfile.mutedTextClass">
              Only companies where you apply can access the relevant application information and
              resume.
            </span>
          </span>
        </label>

        <label class="flex items-start gap-2.5 cursor-pointer" :class="themeProfile.bodyTextClass">
          <input
            v-model="internalPrivacyForm.privacy_mode"
            type="radio"
            name="profile_privacy_mode"
            value="discoverable"
            class="mt-1 accent-primary-600 cursor-pointer"
          />
          <span>
            <strong :class="themeProfile.headingClass">B. Discoverable With My Permission</strong
            ><br />
            <span class="text-xs" :class="themeProfile.mutedTextClass">
              Other registered companies can discover your limited professional profile and request
              access to your resume.
            </span>
          </span>
        </label>

        <label class="flex items-start gap-2.5 cursor-pointer" :class="themeProfile.bodyTextClass">
          <input
            v-model="internalPrivacyForm.privacy_mode"
            type="radio"
            name="profile_privacy_mode"
            value="selected_companies"
            class="mt-1 accent-primary-600 cursor-pointer"
          />
          <span>
            <strong :class="themeProfile.headingClass">C. Selected Companies</strong><br />
            <span class="text-xs" :class="themeProfile.mutedTextClass">
              Select specific verified companies allowed to discover your summary and request resume
              access.
            </span>
          </span>
        </label>
      </div>

      <div
        v-if="internalPrivacyForm.privacy_mode === 'selected_companies'"
        class="p-4 border space-y-2.5"
        :class="[subPanelClass, themeProfile.dividerClass]"
      >
        <p class="text-xs font-semibold" :class="themeProfile.headingClass">
          Allowed Verified Companies ({{
            internalPrivacyForm.selected_discovery_company_ids.length
          }}
          selected)
        </p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs max-h-44 overflow-y-auto">
          <label
            v-for="comp in discoverableCompanies"
            :key="comp.id"
            class="flex items-center gap-2 p-2 border rounded cursor-pointer"
            :class="themeProfile.dividerClass"
          >
            <input
              v-model="internalPrivacyForm.selected_discovery_company_ids"
              type="checkbox"
              :value="comp.id"
              :class="themeProfile.checkboxClass"
            />
            <span class="truncate" :class="themeProfile.bodyTextClass">{{ comp.name }}</span>
          </label>
        </div>
        <p
          v-if="discoverableCompanies.length === 0"
          class="text-xs"
          :class="themeProfile.mutedTextClass"
        >
          No verified partner companies are currently listed.
        </p>
      </div>

      <div
        class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs pt-3 border-t"
        :class="[themeProfile.bodyTextClass, themeProfile.dividerClass]"
      >
        <label class="flex items-center gap-2 cursor-pointer">
          <input
            v-model="internalPrivacyForm.allow_email_reveal"
            type="checkbox"
            :class="themeProfile.checkboxClass"
          />
          <span>Allow approved employers to view email</span>
        </label>
        <label class="flex items-center gap-2 cursor-pointer">
          <input
            v-model="internalPrivacyForm.allow_mobile_reveal"
            type="checkbox"
            :class="themeProfile.checkboxClass"
          />
          <span>Allow approved employers to view mobile number</span>
        </label>
        <label class="flex items-center gap-2 cursor-pointer">
          <input
            v-model="internalPrivacyForm.allow_resume_download"
            type="checkbox"
            :class="themeProfile.checkboxClass"
          />
          <span>Allow approved employers to download resume</span>
        </label>
        <label class="flex items-center gap-2 cursor-pointer">
          <input
            v-model="internalPrivacyForm.notify_on_access_requests"
            type="checkbox"
            :class="themeProfile.checkboxClass"
          />
          <span>Notify me when a company requests resume access</span>
        </label>
        <label class="flex items-center gap-2 cursor-pointer">
          <input
            v-model="internalPrivacyForm.notify_on_resume_access"
            type="checkbox"
            :class="themeProfile.checkboxClass"
          />
          <span>Notify me when a shared resume preview is viewed</span>
        </label>
        <label class="flex items-center gap-2 cursor-pointer text-rose-600 font-medium">
          <input
            v-model="internalPrivacyForm.revoke_existing_permissions"
            type="checkbox"
            :class="themeProfile.checkboxClass"
          />
          <span>Also revoke existing active permissions that conflict</span>
        </label>
      </div>

      <div class="pt-1">
        <button
          type="button"
          :disabled="saving"
          class="px-5 py-2.5 text-sm cursor-pointer disabled:opacity-50"
          :class="primaryBtnClass"
          @click="$emit('save-privacy')"
        >
          {{ saving ? 'Saving...' : 'Save Privacy Preferences' }}
        </button>
      </div>
    </template>
  </section>

  <form
    v-else
    id="sec-public"
    class="p-6 md:p-7 space-y-5 scroll-mt-36"
    :class="cardClass"
    @submit.prevent="$emit('save-public')"
  >
    <!-- 2. PUBLIC CANDIDATE PORTFOLIO (@username) SECTION -->
    <div>
      <span
        v-if="eyebrow"
        class="block text-[10px] font-bold uppercase tracking-widest mb-1"
        :class="themeProfile.mutedTextClass"
      >
        {{ eyebrow }}
      </span>
      <h2 class="text-lg" :class="themeProfile.headingClass">
        Public Candidate Portfolio (`/@username`)
      </h2>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <div>
        <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass">
          Public Handle Slug (lowercase, hyphens)
        </label>
        <div class="flex items-center">
          <span class="px-3 py-2 border border-r-0 text-sm" :class="subPanelClass">/@</span>
          <input
            v-model="internalPublicForm.public_slug"
            type="text"
            pattern="[a-z0-9-]+"
            required
            class="w-full px-3 py-2 text-sm"
            :class="inputClass"
          />
        </div>
      </div>
      <div>
        <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass"
          >Visibility Mode</label
        >
        <select
          v-model="internalPublicForm.profile_visibility"
          class="w-full px-3 py-2 text-sm"
          :class="selectClass"
        >
          <option value="public">Public (Visible to Visitors &amp; Recruiters)</option>
          <option value="private">Private (Contact Masked / Request-to-Contact)</option>
        </select>
      </div>
      <div>
        <label class="block text-xs font-bold mb-1" :class="themeProfile.bodyTextClass"
          >Portfolio Layout</label
        >
        <select
          v-model="internalPublicForm.public_layout"
          class="w-full px-3 py-2 text-sm"
          :class="selectClass"
        >
          <option value="classic">Classic Editorial</option>
          <option value="modern">Modern Gradient</option>
          <option value="minimal">Minimalist Clean</option>
          <option value="creative">Creative Accent</option>
        </select>
      </div>
    </div>

    <div
      class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 text-sm"
      :class="themeProfile.bodyTextClass"
    >
      <label class="flex items-center gap-2 cursor-pointer">
        <input
          v-model="internalPublicForm.is_public_profile"
          type="checkbox"
          :class="themeProfile.checkboxClass"
        />
        <span>Enable public URL at /@{{ internalPublicForm.public_slug }}</span>
      </label>
      <label class="flex items-center gap-2 cursor-pointer">
        <input
          v-model="internalPublicForm.public_privacy_settings.show_email"
          type="checkbox"
          :class="themeProfile.checkboxClass"
        />
        <span>Show email address publicly</span>
      </label>
      <label class="flex items-center gap-2 cursor-pointer">
        <input
          v-model="internalPublicForm.public_privacy_settings.show_phone"
          type="checkbox"
          :class="themeProfile.checkboxClass"
        />
        <span>Show mobile number publicly</span>
      </label>
      <label class="flex items-center gap-2 cursor-pointer">
        <input
          v-model="internalPublicForm.public_privacy_settings.show_resume_download"
          type="checkbox"
          :class="themeProfile.checkboxClass"
        />
        <span>Allow direct resume PDF download on public page</span>
      </label>
      <label class="flex items-center gap-2 cursor-pointer sm:col-span-2">
        <input
          v-model="internalPublicForm.share_profile_consent"
          type="checkbox"
          :class="themeProfile.checkboxClass"
        />
        <span>
          Opt in to share anonymized skills/headline with verified partner employers (PII hidden
          until approved)
        </span>
      </label>
    </div>

    <div
      v-if="sharedRequests.length > 0"
      class="pt-4 border-t space-y-2"
      :class="themeProfile.dividerClass"
    >
      <h3 class="text-sm font-bold" :class="themeProfile.headingClass">
        Partner Employer Contact Access Requests
      </h3>
      <div
        v-for="sr in sharedRequests"
        :key="sr.id"
        class="p-3 flex flex-wrap items-center justify-between gap-2 text-xs"
        :class="subPanelClass"
      >
        <div>
          <strong :class="themeProfile.headingClass">{{ sr.requesting_company?.name }}</strong>
          <span v-if="sr.requesting_employer?.company_name">
            ({{ sr.requesting_employer.company_name }})</span
          >
          <p v-if="sr.message" class="mt-0.5" :class="themeProfile.mutedTextClass">
            {{ sr.message }}
          </p>
        </div>
        <div class="flex items-center gap-2">
          <ThemeStatusBadge
            v-if="sr.status !== 'pending'"
            :label="sr.status"
            :tone="sr.status === 'approved' ? 'success' : 'neutral'"
          />
          <template v-else>
            <button
              type="button"
              class="px-3 py-1 text-xs cursor-pointer"
              :class="primaryBtnClass"
              @click="$emit('respond-shared', sr.id, 'approved')"
            >
              Approve Contact
            </button>
            <button
              type="button"
              class="px-3 py-1 text-xs cursor-pointer"
              :class="outlineBtnClass"
              @click="$emit('respond-shared', sr.id, 'declined')"
            >
              Decline
            </button>
          </template>
        </div>
      </div>
    </div>

    <div class="flex flex-wrap items-center gap-3 pt-2">
      <button
        type="submit"
        :disabled="saving"
        class="px-6 py-2.5 text-sm cursor-pointer"
        :class="primaryBtnClass"
      >
        Save Public Profile Settings
      </button>
      <NuxtLink
        v-if="internalPublicForm.is_public_profile && internalPublicForm.public_slug"
        :to="`/@${internalPublicForm.public_slug}`"
        class="px-5 py-2.5 text-sm"
        :class="outlineBtnClass"
      >
        Open Live /@{{ internalPublicForm.public_slug }} &rarr;
      </NuxtLink>
    </div>
  </form>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import ThemeStatusBadge from '~/components/ui/ThemeStatusBadge.vue';
import type { ThemeVisualProfile } from '~/utils/themeTokens';

const props = defineProps<{
  section: 'privacy' | 'public';
  privacyForm: Record<string, any>;
  publicForm: Record<string, any>;
  companyAllowsSharingOptions: boolean;
  discoverableCompanies: Array<{ id: number; name: string }>;
  sharedRequests: Array<Record<string, any>>;
  themeProfile: ThemeVisualProfile;
  cardClass: string;
  subPanelClass: string;
  inputClass: string;
  selectClass: string;
  primaryBtnClass: string;
  outlineBtnClass: string;
  saving: boolean;
  eyebrow?: string;
}>();

defineEmits<{
  'save-privacy': [];
  'save-public': [];
  'respond-shared': [id: number, status: 'approved' | 'declined'];
}>();

const internalPrivacyForm = computed(() => props.privacyForm);
const internalPublicForm = computed(() => props.publicForm);
</script>
