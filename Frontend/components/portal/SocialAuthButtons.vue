<template>
  <div v-if="hasAnyProvider" class="space-y-3">
    <div class="flex flex-col sm:flex-row gap-3">
      <a
        v-if="authSettings.enable_google_login"
        :href="googleUrl"
        class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold transition border rounded-lg cursor-pointer"
        :class="profile.outlineBtnClass"
      >
        <span class="font-bold text-base leading-none">G</span>
        <span>Continue with Google</span>
      </a>
      <a
        v-if="authSettings.enable_linkedin_login"
        :href="linkedinUrl"
        class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold transition border rounded-lg cursor-pointer"
        :class="profile.outlineBtnClass"
      >
        <span class="font-bold text-sm leading-none">in</span>
        <span>Continue with LinkedIn</span>
      </a>
    </div>

    <div
      v-if="authSettings.enable_email_password_login && showDivider"
      class="relative flex py-2 items-center"
    >
      <div class="flex-grow border-t" :class="profile.dividerClass" />
      <span
        class="flex-shrink mx-3 text-xs uppercase tracking-wider"
        :class="profile.mutedTextClass"
      >
        Or use email &amp; password
      </span>
      <div class="flex-grow border-t" :class="profile.dividerClass" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getSocialAuthUrl } from '~/utils/api';
import { getThemeProfile, normalizeThemeSlug } from '~/utils/themeTokens';

interface Props {
  persona?: 'employee' | 'employer';
  returnPath?: string;
  showDivider?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  persona: 'employee',
  returnPath: '/employee/oauth-callback',
  showDivider: true,
});

const { authSettings, themeSlug } = useThemeConfig();
const profile = computed(() => getThemeProfile(normalizeThemeSlug(themeSlug.value)));

const hasAnyProvider = computed(
  () => authSettings.value.enable_google_login || authSettings.value.enable_linkedin_login,
);

const googleUrl = computed(() => getSocialAuthUrl('google', props.persona, props.returnPath));
const linkedinUrl = computed(() => getSocialAuthUrl('linkedin', props.persona, props.returnPath));
</script>
