<template>
  <section
    v-if="isVisible"
    data-component="contact-section"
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
        <span :class="profile.kickerClass">Support &amp; Inquiries</span>
        <h1 class="text-4xl mt-1" :class="profile.headingClass" :style="headingStyle">
          {{ headingText || `Contact ${company?.name || 'Support'}` }}
        </h1>
        <p
          class="text-base md:text-lg max-w-2xl"
          :class="profile.mutedTextClass"
          :style="subheadingStyle"
        >
          {{
            subheadingText ||
            'Have questions about open roles, employer hiring, or account access? Reach out below.'
          }}
        </p>
      </div>

      <div
        class="grid gap-6 items-start"
        :class="
          formLayout === 'centered'
            ? 'max-w-2xl mx-auto grid-cols-1'
            : 'grid-cols-1 lg:grid-cols-12'
        "
      >
        <!-- Form Card -->
        <div
          class="p-7 md:p-8 space-y-5"
          :class="[cardClass, formLayout === 'centered' ? '' : 'lg:col-span-7']"
          :style="cardSurfaceStyle"
        >
          <div class="space-y-1">
            <h2 class="text-xl" :class="profile.headingClass">Send a Message</h2>
            <p class="text-xs" :class="profile.mutedTextClass">
              Direct inquiries reach {{ company?.name || 'the support team' }} immediately.
            </p>
          </div>

          <ThemeAlertBanner variant="success" :message="successMessage" />
          <ThemeAlertBanner variant="error" :message="errorMessage" />

          <form class="space-y-4" @submit.prevent="submitForm">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <ThemeFormField
                label="Full Name"
                required
                :variant="fieldVariant"
                :valid="isNameValid"
                :error="fieldErrors.name?.[0] || null"
              >
                <template #default="{ inputClass: fieldInput }">
                  <input
                    v-model="form.name"
                    type="text"
                    required
                    placeholder="Jane Doe"
                    class="w-full px-4 py-3 text-sm outline-none"
                    :class="fieldInput"
                  />
                </template>
              </ThemeFormField>

              <ThemeFormField
                label="Email Address"
                required
                :variant="fieldVariant"
                :valid="isEmailValid"
                :error="fieldErrors.email?.[0] || null"
              >
                <template #default="{ inputClass: fieldInput }">
                  <input
                    v-model="form.email"
                    type="email"
                    required
                    placeholder="you@example.com"
                    class="w-full px-4 py-3 text-sm outline-none"
                    :class="fieldInput"
                  />
                </template>
              </ThemeFormField>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <ThemeFormField
                label="Phone Number"
                :variant="fieldVariant"
                :error="fieldErrors.phone?.[0] || null"
              >
                <template #default="{ inputClass: fieldInput }">
                  <input
                    v-model="form.phone"
                    type="tel"
                    placeholder="+91 9876543210"
                    class="w-full px-4 py-3 text-sm outline-none"
                    :class="fieldInput"
                  />
                </template>
              </ThemeFormField>

              <ThemeFormField
                label="Subject"
                :variant="fieldVariant"
                :error="fieldErrors.subject?.[0] || null"
              >
                <template #default="{ inputClass: fieldInput }">
                  <input
                    v-model="form.subject"
                    type="text"
                    placeholder="How can we help?"
                    class="w-full px-4 py-3 text-sm outline-none"
                    :class="fieldInput"
                  />
                </template>
              </ThemeFormField>
            </div>

            <ThemeFormField label="Message" required :error="fieldErrors.message?.[0] || null">
              <template #default="{ textareaClass: fieldTextarea }">
                <textarea
                  v-model="form.message"
                  rows="4"
                  required
                  placeholder="Type your message..."
                  class="w-full px-4 py-3 text-sm outline-none"
                  :class="fieldTextarea"
                />
              </template>
            </ThemeFormField>

            <button
              type="submit"
              :disabled="submitting"
              class="w-full py-3.5 text-sm cursor-pointer disabled:opacity-60 inline-flex items-center justify-center gap-2"
              :class="[buttonClass, isPillForm ? 'rounded-full' : '']"
              :style="buttonStyle"
            >
              <span>{{ submitting ? 'Sending Message...' : buttonText || 'Send Message' }}</span>
              <span aria-hidden="true">&rarr;</span>
            </button>
          </form>
        </div>

        <!-- Right Contact Links & Partner Employers Stack (Matching Screenshot 6) -->
        <div v-if="formLayout !== 'centered'" class="lg:col-span-5 space-y-5">
          <div class="p-6 md:p-7 space-y-5" :class="cardClass" :style="cardSurfaceStyle">
            <h2 class="text-xl" :class="profile.headingClass">Contact Links</h2>

            <div class="space-y-4 divide-y" :class="profile.dividerClass">
              <div v-if="company?.website" class="pt-1">
                <p
                  class="text-xs font-semibold flex items-center gap-2"
                  :class="profile.mutedTextClass"
                >
                  <svg
                    class="w-4 h-4 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9"
                    />
                  </svg>
                  <span>Portal Website</span>
                </p>
                <a
                  :href="company.website"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="mt-1 inline-block text-sm font-semibold hover:underline break-all"
                  :class="profile.isDark ? 'text-primary-400' : 'text-primary-600'"
                >
                  {{ company.website }}
                </a>
              </div>

              <div v-if="company?.company_email" class="pt-4">
                <p
                  class="text-xs font-semibold flex items-center gap-2"
                  :class="profile.mutedTextClass"
                >
                  <svg
                    class="w-4 h-4 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
                    />
                  </svg>
                  <span>Email</span>
                </p>
                <a
                  :href="`mailto:${company.company_email}`"
                  class="mt-1 inline-block text-sm font-semibold hover:underline"
                  :class="profile.isDark ? 'text-primary-400' : 'text-primary-600'"
                >
                  {{ company.company_email }}
                </a>
              </div>

              <div class="pt-4 space-y-2.5">
                <p class="text-xs font-semibold" :class="profile.mutedTextClass">Socials</p>
                <PortalSocialIcons
                  :link-class="`w-9 h-9 rounded-lg border flex items-center justify-center transition ${profile.dividerClass} ${profile.bodyTextClass} hover:border-primary-500 hover:text-primary-600`"
                />
              </div>
            </div>
          </div>

          <div
            v-if="partnerCompanies.length > 0"
            class="p-6 space-y-3"
            :class="cardClass"
            :style="cardSurfaceStyle"
          >
            <p class="text-xs font-bold uppercase tracking-wider" :class="profile.mutedTextClass">
              Hiring Partners on {{ company?.name || 'Portal' }}
            </p>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
              <NuxtLink
                v-for="partner in partnerCompanies"
                :key="partner.id"
                :to="`/jobs?employer_id=${partner.id}`"
                class="p-2.5 text-xs font-semibold truncate text-center border transition hover:border-primary-500"
                :class="profile.subPanelClass"
              >
                {{ partner.company_name }}
              </NuxtLink>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import PortalSocialIcons from '~/components/portal/PortalSocialIcons.vue';
import ThemeAlertBanner from '~/components/ui/ThemeAlertBanner.vue';
import ThemeFormField from '~/components/ui/ThemeFormField.vue';
import { usePortalCompanies } from '~/composables/usePortalCompanies';
import { portalFetch } from '~/utils/api';

const { company } = useThemeConfig();
const { companies: partnerCompanies } = usePortalCompanies(6);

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
  cardSurfaceStyle,
  buttonClass,
  containerClass,
  sectionFrameClass,
  spacingClass,
  formLayout,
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

const isPillForm = computed(
  () =>
    profile.value.slug === 'classic' ||
    profile.value.slug === 'light-theme' ||
    profile.value.slug === 'creative',
);
const fieldVariant = computed<'pill' | 'default'>(() => (isPillForm.value ? 'pill' : 'default'));

const isNameValid = computed(() => !fieldErrors.value.name && form.name.trim().length >= 2);
const isEmailValid = computed(
  () => !fieldErrors.value.email && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.trim()),
);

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
