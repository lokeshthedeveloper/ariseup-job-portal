import js from '@eslint/js';
import globals from 'globals';
import tseslint from 'typescript-eslint';
import pluginVue from 'eslint-plugin-vue';
import eslintConfigPrettier from 'eslint-config-prettier';

export default [
  {
    ignores: ['.nuxt/**', '.output/**', 'dist/**', 'node_modules/**', 'public/**', '*.min.js'],
  },
  js.configs.recommended,
  ...tseslint.configs.recommended,
  ...pluginVue.configs['flat/recommended'],
  {
    files: ['**/*.{js,mjs,ts,vue}'],
    languageOptions: {
      ecmaVersion: 'latest',
      sourceType: 'module',
      globals: {
        ...globals.browser,
        ...globals.node,
        // Nuxt auto-imported compiler macros & composables
        defineNuxtConfig: 'readonly',
        defineNuxtPlugin: 'readonly',
        defineNuxtRouteMiddleware: 'readonly',
        definePageMeta: 'readonly',
        useRuntimeConfig: 'readonly',
        useRequestEvent: 'readonly',
        useRoute: 'readonly',
        useRouter: 'readonly',
        useState: 'readonly',
        useFetch: 'readonly',
        useAsyncData: 'readonly',
        useHead: 'readonly',
        useSeoMeta: 'readonly',
        navigateTo: 'readonly',
        abortNavigation: 'readonly',
        createError: 'readonly',
        clearError: 'readonly',
        $fetch: 'readonly',
        // Vue auto-imports
        ref: 'readonly',
        reactive: 'readonly',
        computed: 'readonly',
        watch: 'readonly',
        watchEffect: 'readonly',
        onMounted: 'readonly',
        onUnmounted: 'readonly',
        nextTick: 'readonly',
        defineAsyncComponent: 'readonly',
        // Project auto-imports
        useThemeConfig: 'readonly',
        usePortalNavigation: 'readonly',
        usePermissions: 'readonly',
        useEmployeeAuth: 'readonly',
        useEmployerAuth: 'readonly',
        useReferralAuth: 'readonly',
        useHyperlocalLocale: 'readonly',
        useComponentSettings: 'readonly',
        useThemeStore: 'readonly',
        useAuthStore: 'readonly',
        portalFetch: 'readonly',
        portalBlobFetch: 'readonly',
        getSocialAuthUrl: 'readonly',
        resolveStorageUrl: 'readonly',
        getCurrentHostname: 'readonly',
        getApiBaseUrl: 'readonly',
      },
      parserOptions: {
        parser: tseslint.parser,
        extraFileExtensions: ['.vue'],
      },
    },
    rules: {
      'no-undef': 'off',
      'no-empty': ['warn', { allowEmptyCatch: true }],
      'no-eval': 'error',
      'no-implied-eval': 'error',
      '@typescript-eslint/no-explicit-any': 'off',
      '@typescript-eslint/no-unused-vars': [
        'warn',
        { argsIgnorePattern: '^_', varsIgnorePattern: '^_', caughtErrorsIgnorePattern: '^_' },
      ],
      'vue/multi-word-component-names': 'off',
      'vue/require-default-prop': 'off',
      'vue/no-v-html': 'warn',
      'vue/no-restricted-block': [
        'error',
        {
          element: 'style',
          message: 'Use Tailwind CSS utility classes instead of <style> blocks.',
        },
      ],
      'vue/block-order': ['error', { order: ['template', 'script', 'style'] }],
    },
  },
  eslintConfigPrettier,
];
