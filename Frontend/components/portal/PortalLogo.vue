<template>
  <NuxtLink to="/" class="inline-flex items-center gap-3 focus:outline-none">
    <img v-if="companyLogoUrl" :src="companyLogoUrl" :alt="brandLabel" :class="resolvedImgClass" />
    <div v-else :class="[resolvedBoxClass, badgeClass]">
      <svg
        :class="[resolvedIconClass, 'text-white']"
        fill="none"
        stroke="currentColor"
        viewBox="0 0 24 24"
      >
        <path
          stroke-linecap="round"
          stroke-linejoin="round"
          stroke-width="2"
          d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
        />
      </svg>
    </div>
    <span :class="[titleClass, sizeTokens.titleClass]" :style="titleStyle">{{ brandLabel }}</span>
  </NuxtLink>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { getLogoSizeTokens, type LogoSize } from '~/utils/themePatterns';

const props = defineProps({
  headingText: {
    type: String,
    default: '',
  },
  logoSize: {
    type: String as () => LogoSize | undefined,
    default: undefined,
  },
  logoClass: {
    type: String,
    default: '',
  },
  badgeClass: {
    type: String,
    default: 'bg-primary-600 flex items-center justify-center shrink-0',
  },
  titleClass: {
    type: String,
    default: 'font-bold text-gray-900',
  },
  titleStyle: {
    type: Object as () => Record<string, string>,
    default: () => ({}),
  },
});

const { companyName, companyLogoUrl, companyLogoSize } = usePortalNavigation();

const effectiveSize = computed<LogoSize>(() => {
  const candidate = props.logoSize || companyLogoSize.value;
  return candidate === 'small' || candidate === 'large' ? candidate : 'medium';
});

const sizeTokens = computed(() => getLogoSizeTokens(effectiveSize.value));
const resolvedImgClass = computed(() => props.logoClass || sizeTokens.value.imgClass);
const resolvedBoxClass = computed(() => sizeTokens.value.boxClass);
const resolvedIconClass = computed(() => sizeTokens.value.iconClass);

const brandLabel = computed(() => {
  if (props.headingText && props.headingText !== 'Company Portal') {
    return props.headingText;
  }
  return companyName.value;
});
</script>
