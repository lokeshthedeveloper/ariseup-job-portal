<template>
  <NuxtLayout name="theme">
    <PortalWorkspaceShell
      kicker="Household & Local Client"
      :title="t('providerTitle')"
      subtitle="Post local tasks, manage helper requests, and monitor live GPS visits."
    >
      <template #header-actions>
        <div class="flex flex-wrap gap-2">
          <button
            type="button"
            class="px-3.5 py-2 text-xs cursor-pointer"
            :class="uiProfile.outlineBtnClass"
            @click="toggleLocale"
          >
            {{ locale === 'en' ? 'हिंदी (HI)' : 'English (EN)' }}
          </button>
          <NuxtLink
            to="/services/find"
            class="px-3.5 py-2 text-xs"
            :class="uiProfile.primaryBtnClass"
          >
            Find Nearby Helpers
          </NuxtLink>
        </div>
      </template>

      <template #default="{ profile, cardClass, inputClass, primaryBtnClass, subPanelClass }">
        <ThemeAlertBanner variant="success" :message="statusMsg" />

        <form
          class="p-6 grid grid-cols-1 md:grid-cols-3 gap-3"
          :class="cardClass"
          @submit.prevent="postLocalJob"
        >
          <input
            v-model="jobForm.title"
            type="text"
            required
            placeholder="Task Title (English, e.g. Plumber needed)"
            class="px-3 py-2 text-sm"
            :class="inputClass"
          />
          <input
            v-model="jobForm.title_hi"
            type="text"
            placeholder="काम का नाम (हिंदी, जैसे प्लंबर चाहिए)"
            class="px-3 py-2 text-sm"
            :class="inputClass"
          />
          <input
            v-model="jobForm.location_text"
            type="text"
            required
            placeholder="Locality / Address"
            class="px-3 py-2 text-sm"
            :class="inputClass"
          />
          <input
            v-model.number="jobForm.salary_min"
            type="number"
            min="0"
            placeholder="Offer Rate (INR)"
            class="px-3 py-2 text-sm"
            :class="inputClass"
          />
          <input
            v-model="jobForm.description"
            type="text"
            required
            placeholder="Task details"
            class="px-3 py-2 text-sm"
            :class="inputClass"
          />
          <button type="submit" class="px-4 py-2 text-sm cursor-pointer" :class="primaryBtnClass">
            Post Instant Local Task
          </button>
        </form>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div class="p-6 space-y-3" :class="cardClass">
            <h2 class="text-base" :class="profile.headingClass">
              Sent Connect / Contact Requests ({{ requests.length }})
            </h2>
            <p v-if="requests.length === 0" class="text-sm" :class="profile.mutedTextClass">
              No requests sent yet.
            </p>
            <div
              v-for="r in requests"
              :key="r.id"
              class="p-3 text-xs flex justify-between items-center gap-2"
              :class="subPanelClass"
            >
              <div>
                <strong :class="profile.headingClass">{{ r.helper_name }}</strong>
                <p :class="profile.mutedTextClass">{{ r.request_kind }} ({{ r.status }})</p>
                <p v-if="r.helper_phone" class="font-bold text-emerald-600 dark:text-emerald-400">
                  Phone: {{ r.helper_phone }}
                </p>
              </div>
              <ThemeStatusBadge
                :label="String(r.status)"
                :tone="r.status === 'accepted' ? 'success' : 'neutral'"
              />
            </div>
          </div>

          <div class="p-6 space-y-3" :class="cardClass">
            <h2 class="text-base" :class="profile.headingClass">
              Picked Tasks &amp; Live Tracking ({{ activePicks.length }})
            </h2>
            <p v-if="activePicks.length === 0" class="text-sm" :class="profile.mutedTextClass">
              No active picked tasks yet.
            </p>
            <div
              v-for="pk in activePicks"
              :key="pk.id"
              class="p-3 text-xs space-y-1"
              :class="subPanelClass"
            >
              <div class="flex justify-between items-center gap-2 font-bold">
                <span :class="profile.headingClass">{{ pk.job_posting?.title }}</span>
                <ThemeStatusBadge :label="String(pk.status)" tone="primary" />
              </div>
              <p :class="profile.bodyTextClass">Assigned: {{ pk.seeker?.fullname }}</p>
              <p
                v-if="pk.tracking_session?.last_latitude"
                class="font-mono text-xs"
                :class="profile.mutedTextClass"
              >
                GPS: {{ pk.tracking_session.last_latitude }},
                {{ pk.tracking_session.last_longitude }}
              </p>
            </div>
          </div>
        </div>
      </template>
    </PortalWorkspaceShell>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import PortalWorkspaceShell from '~/components/website/PortalWorkspaceShell.vue';
import ThemeAlertBanner from '~/components/ui/ThemeAlertBanner.vue';
import ThemeStatusBadge from '~/components/ui/ThemeStatusBadge.vue';
import { portalFetch } from '~/utils/api';
import { getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

definePageMeta({ layout: false, middleware: 'employer-auth' });

const { company, themeSlug } = useThemeConfig();
const uiProfile = computed(() => getThemeProfile(normalizeThemeSlug(themeSlug.value)));
const { token } = useEmployerAuth();
const { locale, toggleLocale, t } = useHyperlocalLocale();

const requests = ref<Array<Record<string, any>>>([]);
const activePicks = ref<Array<Record<string, any>>>([]);
const statusMsg = ref<string | null>(null);

const jobForm = reactive({
  title: '',
  title_hi: '',
  location_text: '',
  salary_min: 500,
  description: '',
});

const loadAll = async () => {
  const res = await portalFetch<any>('/api/provider/dashboard', { token: token.value });
  requests.value = res?.data?.requests || [];
  activePicks.value = res?.data?.active_picks || [];
};

const postLocalJob = async () => {
  await portalFetch('/api/provider/jobs', {
    method: 'POST',
    token: token.value,
    body: { ...jobForm },
  });
  statusMsg.value = 'Local task published.';
  jobForm.title = '';
  jobForm.title_hi = '';
  jobForm.location_text = '';
  jobForm.description = '';
  await loadAll();
};

onMounted(loadAll);
useHead({
  title: computed(() => `Provider Services Console - ${company.value?.name || 'Job Portal'}`),
});
</script>
