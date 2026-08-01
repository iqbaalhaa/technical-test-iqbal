<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'

import AppIcon from '@/components/AppIcon.vue'
import AppSidebar from '@/layouts/AppSidebar.vue'
import NotificationBell from '@/components/NotificationBell.vue'
import { useAuthStore } from '@/stores/auth'
import { useNotificationStore } from '@/stores/notifications'

defineProps<{ title: string; description?: string }>()

const auth = useAuthStore()
const notifications = useNotificationStore()
const router = useRouter()

const sidebarOpen = ref(false)
const leaving = ref(false)

async function handleLogout(): Promise<void> {
  leaving.value = true

  try {
    await auth.logout()
    notifications.reset()
    await router.push({ name: 'login' })
  } finally {
    leaving.value = false
  }
}
</script>

<template>
  <div class="min-h-screen bg-slate-50">
    <AppSidebar :open="sidebarOpen" @close="sidebarOpen = false" />

    <!-- Isi halaman digeser selebar sidebar hanya pada layar lebar; pada layar
         sempit sidebar menutupi halaman dan dibuka lewat tombol menu. -->
    <div class="lg:pl-64">
      <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/90 backdrop-blur">
        <div class="flex items-center gap-3 px-4 py-3 sm:px-6">
          <button
            type="button"
            class="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 lg:hidden"
            aria-label="Buka menu"
            @click="sidebarOpen = true"
          >
            <AppIcon name="menu" :size="20" />
          </button>

          <div class="min-w-0 flex-1">
            <h1 class="truncate text-base font-semibold text-slate-900 sm:text-lg">{{ title }}</h1>
            <p v-if="description" class="hidden truncate text-sm text-slate-500 sm:block">
              {{ description }}
            </p>
          </div>

          <div class="flex shrink-0 items-center gap-1">
            <slot name="actions" />

            <NotificationBell />

            <button
              type="button"
              class="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-rose-600 disabled:opacity-50"
              :disabled="leaving"
              aria-label="Keluar"
              title="Keluar"
              @click="handleLogout"
            >
              <AppIcon name="logout" :size="20" />
            </button>
          </div>
        </div>
      </header>

      <main class="px-4 py-6 sm:px-6 lg:py-8">
        <div class="mx-auto max-w-6xl">
          <slot />
        </div>
      </main>
    </div>
  </div>
</template>
