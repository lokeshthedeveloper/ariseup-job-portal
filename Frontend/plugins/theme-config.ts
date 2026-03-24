/**
 * Theme Config Plugin - SSR compatible
 * Initializes theme configuration and provides helpers
 */
export default defineNuxtPlugin((nuxtApp) => {
  // This plugin runs on both server and client
  // The actual theme loading is handled in app.vue using useAsyncData

  // You can add any global theme initialization logic here
  // For example, setting up CSS variables, global state, etc.

  if (import.meta.client) {
    // Client-side only initialization
    nuxtApp.hook('app:mounted', () => {
      console.log('Theme plugin initialized on client')
    })
  } else {
    // Server-side only initialization
    console.log('Theme plugin initialized on server')
  }
})
