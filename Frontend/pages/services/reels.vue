<template>
  <NuxtLayout name="theme">
    <PortalWorkspaceShell
      kicker="Helper Work Reels"
      :title="t('reelsHeading')"
      :subtitle="t('hubSubtitle')"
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
          <NuxtLink to="/services" class="px-3.5 py-2 text-xs" :class="uiProfile.outlineBtnClass">
            ← Services Hub
          </NuxtLink>
        </div>
      </template>

      <template #default="{ profile, cardClass, inputClass, primaryBtnClass, outlineBtnClass }">
        <form
          v-if="employeeToken"
          class="p-5 sm:p-6 grid grid-cols-1 md:grid-cols-3 gap-3"
          :class="cardClass"
          @submit.prevent="publishReel"
        >
          <input
            v-model="reelForm.caption_en"
            type="text"
            required
            placeholder="Work showcase caption (EN)"
            class="px-3 py-2 text-sm"
            :class="inputClass"
          />
          <input
            v-model="reelForm.caption_hi"
            type="text"
            placeholder="कार्य विवरण (हिंदी)"
            class="px-3 py-2 text-sm"
            :class="inputClass"
          />
          <div class="flex gap-2">
            <input
              v-model="reelForm.video_url"
              type="url"
              placeholder="Video / Portfolio URL"
              class="flex-1 px-3 py-2 text-sm"
              :class="inputClass"
            />
            <button type="submit" class="px-4 py-2 text-xs cursor-pointer" :class="primaryBtnClass">
              {{ t('postReel') }}
            </button>
          </div>
        </form>

        <ThemeEmptyState
          v-if="reels.length === 0"
          title="No showcase reels yet"
          description="Published service showcase clips will appear here."
        />
        <div v-else class="grid grid-cols-1 md:grid-cols-3 gap-5">
          <div
            v-for="reel in reels"
            :key="reel.id"
            class="p-5 space-y-3"
            :class="[cardClass, profile.motionClass]"
          >
            <p class="text-xs font-bold uppercase tracking-wider" :class="profile.badgeClass">
              {{
                locale === 'hi'
                  ? reel.service_category?.name_hi || 'कार्य रील'
                  : reel.service_category?.name_en || 'Work Showcase'
              }}
            </p>
            <p class="text-sm font-medium" :class="profile.headingClass">
              {{ locale === 'hi' && reel.caption_hi ? reel.caption_hi : reel.caption_en }}
            </p>
            <a
              v-if="reel.video_url"
              :href="reel.video_url"
              target="_blank"
              rel="noopener noreferrer"
              class="text-xs break-all block"
              :class="profile.linkClass"
            >
              {{ reel.video_url }}
            </a>
            <div
              class="pt-2 border-t flex justify-between items-center text-xs"
              :class="profile.dividerClass"
            >
              <span :class="profile.mutedTextClass">❤ {{ reel.likes_count }}</span>
              <button
                type="button"
                class="px-3 py-1 text-xs cursor-pointer"
                :class="outlineBtnClass"
                @click="like(reel.id)"
              >
                {{ t('likeReel') }}
              </button>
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
import ThemeEmptyState from '~/components/website/shared/ThemeEmptyState.vue';
import { portalFetch } from '~/utils/api';
import { getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

definePageMeta({ layout: false });

const { company, themeSlug } = useThemeConfig();
const uiProfile = computed(() => getThemeProfile(normalizeThemeSlug(themeSlug.value)));
const { locale, toggleLocale, t } = useHyperlocalLocale();
const { token: employeeToken } = useEmployeeAuth();

const reels = ref<Array<Record<string, any>>>([]);
const reelForm = reactive({ caption_en: '', caption_hi: '', video_url: '' });

const loadReels = async () => {
  try {
    const res = await portalFetch<any>('/api/portal/services/reels');
    reels.value = res?.data?.data || [];
  } catch {
    reels.value = [];
  }
};

const publishReel = async () => {
  await portalFetch('/api/seeker/reels', {
    method: 'POST',
    token: employeeToken.value,
    body: { ...reelForm },
  });
  reelForm.caption_en = '';
  reelForm.caption_hi = '';
  reelForm.video_url = '';
  await loadReels();
};

const like = async (id: number) => {
  await portalFetch(`/api/portal/services/reels/${id}/like`, { method: 'POST' });
  await loadReels();
};

onMounted(loadReels);
useHead({ title: computed(() => `Work Reels - ${company.value?.name || 'Job Portal'}`) });
</script>
