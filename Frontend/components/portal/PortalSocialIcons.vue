<template>
  <div v-if="socialLinks.length > 0" class="flex flex-wrap items-center gap-3">
    <a
      v-for="item in socialLinks"
      :key="item.key"
      :href="item.url"
      target="_blank"
      rel="noopener noreferrer"
      :aria-label="item.label"
      :title="item.label"
      :class="linkClass"
    >
      <svg
        v-if="item.key === 'facebook'"
        class="w-4 h-4 fill-current"
        viewBox="0 0 24 24"
        aria-hidden="true"
      >
        <path
          d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z"
        />
      </svg>
      <svg
        v-else-if="item.key === 'twitter'"
        class="w-4 h-4 fill-current"
        viewBox="0 0 24 24"
        aria-hidden="true"
      >
        <path
          d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"
        />
      </svg>
      <svg
        v-else-if="item.key === 'linkedin'"
        class="w-4 h-4 fill-current"
        viewBox="0 0 24 24"
        aria-hidden="true"
      >
        <path
          d="M19 3a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h14m-.5 15.5v-5.3a3.26 3.26 0 00-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 011.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 001.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 00-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"
        />
      </svg>
      <svg
        v-else-if="item.key === 'youtube'"
        class="w-4 h-4 fill-current"
        viewBox="0 0 24 24"
        aria-hidden="true"
      >
        <path
          d="M23.498 6.186a3.016 3.016 0 00-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 00.502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 002.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 002.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"
        />
      </svg>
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
