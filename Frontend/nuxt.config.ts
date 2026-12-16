// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  compatibilityDate: '2024-12-01',
  devtools: { enabled: process.env.NODE_ENV !== 'production' },

  // Server-side rendering configuration
  ssr: true,

  // Force inline CSS styles during SSR to prevent FOUC (unstyled flash on refresh)
  features: {
    inlineStyles: true,
  },

  // Runtime config for environment variables
  runtimeConfig: {
    // Private keys (server-side SSR only - internal Docker network to Nginx/Laravel)
    apiUrl: process.env.NUXT_API_URL || process.env.API_URL || 'http://nginx',
    internalProxySecret:
      process.env.NUXT_INTERNAL_PROXY_SECRET || process.env.INTERNAL_PROXY_SECRET || '',

    // Public keys (exposed to client browser - empty default uses same-origin relative /api/*)
    public: {
      apiUrl: process.env.NUXT_PUBLIC_API_URL ?? process.env.PUBLIC_API_URL ?? '',
    },
  },

  // Modules
  modules: ['@nuxtjs/tailwindcss', '@pinia/nuxt'],

  // CSS
  css: ['~/assets/css/main.css'],

  // App configuration
  app: {
    head: {
      title: 'Job Portal',
      meta: [
        { charset: 'utf-8' },
        { name: 'viewport', content: 'width=device-width, initial-scale=1' },
        { name: 'description', content: 'Multi-tenant Job Portal with White-label Support' },
      ],
      link: [{ rel: 'icon', type: 'image/x-icon', href: '/favicon.ico' }],
    },
  },

  // Development server configuration
  devServer: {
    host: '0.0.0.0',
    port: 4000,
  },

  // Vite configuration for multi-tenant virtual hosts
  vite: {
    server: {
      watch: {
        usePolling: true,
        ignored: ['**/node_modules/**', '**/.git/**', '**/.nuxt/**', '**/.output/**'],
      },
      hmr: true,
      allowedHosts: ['localhost', '127.0.0.1', 'abc.local', 'xyz.local', 'pqr.local', '.local'],
    },
  },
});
