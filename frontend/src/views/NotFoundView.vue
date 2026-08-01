<script setup lang="ts">
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
</script>

<template>
  <div class="flex min-h-screen flex-col items-center justify-center px-6 text-center">
    <p class="text-5xl font-bold text-slate-300">404</p>
    <h1 class="mt-4 text-lg font-semibold text-slate-900">Halaman tidak ditemukan</h1>
    <p class="mt-1 text-sm text-slate-600">Alamat yang Anda tuju tidak tersedia pada aplikasi ini.</p>

    <RouterLink
      :to="{ name: auth.isAuthenticated ? 'dashboard' : 'login' }"
      class="mt-6 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700"
    >
      {{ auth.isAuthenticated ? 'Kembali ke dashboard' : 'Kembali ke halaman masuk' }}
    </RouterLink>
  </div>
</template>
