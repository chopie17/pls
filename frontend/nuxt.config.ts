// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  compatibilityDate: '2025-07-15',
  
  // 🔥 INI YANG PALING PENTING - MATIKAN DEVTOOLS
  devtools: { enabled: false },  // UBAH JADI FALSE
  
  modules: ['@nuxtjs/tailwindcss'],

  // HAPUS ATAU COMMENT dulu bagian ini
  // vite: {
  //   optimizeDeps: {
  //     include: [
  //       '@vue/devtools-core',
  //       '@vue/devtools-kit'
  //     ]
  //   }
  // },

  runtimeConfig: {
    public: {
      apiBase: 'http://127.0.0.1:8000/api'
    }
  }
})