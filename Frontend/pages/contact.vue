<template>
  <NuxtLayout name="theme">
    <div class="py-16 bg-slate-50 min-h-[60vh]">
      <div class="container mx-auto px-4 max-w-4xl space-y-8">
        <div class="text-center space-y-3">
          <h1 class="text-4xl font-extrabold text-slate-900">
            Contact {{ company?.name || 'Support' }}
          </h1>
          <p class="text-lg text-slate-600">
            Have questions about open roles, employer hiring, or account access? Reach out below.
          </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-5">
            <div>
              <h2 class="text-base font-bold text-slate-900 mb-1">Portal Details</h2>
              <p class="text-sm text-slate-600">{{ company?.name || 'Job Portal' }}</p>
            </div>
            <div v-if="company?.company_email" class="text-sm">
              <span class="block text-slate-400 font-medium uppercase text-xs mb-0.5">Email</span>
              <a
                :href="`mailto:${company.company_email}`"
                class="text-primary-600 hover:underline font-medium"
              >
                {{ company.company_email }}
              </a>
            </div>
            <div v-if="company?.website" class="text-sm">
              <span class="block text-slate-400 font-medium uppercase text-xs mb-0.5">Website</span>
              <a
                :href="company.website"
                target="_blank"
                rel="noopener noreferrer"
                class="text-primary-600 hover:underline font-medium break-all"
              >
                {{ company.website }}
              </a>
            </div>
            <div class="pt-3 border-t border-slate-100 text-xs text-slate-500">
              Inquiries sent here go directly to {{ company?.name || 'the consultancy' }} team.
            </div>
          </div>

          <div class="md:col-span-2 bg-white p-8 rounded-2xl border border-slate-200 shadow-sm">
            <div
              v-if="successMessage"
              class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium"
            >
              {{ successMessage }}
            </div>
            <div
              v-if="errorMessage"
              class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium"
            >
              {{ errorMessage }}
            </div>

            <form @submit.prevent="submitForm" class="space-y-5">
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm font-bold text-slate-700 mb-1">Your Name *</label>
                  <input
                    v-model="form.name"
                    type="text"
                    required
                    placeholder="Full name"
                    class="w-full px-4 py-3 border border-slate-300 rounded-xl text-slate-900 focus:ring-2 focus:ring-primary-500 focus:outline-none"
                  />
                  <p v-if="fieldErrors.name" class="mt-1 text-xs text-red-600">
                    {{ fieldErrors.name[0] }}
                  </p>
                </div>
                <div>
                  <label class="block text-sm font-bold text-slate-700 mb-1">Email Address *</label>
                  <input
                    v-model="form.email"
                    type="email"
                    required
                    placeholder="you@example.com"
                    class="w-full px-4 py-3 border border-slate-300 rounded-xl text-slate-900 focus:ring-2 focus:ring-primary-500 focus:outline-none"
                  />
                  <p v-if="fieldErrors.email" class="mt-1 text-xs text-red-600">
                    {{ fieldErrors.email[0] }}
                  </p>
                </div>
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm font-bold text-slate-700 mb-1">Phone Number</label>
                  <input
                    v-model="form.phone"
                    type="tel"
                    placeholder="+91 9876543210"
                    class="w-full px-4 py-3 border border-slate-300 rounded-xl text-slate-900 focus:ring-2 focus:ring-primary-500 focus:outline-none"
                  />
                </div>
                <div>
                  <label class="block text-sm font-bold text-slate-700 mb-1">Subject</label>
                  <input
                    v-model="form.subject"
                    type="text"
                    placeholder="How can we help?"
                    class="w-full px-4 py-3 border border-slate-300 rounded-xl text-slate-900 focus:ring-2 focus:ring-primary-500 focus:outline-none"
                  />
                </div>
              </div>

              <div>
                <label class="block text-sm font-bold text-slate-700 mb-1">Message *</label>
                <textarea
                  v-model="form.message"
                  rows="4"
                  required
                  placeholder="Share details of your question or request..."
                  class="w-full px-4 py-3 border border-slate-300 rounded-xl text-slate-900 focus:ring-2 focus:ring-primary-500 focus:outline-none"
                ></textarea>
                <p v-if="fieldErrors.message" class="mt-1 text-xs text-red-600">
                  {{ fieldErrors.message[0] }}
                </p>
              </div>

              <button
                type="submit"
                :disabled="submitting"
                class="w-full py-3 bg-primary-600 hover:bg-primary-700 disabled:opacity-60 text-white font-semibold rounded-xl transition-all shadow-md cursor-pointer"
              >
                {{ submitting ? 'Sending Message...' : 'Send Message' }}
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { portalFetch } from '~/utils/api';

const { company } = useThemeConfig();

definePageMeta({
  layout: false,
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
    if (data?.errors) {
      fieldErrors.value = data.errors;
    }
    errorMessage.value =
      data?.message || 'Unable to send message. Please check your details and try again.';
  } finally {
    submitting.value = false;
  }
};

useHead({
  title: computed(() => `Contact Us - ${company.value?.name || 'Job Portal'}`),
});
</script>
