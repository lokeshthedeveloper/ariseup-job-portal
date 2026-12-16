import { existsSync, readFileSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';

// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  compatibilityDate: '2024-12-01',
  devtools: { enabled: process.env.NODE_ENV !== 'production' },

  nitro: {
    hooks: {
      // Fix Nitropack 2.12.4 chunked readAsset() path resolution where chunks/nitro/nitro.mjs
      // resolves "../public/*" relative to chunks/nitro/ rather than .output/server/.
      compiled(nitro) {
        const nitroChunk = resolve(nitro.options.output.serverDir, 'chunks/nitro/nitro.mjs');
        if (!existsSync(nitroChunk)) return;
        const source = readFileSync(nitroChunk, 'utf8');
        const target = 'const serverDir = dirname(fileURLToPath(import.meta.url));';
        const replacement =
          'const serverDir = dirname(fileURLToPath(globalThis._importMeta_?.url || import.meta.url));';
        if (source.includes(target)) {
          writeFileSync(nitroChunk, source.replace(target, replacement), 'utf8');
        }
      },
    },
  },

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
