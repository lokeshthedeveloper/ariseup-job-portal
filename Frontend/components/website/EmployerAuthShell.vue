<template>
  <section
    v-if="isVisible"
    :class="[profile.pageBgClass, spacingClass, profile.fontClass, 'min-h-[calc(100vh-10rem)]']"
    :style="containerStyle"
  >
    <div :class="[containerClass]">
      <div
        v-if="formLayout === 'centered' || mediaPosition === 'none'"
        :class="[
          'mx-auto space-y-6',
          componentSlug === 'employer-registration' || formLayout === 'wide'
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
        <div class="p-6 md:p-8" :class="cardClass">
          <slot
            :profile="profile"
            :input-class="inputClass"
            :button-class="buttonClass"
            :is-dark="isDark"
          />
        </div>
      </div>

      <div v-else class="grid gap-10 lg:grid-cols-12 items-center">
        <div class="lg:col-span-5 space-y-5" :class="mediaPosition === 'left' ? 'lg:order-2' : ''">
          <span :class="profile.kickerClass">{{ badge || 'Employer Workspace' }}</span>
          <h1 class="text-4xl mt-1" :class="profile.headingClass" :style="headingStyle">
            {{ headingText || title }}
          </h1>
          <p
            class="text-base leading-relaxed"
            :class="profile.mutedTextClass"
            :style="subheadingStyle"
          >
            {{ subheadingText || subtitle }}
          </p>
          <div class="p-5" :class="cardClass">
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
              componentSlug === 'employer-registration' || formLayout === 'wide'
                ? 'max-w-2xl'
                : 'max-w-lg',
            ]"
          >
            <slot
              :profile="profile"
              :input-class="inputClass"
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
  profile,
  cardClass,
  inputClass,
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
</script>
