<script setup lang="ts">
import { ArrowLeft, MapPinOff } from '@lucide/vue'

import BaseButton from '@/components/ui/BaseButton.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
</script>

<template>
  <div class="flex min-h-screen flex-col items-center justify-center px-6 text-center">
    <span class="inline-flex size-14 items-center justify-center rounded-2xl bg-gray-100 text-gray-400">
      <MapPinOff :size="26" aria-hidden="true" />
    </span>

    <p class="mt-6 font-mono text-sm font-medium tracking-widest text-gray-400">404</p>
    <h1 class="mt-2 text-section font-semibold tracking-tight text-gray-900">Halaman tidak ditemukan</h1>
    <p class="mt-2 max-w-sm text-sm leading-relaxed text-gray-500">
      Alamat yang Anda tuju tidak tersedia pada aplikasi ini, atau sudah dipindahkan.
    </p>

    <RouterLink :to="{ name: auth.isAuthenticated ? 'dashboard' : 'login' }" class="mt-8">
      <BaseButton variant="primary">
        <template #icon><ArrowLeft :size="17" /></template>
        {{ auth.isAuthenticated ? 'Kembali ke dashboard' : 'Kembali ke halaman masuk' }}
      </BaseButton>
    </RouterLink>
  </div>
</template>
