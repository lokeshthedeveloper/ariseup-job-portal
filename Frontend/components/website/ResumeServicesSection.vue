<template>
  <section
    v-if="isVisible"
    :class="[
      profile.pageBgClass,
      spacingClass,
      profile.fontClass,
      sectionFrameClass,
      'min-h-[65vh]',
    ]"
    :style="containerStyle"
  >
    <div :class="[containerClass, 'space-y-10']">
      <div class="space-y-2" :class="sectionHeaderAlignClass(true)">
        <span :class="profile.kickerClass">{{ company?.name || 'Career Services' }}</span>
        <h1 class="text-4xl mt-1" :class="profile.headingClass" :style="headingStyle">
          {{ headingText || 'Resume Writing Services' }}
        </h1>
        <p class="text-base md:text-lg" :class="profile.mutedTextClass" :style="subheadingStyle">
          {{
            subheadingText ||
            `Professional ATS-ready resume crafting and career narrative reviews provided by ${company?.name || 'our experts'}.`
          }}
        </p>
      </div>

      <ThemeEmptyState
        v-if="!servicesEnabled"
        :theme-slug="themeSlug"
        title="Resume Writing Services Unavailable"
        description="Resume writing packages are currently not active on this portal."
        action-label="Return Home"
        action-to="/"
      />

      <template v-else>
        <div v-if="orderSuccess" :class="successBannerClass">{{ orderSuccess }}</div>
        <div v-if="orderError" :class="errorBannerClass">{{ orderError }}</div>

        <div v-if="pending" class="grid gap-6" :class="effectiveGridClass">
          <div v-for="i in 3" :key="i" class="p-8 animate-pulse space-y-4" :class="cardClass">
            <div class="h-6 bg-current opacity-15 rounded w-2/3" />
            <div class="h-8 bg-current opacity-15 rounded w-1/3" />
            <div class="h-4 bg-current opacity-10 rounded w-full" />
          </div>
        </div>

        <ThemeEmptyState
          v-else-if="services.length === 0"
          :theme-slug="themeSlug"
          title="No resume packages published yet"
          :description="`Contact ${company?.name || 'our team'} for personalized resume assistance.`"
          action-label="Contact Team"
          action-to="/contact"
        />

        <div v-else class="grid gap-6" :class="effectiveGridClass">
          <div
            v-for="service in services"
            :key="service.id"
            class="p-8 flex flex-col justify-between gap-6"
            :class="[cardClass, profile.cardHoverClass]"
          >
            <div class="space-y-4">
              <span
                class="inline-block px-3 py-1 text-xs font-semibold"
                :class="profile.badgeClass"
              >
                {{ service.delivery_days }} Day Delivery
              </span>
              <h2 class="text-2xl" :class="profile.headingClass">{{ service.title }}</h2>
              <div class="text-3xl" :class="profile.headingClass">
                {{ service.currency }} {{ service.price }}
              </div>
              <p
                v-if="service.description"
                class="text-sm leading-relaxed"
                :class="profile.bodyTextClass"
              >
                {{ service.description }}
              </p>
              <ul
                v-if="service.deliverables && service.deliverables.length > 0"
                class="space-y-2 pt-3 border-t text-sm"
                :class="[profile.dividerClass, profile.bodyTextClass]"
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

            <button
              type="button"
              class="w-full py-3 text-sm cursor-pointer"
              :class="buttonClass"
              :style="buttonStyle"
              @click="selectServiceForOrder(service)"
            >
              {{ buttonText || 'Order Package' }}
            </button>
          </div>
        </div>

        <div
          v-if="selectedService"
          class="p-8 ring-2 ring-primary-500/40 space-y-5"
          :class="cardClass"
        >
          <div class="flex items-start justify-between gap-4">
            <div>
              <h3 class="text-xl" :class="profile.headingClass">
                Order: {{ selectedService.title }}
              </h3>
              <p class="text-sm" :class="profile.mutedTextClass">
                {{ selectedService.currency }} {{ selectedService.price }} &bull; Estimated delivery
                in {{ selectedService.delivery_days }} days
              </p>
            </div>
            <button
              type="button"
              class="text-sm hover:underline cursor-pointer"
              :class="profile.mutedTextClass"
              @click="selectedService = null"
            >
              Close
            </button>
          </div>

          <div
            v-if="!token"
            class="p-5 border rounded-xl flex flex-wrap items-center justify-between gap-4"
            :class="profile.dividerClass"
          >
            <p class="text-sm" :class="profile.bodyTextClass">
              Please sign in with your candidate account on {{ company?.name || 'this portal' }} to
              place and track your resume order.
            </p>
            <NuxtLink to="/employee/login" class="px-5 py-2.5 text-sm" :class="buttonClass">
              Sign In to Order
            </NuxtLink>
          </div>

          <form v-else class="space-y-4" @submit.prevent="submitOrder">
            <div>
              <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
                Current Resume (PDF, DOC, DOCX - optional)
              </label>
              <input
                type="file"
                accept=".pdf,.doc,.docx"
                class="block w-full text-sm file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-primary-50 file:text-primary-700"
                :class="profile.mutedTextClass"
                @change="handleFileChange"
              />
            </div>
            <div>
              <label class="block text-sm font-semibold mb-1" :class="profile.bodyTextClass">
                Target Role &amp; Notes
              </label>
              <textarea
                v-model="orderNotes"
                rows="3"
                placeholder="Share target job titles, industry, or specific sections you want highlighted..."
                class="w-full px-4 py-3 text-sm outline-none"
                :class="inputClass"
              />
            </div>
            <div class="flex items-center gap-3">
              <button
                type="submit"
                :disabled="ordering"
                class="px-6 py-2.5 text-sm cursor-pointer disabled:opacity-60"
                :class="buttonClass"
                :style="buttonStyle"
              >
                {{ ordering ? 'Submitting Order...' : 'Submit Resume Order' }}
              </button>
              <button
                type="button"
                class="px-5 py-2.5 text-sm cursor-pointer"
                :class="profile.outlineBtnClass"
                @click="selectedService = null"
              >
                Cancel
              </button>
            </div>
          </form>
        </div>

        <div v-if="token" class="p-8 space-y-4" :class="cardClass">
          <h2 class="text-xl" :class="profile.headingClass">Your Resume Service Orders</h2>
          <p v-if="ordersLoading" class="text-sm" :class="profile.mutedTextClass">
            Loading your orders...
          </p>
          <p v-else-if="orders.length === 0" class="text-sm" :class="profile.mutedTextClass">
            You have not placed any resume service orders yet.
          </p>
          <div v-else class="overflow-x-auto">
            <table class="min-w-full text-sm text-left border-collapse">
              <thead>
                <tr
                  class="border-b text-xs uppercase"
                  :class="[profile.dividerClass, profile.mutedTextClass]"
                >
                  <th class="py-3 pr-4">Package</th>
                  <th class="py-3 pr-4">Amount</th>
                  <th class="py-3 pr-4">Status</th>
                  <th class="py-3 pr-4">Ordered</th>
                  <th class="py-3">Deliverable</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="ord in orders"
                  :key="ord.id"
                  class="border-b"
                  :class="profile.dividerClass"
                >
                  <td class="py-3 pr-4 font-semibold" :class="profile.headingClass">
                    {{ ord.service?.title || `Package #${ord.service_id}` }}
                  </td>
                  <td class="py-3 pr-4" :class="profile.bodyTextClass">
                    {{ ord.service?.currency || '' }} {{ ord.amount }}
                  </td>
                  <td class="py-3 pr-4">
                    <span
                      class="px-2.5 py-0.5 text-xs font-semibold capitalize"
                      :class="profile.badgeClass"
                    >
                      {{ ord.status.replace(/_/g, ' ') }}
                    </span>
                  </td>
                  <td class="py-3 pr-4" :class="profile.mutedTextClass">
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
                    <span v-else :class="profile.mutedTextClass">In progress</span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </template>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { useEmployeeAuth } from '~/composables/useEmployeeAuth';
import { usePermissions } from '~/composables/usePermissions';
import { getApiBaseUrl, getCurrentHostname, portalFetch } from '~/utils/api';
import { getGridColumnsClass } from '~/utils/themeTokens';
import ThemeEmptyState from './shared/ThemeEmptyState.vue';

const { company } = useThemeConfig();
const { hasFeature } = usePermissions();
const { token, fetchEmployee } = useEmployeeAuth();

const {
  isVisible,
  headingText,
  subheadingText,
  buttonText,
  containerStyle,
  headingStyle,
  subheadingStyle,
  buttonStyle,
  themeSlug,
  profile,
  cardClass,
  inputClass,
  buttonClass,
  containerClass,
  sectionFrameClass,
  spacingClass,
  columns,
  errorBannerClass,
  successBannerClass,
  sectionHeaderAlignClass,
} = useResolvedSectionTheme('resume-services-section', {
  heading_text: 'Resume Writing Services',
  subheading_text: 'Professional ATS-ready resume crafting and career narrative reviews.',
  button_text: 'Order Package',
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
const effectiveGridClass = computed(() => getGridColumnsClass(columns.value || '3'));

const loadOrders = async () => {
  if (!token.value) return;
  ordersLoading.value = true;
  try {
    const res = await portalFetch<{ success: boolean; data: ResumeOrder[] }>(
      '/api/employee/resume-service-orders',
      { token: token.value },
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
</script>
