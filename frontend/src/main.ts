import { createPinia } from 'pinia'
import { createApp } from 'vue'

import App from './App.vue'
import router from './router'
import { handleUnauthorized } from './services/http'
import { useAuthStore } from './stores/auth'
import './assets/main.css'

const app = createApp(App)

app.use(createPinia())
app.use(router)

// Sesi yang ditolak server dibersihkan, lalu pengguna dikembalikan ke
// halaman masuk berapa pun halaman yang sedang dibuka.
handleUnauthorized(() => {
  const auth = useAuthStore()
  auth.clearSession()
  void router.push({ name: 'login' })
})

app.mount('#app')
