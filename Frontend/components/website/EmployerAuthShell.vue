<template>
  <section
    v-if="isVisible"
    :class="[
      authBgClass,
      spacingClass,
      profile.fontClass,
      'min-h-[calc(100vh-10rem)] relative overflow-hidden',
    ]"
    :style="containerStyle"
  >
    <div
      v-if="isDark"
      class="pointer-events-none absolute -top-24 -right-24 w-96 h-96 rounded-full bg-primary-600/20 blur-3xl"
    />

    <div :class="[containerClass, 'relative z-10']">
      <!-- Centered Mode (or Classic editorial / Corporate formal centered option) -->
      <div
        v-if="
          formLayout === 'centered' || mediaPosition === 'none' || profile.slug === 'light-theme'
        "
        :class="[
          'mx-auto space-y-6',
          cardWidth
            ? ''
            : componentSlug === 'employer-registration' || formLayout === 'wide'
              ? 'max-w-2xl'
              : 'max-w-md',
        ]"
      >
        <div class="text-center space-y-2">
          <span :class="profile.kickerClass">{{
            badge || company?.name || 'Employer Portal'
          }}</span>
          <h1 class="text-3xl mt-1" :class="profile.headingClass" :style="headingStyle">
            {{ headingText || title }}
          </h1>
          <p class="text-sm" :class="profile.mutedTextClass" :style="subheadingStyle">
            {{ subheadingText || subtitle }}
          </p>
        </div>
        <div class="p-6 md:p-8" :class="cardClass" :style="cardSurfaceStyle">
          <slot
            :profile="profile"
            :input-class="inputClass"
            :select-class="selectClass"
            :button-class="buttonClass"
            :is-dark="isDark"
          />
        </div>
      </div>

      <!-- Split Mode (Distinct per theme!) -->
      <div v-else class="grid gap-10 lg:grid-cols-12 items-center">
        <div class="lg:col-span-5 space-y-5" :class="mediaPosition === 'left' ? 'lg:order-2' : ''">
          <span :class="profile.kickerClass">{{ badge || 'Employer Workspace' }}</span>
          <h1
            class="text-3xl sm:text-4xl mt-1 leading-tight"
            :class="profile.headingClass"
            :style="headingStyle"
          >
            {{ headingText || title }}
          </h1>
          <p
            class="text-base leading-relaxed"
            :class="profile.mutedTextClass"
            :style="subheadingStyle"
          >
            {{ subheadingText || subtitle }}
          </p>

          <!-- Theme-Distinct Side Info Block -->
          <SectionMediaSlot
            v-if="sectionImageUrl"
            variant="auth"
            :src="sectionImageUrl"
            :size="sectionImageSize"
            :alt="company?.name || 'Employer Portal'"
          />
          <div
            v-if="profile.slug === 'bold'"
            class="bg-amber-300 border-4 border-slate-950 p-5 shadow-[6px_6px_0px_0px_rgba(15,23,42,1)]"
          >
            <p class="text-xs font-black uppercase text-slate-950">Authorized Portal</p>
            <p class="mt-1 text-xl font-black uppercase text-slate-950">
              {{ company?.name || 'Your Portal' }}
            </p>
          </div>
          <div
            v-else-if="profile.slug === 'creative'"
            class="rounded-3xl bg-gradient-to-tr from-primary-600 to-secondary-600 p-6 text-white shadow-xl"
          >
            <p class="text-xs font-extrabold uppercase tracking-widest text-white/80">
              Employer Studio
            </p>
            <p class="mt-1 text-xl font-extrabold">{{ company?.name || 'Your Portal' }}</p>
          </div>
          <div v-else class="p-5" :class="cardClass" :style="cardSurfaceStyle">
            <p
              class="text-xs font-semibold uppercase tracking-wider"
              :class="profile.mutedTextClass"
            >
              Authorized Hiring Portal
            </p>
            <p class="mt-1.5 text-lg" :class="profile.headingClass">
              {{ company?.name || 'Your Portal' }}
            </p>
          </div>
        </div>

        <div
          class="lg:col-span-7 flex justify-center"
          :class="mediaPosition === 'left' ? 'lg:order-1' : ''"
        >
          <div
            class="w-full p-6 md:p-8"
            :class="[
              cardClass,
              cardWidth
                ? ''
                : componentSlug === 'employer-registration' || formLayout === 'wide'
                  ? 'max-w-2xl'
                  : 'max-w-lg',
            ]"
            :style="cardSurfaceStyle"
          >
            <slot
              :profile="profile"
              :input-class="inputClass"
              :select-class="selectClass"
              :button-class="buttonClass"
              :is-dark="isDark"
            />
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import SectionMediaSlot from '~/components/website/shared/SectionMediaSlot.vue';

interface Props {
  componentSlug: 'employer-login' | 'employer-registration';
  title: string;
  subtitle: string;
  badge?: string;
}

const props = defineProps<Props>();
const { company } = useThemeConfig();

const {
  isVisible,
  headingText,
  subheadingText,
  containerStyle,
  headingStyle,
  subheadingStyle,
  sectionImageUrl,
  sectionImageSize,
  profile,
  cardClass,
  cardWidth,
  cardSurfaceStyle,
  inputClass,
  selectClass,
  buttonClass,
  containerClass,
  spacingClass,
  formLayout,
  mediaPosition,
  isDark,
} = useResolvedSectionTheme(props.componentSlug, {
  heading_text: props.title,
  subheading_text: props.subtitle,
});

const authBgClass = computed(() => profile.value.pageBgClass);
</script>
