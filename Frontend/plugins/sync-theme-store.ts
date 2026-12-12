import { defineNuxtPlugin } from '#app';
import { watch } from 'vue';
import { useThemeStore } from '~/stores/theme';

export default defineNuxtPlugin({
  name: 'sync-theme-store',
  dependsOn: ['pinia'],
  setup(nuxtApp) {
    const themeConfig = useState('themeConfig');
    const store = useThemeStore();

    // Sync immediate value (fully populated during client-side hydration)
    if (themeConfig.value) {
      store.setConfig(themeConfig.value as any);
    }

    // Watch for any future updates
    watch(
      themeConfig,
      (newVal) => {
        if (newVal) {
          store.setConfig(newVal as any);
        }
      },
      { deep: true },
    );
  },
});
