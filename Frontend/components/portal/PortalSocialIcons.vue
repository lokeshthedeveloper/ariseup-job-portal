<template>
  <div v-if="socialLinks.length > 0" class="flex flex-wrap items-center gap-3">
    <a
      v-for="item in socialLinks"
      :key="item.key"
      :href="item.url"
      target="_blank"
      rel="noopener noreferrer"
      :aria-label="item.label"
      :class="linkClass"
    >
      <span class="text-xs font-bold uppercase">{{ item.key.slice(0, 2) }}</span>
    </a>
  </div>
</template>

<script setup lang="ts">
defineProps({
  linkClass: {
    type: String,
    default:
      'w-9 h-9 rounded-full bg-primary-100 text-primary-700 hover:bg-primary-600 hover:text-white flex items-center justify-center transition',
  },
});

const { socialLinks } = usePortalNavigation();
</script>
