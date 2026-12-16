<template>
  <NuxtLayout name="theme">
    <component
      :is="registrationLayout"
      :company="company"
      title="Complete Your Candidate Profile"
      subtitle="Please upload your resume to complete your candidate profile before accessing jobs and employer matching."
    >
      <div class="space-y-6">
        <div
          class="p-4 border text-sm"
          :class="[profile.subPanelClass, profile.dividerClass, profile.bodyTextClass]"
        >
          <p class="font-semibold" :class="profile.headingClass">
            Please upload your resume to complete your candidate profile.
          </p>
          <p class="text-xs mt-1" :class="profile.mutedTextClass">
            Your resume enables AI-assisted skill/education extraction and instant job applications.
          </p>
        </div>

        <div v-if="errorMsg" :class="errorBannerClass">{{ errorMsg }}</div>
        <div v-if="statusMsg" :class="noticeBannerClass">{{ statusMsg }}</div>

        <form class="space-y-5" @submit.prevent="uploadOnboardingResume">
          <ResumeUploadField
            v-model="selectedResume"
            :required="true"
            :uploading="uploading"
            :upload-progress="uploadProgress"
            :parsing-status="parsingStatus"
            :parsing-error="parsingError"
            @validation-error="validationError = $event"
          />

          <div class="flex flex-wrap gap-3">
            <button
              type="submit"
              class="flex-1 px-5 py-3 text-sm cursor-pointer disabled:opacity-50"
              :class="buttonClass"
              :disabled="uploading || !selectedResume"
            >
              {{ uploading ? 'Uploading...' : 'Upload Resume & Continue' }}
            </button>
            <NuxtLink
              v-if="uploadedResumeId"
              to="/employee/dashboard"
              class="px-5 py-3 text-sm text-center"
              :class="profile.outlineBtnClass"
            >
              Continue to Dashboard
            </NuxtLink>
          </div>
        </form>
      </div>
    </component>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onUnmounted, ref } from 'vue';
import ResumeUploadField from '~/components/portal/ResumeUploadField.vue';
import { portalFetch, uploadWithProgress } from '~/utils/api';

definePageMeta({
  layout: false,
  middleware: 'employee-auth',
});

const { company, resolveThemeComponent } = useThemeConfig();
const { token, fetchEmployee } = useEmployeeAuth();
const { profile, buttonClass, errorBannerClass, noticeBannerClass } =
  useResolvedSectionTheme('employee-registration');

const registrationLayout = computed(() => resolveThemeComponent('employee-registration'));
const selectedResume = ref<File | null>(null);
const validationError = ref<string | null>(null);
const uploading = ref(false);
const uploadProgress = ref(0);
const errorMsg = ref<string | null>(null);
const statusMsg = ref<string | null>(null);
const parsingStatus = ref<string | null>(null);
const parsingError = ref<string | null>(null);
const uploadedResumeId = ref<number | null>(null);

let pollTimer: ReturnType<typeof setInterval> | null = null;

const stopPolling = () => {
  if (pollTimer) {
    clearInterval(pollTimer);
    pollTimer = null;
  }
};

onUnmounted(stopPolling);

const pollStatus = (resumeId: number) => {
  stopPolling();
  pollTimer = setInterval(async () => {
    try {
      const res = await portalFetch<any>(`/api/candidate/resumes/${resumeId}/status`, {
        token: token.value,
      });
      parsingStatus.value = res?.data?.parsing_status || null;
      parsingError.value = res?.data?.parsing_error || null;
      if (['COMPLETED', 'FAILED'].includes(String(parsingStatus.value))) {
        stopPolling();
      }
    } catch {
      stopPolling();
    }
  }, 2500);
};

const uploadOnboardingResume = async () => {
  errorMsg.value = null;
  statusMsg.value = null;
  if (validationError.value) {
    errorMsg.value = validationError.value;
    return;
  }
  if (!selectedResume.value) {
    errorMsg.value = 'Please select a PDF, DOC, or DOCX resume first.';
    return;
  }

  uploading.value = true;
  uploadProgress.value = 0;

  try {
    const fd = new FormData();
    fd.append('resume', selectedResume.value);
    fd.append('apply_parsed', '1');

    const res = await uploadWithProgress<any>('/api/employee/profile/resume', fd, {
      token: token.value,
      onProgress: (pct) => {
        uploadProgress.value = pct;
      },
    });

    uploadedResumeId.value = res?.data?.resume_id || null;
    parsingStatus.value = res?.data?.parsing_status || 'PENDING';
    parsingError.value = res?.data?.parsing_error || null;
    statusMsg.value = res?.message || 'Resume saved! Redirecting you to your candidate dashboard.';

    await fetchEmployee(true);
    if (uploadedResumeId.value && !['COMPLETED', 'FAILED'].includes(String(parsingStatus.value))) {
      pollStatus(uploadedResumeId.value);
    }
    await navigateTo('/employee/dashboard');
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Resume upload failed.';
  } finally {
    uploading.value = false;
  }
};

useHead({ title: 'Upload Resume to Complete Onboarding' });
</script>
