import { createApp } from 'vue'
import { createPinia } from 'pinia'
import { VueQueryPlugin, QueryClient } from '@tanstack/vue-query'
import App from './App.vue'
import router from './app/router'
import './style.css'

const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      retry: 1,
      refetchOnWindowFocus: false,
      // Data dianggap segar 30 detik: pindah menu bolak-balik tidak memicu request ulang.
      staleTime: 30_000,
      gcTime: 5 * 60_000,
    },
  },
})

const app = createApp(App)
app.config.errorHandler = (err) => {
  console.error('[app] Unhandled error:', err)
}
app.use(createPinia())
app.use(router)
app.use(VueQueryPlugin, { queryClient })
app.mount('#app')
