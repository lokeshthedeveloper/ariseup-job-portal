<template>
  <NuxtLayout name="theme">
    <div class="py-16 bg-slate-50 min-h-[65vh]">
      <div class="container mx-auto px-4 max-w-6xl space-y-10">
        <div class="text-center max-w-2xl mx-auto space-y-3">
          <h1 class="text-4xl font-extrabold text-slate-900">Resume Writing Services</h1>
          <p class="text-lg text-slate-600">
            Professional ATS-ready resume crafting and career narrative reviews provided by
            {{ company?.name || 'our experts' }}.
          </p>
        </div>

        <div
          v-if="!servicesEnabled"
          class="bg-white rounded-2xl border border-slate-200 p-10 text-center space-y-4"
        >
          <h2 class="text-xl font-bold text-slate-900">Resume Writing Services Unavailable</h2>
          <p class="text-sm text-slate-600">
            Resume writing packages are currently not active on this portal.
          </p>
          <NuxtLink
            to="/"
            class="inline-block px-5 py-2.5 bg-primary-600 text-white rounded-xl text-sm font-semibold"
          >
            Return Home
          </NuxtLink>
        </div>

        <template v-else>
          <div
            v-if="orderSuccess"
            class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium"
          >
            {{ orderSuccess }}
          </div>
          <div
            v-if="orderError"
            class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium"
          >
            {{ orderError }}
          </div>

          <div v-if="pending" class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div
              v-for="i in 3"
              :key="i"
              class="bg-white rounded-2xl border border-slate-200 p-8 animate-pulse space-y-4"
            >
              <div class="h-6 bg-slate-200 rounded w-2/3"></div>
              <div class="h-8 bg-slate-200 rounded w-1/3"></div>
              <div class="h-4 bg-slate-200 rounded w-full"></div>
            </div>
          </div>

          <div
            v-else-if="services.length === 0"
            class="bg-white rounded-2xl border border-slate-200 p-12 text-center space-y-3"
          >
            <h2 class="text-xl font-bold text-slate-900">No resume packages published yet</h2>
            <p class="text-sm text-slate-600">
              Contact {{ company?.name || 'our team' }} for personalized resume assistance.
            </p>
          </div>

          <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <div
              v-for="service in services"
              :key="service.id"
              class="bg-white rounded-2xl border border-slate-200 p-8 shadow-xs flex flex-col justify-between"
            >
              <div class="space-y-4">
                <div class="flex items-center justify-between gap-2">
                  <span
                    class="px-3 py-1 rounded-full bg-primary-50 text-primary-700 text-xs font-semibold"
                  >
                    {{ service.delivery_days }} Day Delivery
                  </span>
                </div>
                <h2 class="text-2xl font-bold text-slate-900">{{ service.title }}</h2>
                <div class="flex items-baseline gap-1">
                  <span class="text-3xl font-extrabold text-slate-900"
                    >{{ service.currency }} {{ service.price }}</span
                  >
                </div>
                <p v-if="service.description" class="text-sm text-slate-600 leading-relaxed">
                  {{ service.description }}
                </p>
                <ul
                  v-if="service.deliverables && service.deliverables.length > 0"
                  class="space-y-2 pt-3 border-t border-slate-100 text-sm text-slate-700"
                >
                  <li
                    v-for="(item, idx) in service.deliverables"
                    :key="idx"
                    class="flex items-start gap-2"
                  >
                    <svg
                      class="w-4 h-4 text-emerald-500 mt-0.5 shrink-0"
                      fill="none"
                      stroke="currentColor"
                      viewBox="0 0 24 24"
                    >
                      <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M5 13l4 4L19 7"
                      />
                    </svg>
                    <span>{{ item }}</span>
                  </li>
                </ul>
              </div>

              <div class="pt-6">
                <button
                  type="button"
                  @click="selectServiceForOrder(service)"
                  class="w-full py-3 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl text-sm transition cursor-pointer"
                >
                  Order Package
                </button>
              </div>
            </div>
          </div>

          <!-- Order Modal / Panel -->
          <div
            v-if="selectedService"
            class="bg-white rounded-2xl border-2 border-primary-200 p-8 shadow-md space-y-5"
          >
            <div class="flex items-start justify-between gap-4">
              <div>
                <h3 class="text-xl font-bold text-slate-900">Order: {{ selectedService.title }}</h3>
                <p class="text-sm text-slate-600">
                  {{ selectedService.currency }} {{ selectedService.price }} • Estimated delivery in
                  {{ selectedService.delivery_days }} days
                </p>
              </div>
              <button
                type="button"
                @click="selectedService = null"
                class="text-sm text-slate-500 hover:text-slate-700 cursor-pointer"
              >
                Close
              </button>
            </div>

            <div
              v-if="!token"
              class="p-5 bg-slate-50 rounded-xl border border-slate-200 flex flex-wrap items-center justify-between gap-4"
            >
              <p class="text-sm text-slate-700">
                Please sign in with your candidate account on
                {{ company?.name || 'this portal' }} to place and track your resume order.
              </p>
              <NuxtLink
                to="/employee/login"
                class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl text-sm transition"
              >
                Sign In to Order
              </NuxtLink>
            </div>

            <form v-else @submit.prevent="submitOrder" class="space-y-4">
              <div>
                <label class="block text-sm font-bold text-slate-700 mb-1"
                  >Current Resume (PDF, DOC, DOCX - optional)</label
                >
                <input
                  type="file"
                  accept=".pdf,.doc,.docx"
                  @change="handleFileChange"
                  class="block w-full text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100"
                />
              </div>
              <div>
                <label class="block text-sm font-bold text-slate-700 mb-1"
                  >Target Role & Notes</label
                >
                <textarea
                  v-model="orderNotes"
                  rows="3"
                  placeholder="Share target job titles, industry, or specific sections you want highlighted..."
                  class="w-full px-4 py-3 border border-slate-300 rounded-xl text-slate-900 focus:ring-2 focus:ring-primary-500 focus:outline-none"
                ></textarea>
              </div>
              <div class="flex items-center gap-3">
                <button
                  type="submit"
                  :disabled="ordering"
                  class="px-6 py-2.5 bg-primary-600 hover:bg-primary-700 disabled:opacity-60 text-white font-semibold rounded-xl text-sm transition cursor-pointer"
                >
                  {{ ordering ? 'Submitting Order...' : 'Submit Resume Order' }}
                </button>
                <button
                  type="button"
                  @click="selectedService = null"
                  class="px-5 py-2.5 border border-slate-300 text-slate-700 font-semibold rounded-xl text-sm hover:bg-slate-50 cursor-pointer"
                >
                  Cancel
                </button>
              </div>
            </form>
          </div>

          <!-- Logged-in Employee Order History -->
          <div
            v-if="token"
            class="bg-white rounded-2xl border border-slate-200 p-8 shadow-xs space-y-4"
          >
            <h2 class="text-xl font-bold text-slate-900">Your Resume Service Orders</h2>
            <p v-if="ordersLoading" class="text-sm text-slate-500">Loading your orders...</p>
            <p v-else-if="orders.length === 0" class="text-sm text-slate-500">
              You have not placed any resume service orders yet.
            </p>
            <div v-else class="overflow-x-auto">
              <table class="min-w-full text-sm text-left border-collapse">
                <thead>
                  <tr class="border-b border-slate-200 text-slate-500 text-xs uppercase">
                    <th class="py-3 pr-4">Package</th>
                    <th class="py-3 pr-4">Amount</th>
                    <th class="py-3 pr-4">Status</th>
                    <th class="py-3 pr-4">Ordered</th>
                    <th class="py-3">Deliverable</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="ord in orders" :key="ord.id" class="border-b border-slate-100">
                    <td class="py-3 pr-4 font-semibold text-slate-900">
                      {{ ord.service?.title || `Package #${ord.service_id}` }}
                    </td>
                    <td class="py-3 pr-4 text-slate-700">
                      {{ ord.service?.currency || '' }} {{ ord.amount }}
                    </td>
                    <td class="py-3 pr-4">
                      <span
                        class="px-2.5 py-0.5 rounded-full text-xs font-semibold capitalize bg-slate-100 text-slate-700"
                      >
                        {{ ord.status.replace(/_/g, ' ') }}
                      </span>
                    </td>
                    <td class="py-3 pr-4 text-slate-500">
                      {{ new Date(ord.created_at).toLocaleDateString() }}
                    </td>
                    <td class="py-3">
                      <a
                        v-if="ord.delivered_resume_path"
                        :href="storageUrl(ord.delivered_resume_path)"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="text-primary-600 hover:underline font-semibold"
                      >
                        Download Completed Resume
                      </a>
                      <span v-else class="text-slate-400">In progress</span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </template>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { useEmployeeAuth } from '~/composables/useEmployeeAuth';
import { usePermissions } from '~/composables/usePermissions';
import { getApiBaseUrl, getCurrentHostname, portalFetch } from '~/utils/api';

const { company } = useThemeConfig();
const { hasFeature } = usePermissions();
const { token, fetchEmployee } = useEmployeeAuth();

definePageMeta({
  layout: false,
});

interface ResumeService {
  id: number;
  title: string;
  slug: string;
  description: string | null;
  price: string;
  currency: string;
  delivery_days: number;
  deliverables: string[] | null;
}

interface ResumeOrder {
  id: number;
  service_id: number;
  amount: string;
  status: string;
  delivered_resume_path: string | null;
  created_at: string;
  service?: {
    id: number;
    title: string;
    currency: string;
    delivery_days: number;
  };
}

const servicesEnabled = computed(() => hasFeature('resume_writing_service'));
const selectedService = ref<ResumeService | null>(null);
const orderNotes = ref('');
const resumeFile = ref<File | null>(null);
const ordering = ref(false);
const orderSuccess = ref<string | null>(null);
const orderError = ref<string | null>(null);
const orders = ref<ResumeOrder[]>([]);
const ordersLoading = ref(false);

const hostname = getCurrentHostname();
const { data: servicesData, pending } = await useAsyncData<ResumeService[]>(
  () => `portal-resume-services-${hostname}`,
  async () => {
    if (!servicesEnabled.value) return [];
    try {
      const res = await portalFetch<{ success: boolean; data: ResumeService[] }>(
        '/api/portal/resume-services',
      );
      return res?.data || [];
    } catch {
      return [];
    }
  },
  { watch: [servicesEnabled] },
);

const services = computed(() => servicesData.value || []);

const loadOrders = async () => {
  if (!token.value) return;
  ordersLoading.value = true;
  try {
    const res = await portalFetch<{ success: boolean; data: ResumeOrder[] }>(
      '/api/employee/resume-service-orders',
      {
        token: token.value,
      },
    );
    orders.value = res?.data || [];
  } catch {
    orders.value = [];
  } finally {
    ordersLoading.value = false;
  }
};

const selectServiceForOrder = (service: ResumeService) => {
  selectedService.value = service;
  orderSuccess.value = null;
  orderError.value = null;
};

const handleFileChange = (event: Event) => {
  const input = event.target as HTMLInputElement;
  resumeFile.value = input.files?.[0] || null;
};

const submitOrder = async () => {
  if (!selectedService.value || !token.value) return;
  ordering.value = true;
  orderSuccess.value = null;
  orderError.value = null;

  try {
    const body = new FormData();
    if (orderNotes.value) body.append('notes', orderNotes.value);
    if (resumeFile.value) body.append('resume_file', resumeFile.value);

    const res = await portalFetch<{ success: boolean; message?: string }>(
      `/api/employee/resume-services/${selectedService.value.id}/order`,
      {
        method: 'POST',
        body,
        token: token.value,
      },
    );
    orderSuccess.value = res?.message || 'Resume service order placed successfully.';
    selectedService.value = null;
    orderNotes.value = '';
    resumeFile.value = null;
    await loadOrders();
  } catch (err: any) {
    orderError.value = err?.data?.message || 'Unable to submit order. Please try again.';
  } finally {
    ordering.value = false;
  }
};

const storageUrl = (path: string) => {
  if (path.startsWith('http://') || path.startsWith('https://')) return path;
  return `${getApiBaseUrl().replace(/\/$/, '')}/storage/${path.replace(/^\//, '')}`;
};

onMounted(async () => {
  if (token.value) {
    await fetchEmployee();
    await loadOrders();
  }
});

useHead({
  title: computed(() => `Resume Services - ${company.value?.name || 'Job Portal'}`),
});
</script>
