<template>
  <section
    v-if="isVisible"
    :class="[
      profile.pageBgClass,
      spacingClass,
      profile.fontClass,
      sectionFrameClass,
      'min-h-[60vh]',
    ]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-8']">
      <div class="space-y-2" :class="sectionHeaderAlignClass(true)">
        <span :class="profile.kickerClass">Support & Inquiries</span>
        <h1 class="text-4xl mt-1" :class="profile.headingClass" :style="headingStyle">
          {{ headingText || `Contact ${company?.name || 'Support'}` }}
        </h1>
        <p class="text-base md:text-lg" :class="profile.mutedTextClass" :style="subheadingStyle">
          {{
            subheadingText ||
            'Have questions about open roles, employer hiring, or account access? Reach out below.'
          }}
        </p>
      </div>

      <div
        class="grid gap-6"
        :class="
          formLayout === 'centered' ? 'max-w-2xl mx-auto grid-cols-1' : 'grid-cols-1 md:grid-cols-3'
        "
      >
        <div v-if="formLayout !== 'centered'" class="p-6 space-y-5 h-fit" :class="cardClass">
          <div>
            <h2 class="text-base" :class="profile.headingClass">Portal Details</h2>
            <p class="text-sm mt-1" :class="profile.bodyTextClass">
              {{ company?.name || 'Job Portal' }}
            </p>
          </div>
          <div v-if="company?.company_email" class="text-sm">
            <span
              class="block text-xs font-semibold uppercase mb-0.5"
              :class="profile.mutedTextClass"
            >
              Email
            </span>
            <a
              :href="`mailto:${company.company_email}`"
              class="text-primary-600 hover:underline font-medium"
            >
              {{ company.company_email }}
            </a>
          </div>
          <div v-if="company?.website" class="text-sm">
            <span
              class="block text-xs font-semibold uppercase mb-0.5"
              :class="profile.mutedTextClass"
            >
              Website
            </span>
            <a
              :href="company.website"
              target="_blank"
              rel="noopener noreferrer"
              class="text-primary-600 hover:underline font-medium break-all"
            >
              {{ company.website }}
            </a>
          </div>
          <div
            class="pt-3 border-t text-xs"
            :class="[profile.dividerClass, profile.mutedTextClass]"
          >
            Inquiries sent here go directly to {{ company?.name || 'the consultancy' }} team.
          </div>
        </div>

        <div
          class="p-7 md:p-8"
          :class="[cardClass, formLayout === 'centered' ? '' : 'md:col-span-2']"
        >
          <div v-if="successMessage" class="mb-6" :class="successBannerClass">
            {{ successMessage }}
          </div>
          <div v-if="errorMessage" class="mb-6" :class="errorBannerClass">
            {{ errorMessage }}
          </div>

          <form class="space-y-5" @submit.prevent="submitForm">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
                  Your Name *
                </label>
                <input
                  v-model="form.name"
                  type="text"
                  required
                  placeholder="Full name"
                  class="w-full px-4 py-3 text-sm outline-none"
                  :class="inputClass"
                />
                <p v-if="fieldErrors.name" class="mt-1 text-xs text-rose-500">
                  {{ fieldErrors.name[0] }}
                </p>
              </div>
              <div>
                <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
                  Email Address *
                </label>
                <input
                  v-model="form.email"
                  type="email"
                  required
                  placeholder="you@example.com"
                  class="w-full px-4 py-3 text-sm outline-none"
                  :class="inputClass"
                />
                <p v-if="fieldErrors.email" class="mt-1 text-xs text-rose-500">
                  {{ fieldErrors.email[0] }}
                </p>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
                  Phone Number
                </label>
                <input
                  v-model="form.phone"
                  type="tel"
                  placeholder="+91 9876543210"
                  class="w-full px-4 py-3 text-sm outline-none"
                  :class="inputClass"
                />
              </div>
              <div>
                <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
                  Subject
                </label>
                <input
                  v-model="form.subject"
                  type="text"
                  placeholder="How can we help?"
                  class="w-full px-4 py-3 text-sm outline-none"
                  :class="inputClass"
                />
              </div>
            </div>

            <div>
              <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
                Message *
              </label>
              <textarea
                v-model="form.message"
                rows="4"
                required
                placeholder="Share details of your question or request..."
                class="w-full px-4 py-3 text-sm outline-none"
                :class="inputClass"
              />
              <p v-if="fieldErrors.message" class="mt-1 text-xs text-rose-500">
                {{ fieldErrors.message[0] }}
              </p>
            </div>

            <button
              type="submit"
              :disabled="submitting"
              class="w-full py-3 text-sm cursor-pointer disabled:opacity-60"
              :class="buttonClass"
              :style="buttonStyle"
            >
              {{ submitting ? 'Sending Message...' : buttonText || 'Send Message' }}
            </button>
          </form>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { reactive, ref } from 'vue';
import { portalFetch } from '~/utils/api';

const { company } = useThemeConfig();

const {
  isVisible,
  headingText,
  subheadingText,
  buttonText,
  containerStyle,
  headingStyle,
  subheadingStyle,
  buttonStyle,
  profile,
  cardClass,
  inputClass,
  buttonClass,
  containerClass,
  sectionFrameClass,
  spacingClass,
  formLayout,
  errorBannerClass,
  successBannerClass,
  sectionHeaderAlignClass,
} = useResolvedSectionTheme('contact-section', {
  heading_text: `Contact ${company.value?.name || 'Support'}`,
  subheading_text: 'Have questions about open roles or account access? Reach out below.',
  button_text: 'Send Message',
});

const form = reactive({
  name: '',
  email: '',
  phone: '',
  subject: '',
  message: '',
});

const submitting = ref(false);
const successMessage = ref<string | null>(null);
const errorMessage = ref<string | null>(null);
const fieldErrors = ref<Record<string, string[]>>({});

const submitForm = async () => {
  submitting.value = true;
  successMessage.value = null;
  errorMessage.value = null;
  fieldErrors.value = {};

  try {
    const res = await portalFetch<{ success: boolean; message?: string }>('/api/portal/contact', {
      method: 'POST',
      body: { ...form },
    });
    successMessage.value = res?.message || 'Your message has been sent successfully.';
    form.name = '';
    form.email = '';
    form.phone = '';
    form.subject = '';
    form.message = '';
  } catch (err: any) {
    const data = err?.data;
    if (data?.errors) fieldErrors.value = data.errors;
    errorMessage.value =
      data?.message || 'Unable to send message. Please check your details and try again.';
  } finally {
    submitting.value = false;
  }
};
</script>
