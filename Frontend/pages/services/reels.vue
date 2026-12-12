<template>
  <NuxtLayout name="theme">
    <div class="py-10 bg-slate-50 min-h-[75vh]" :class="getSectionFrameClass(layoutStructure)">
      <div :class="[getLayoutContainerClass(layoutStructure), 'space-y-6']">
        <div
          class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs flex flex-wrap items-center justify-between gap-3"
        >
          <div>
            <h1 class="text-2xl font-extrabold text-slate-900">{{ t('reelsHeading') }}</h1>
            <p class="text-xs text-slate-600">{{ t('hubSubtitle') }}</p>
          </div>
          <div class="flex gap-2">
            <button
              type="button"
              @click="toggleLocale"
              class="px-3 py-1.5 bg-amber-100 text-amber-900 rounded-xl text-xs font-bold cursor-pointer"
            >
              {{ locale === 'en' ? 'हिंदी (HI)' : 'English (EN)' }}
            </button>
            <NuxtLink
              to="/services"
              class="px-3 py-1.5 bg-white border border-slate-300 rounded-xl text-xs font-semibold text-slate-700"
            >
              ← Services Hub
            </NuxtLink>
          </div>
        </div>

        <form
          v-if="employeeToken"
          @submit.prevent="publishReel"
          class="bg-white p-6 rounded-2xl border border-slate-200 shadow-xs grid grid-cols-1 md:grid-cols-3 gap-3"
        >
          <input
            v-model="reelForm.caption_en"
            type="text"
            required
            placeholder="Work showcase caption (EN)"
            class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
          />
          <input
            v-model="reelForm.caption_hi"
            type="text"
            placeholder="कार्य विवरण (हिंदी)"
            class="px-3 py-2 border border-slate-300 rounded-xl text-sm"
          />
          <div class="flex gap-2">
            <input
              v-model="reelForm.video_url"
              type="url"
              placeholder="Video / Portfolio URL"
              class="flex-1 px-3 py-2 border border-slate-300 rounded-xl text-sm"
            />
            <button
              type="submit"
              class="px-4 py-2 bg-primary-600 text-white rounded-xl text-xs font-semibold cursor-pointer"
            >
              {{ t('postReel') }}
            </button>
          </div>
        </form>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
          <div
            v-for="reel in reels"
            :key="reel.id"
            class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3"
          >
            <p class="text-xs font-semibold text-primary-600">
              {{
                locale === 'hi'
                  ? reel.service_category?.name_hi || 'कार्य रील'
                  : reel.service_category?.name_en || 'Work Showcase'
              }}
            </p>
            <p class="text-sm font-medium text-slate-900">
              {{ locale === 'hi' && reel.caption_hi ? reel.caption_hi : reel.caption_en }}
            </p>
            <a
              v-if="reel.video_url"
              :href="reel.video_url"
              target="_blank"
              rel="noopener noreferrer"
              class="text-xs text-indigo-600 hover:underline break-all"
            >
              {{ reel.video_url }}
            </a>
            <div class="pt-2 border-t border-slate-100 flex justify-between items-center text-xs">
              <span class="text-slate-500">❤ {{ reel.likes_count }}</span>
              <button
                type="button"
                @click="like(reel.id)"
                class="px-3 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold rounded-lg cursor-pointer"
              >
                {{ t('likeReel') }}
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { portalFetch } from '~/utils/api';
import { getLayoutContainerClass, getSectionFrameClass } from '~/utils/themeTokens';

definePageMeta({ layout: false });

const { company, layoutStructure } = useThemeConfig();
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
