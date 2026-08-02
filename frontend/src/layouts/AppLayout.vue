<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { ChevronRight, House, LogOut, Menu } from '@lucide/vue'

import AppSidebar from '@/layouts/AppSidebar.vue'
import NotificationBell from '@/components/NotificationBell.vue'
import { useAuthStore } from '@/stores/auth'
import { useNavigationStore } from '@/stores/navigation'
import { useNotificationStore } from '@/stores/notifications'

import type { RouteLocationRaw } from 'vue-router'

export interface Crumb {
  label: string
  to?: RouteLocationRaw
}

withDefaults(defineProps<{ title: string; description?: string; breadcrumb?: Crumb[] }>(), {
  breadcrumb: () => [],
})

const auth = useAuthStore()
const navigation = useNavigationStore()
const notifications = useNotificationStore()
const router = useRouter()

const sidebarOpen = ref(false)
const leaving = ref(false)

async function handleLogout(): Promise<void> {
  leaving.value = true

  try {
    await auth.logout()
    navigation.reset()
    notifications.reset()
    await router.push({ name: 'login' })
  } finally {
    leaving.value = false
  }
}
</script>

<template>
  <div class="min-h-screen">
    <AppSidebar :open="sidebarOpen" @close="sidebarOpen = false" />

    <!--
      Isi halaman digeser selebar sidebar hanya pada layar lebar; pada layar
      sempit sidebar menutupi halaman dan dibuka lewat tombol menu.
    -->
    <div class="lg:pl-66">
      <!--
        Bilah atas sengaja tetap putih agar area konten terasa lapang setelah
        sidebar yang gelap. Pemisahnya memakai token hairline, dan seluruh
        ikon yang dapat ditekan memakai sorotan brand, bukan abu netral, agar
        terlihat sebagai bagian dari sistem yang sama.
      -->
      <header class="sticky top-0 z-20 border-b border-hairline bg-white/85 backdrop-blur-sm">
        <div class="flex items-center gap-3 px-4 py-3 sm:px-6 lg:px-8">
          <button
            type="button"
            class="-ml-1 rounded-lg p-2 text-gray-500 transition hover:bg-brand-50 hover:text-brand-700 lg:hidden"
            aria-label="Buka menu"
            @click="sidebarOpen = true"
          >
            <Menu :size="20" />
          </button>

          <div class="min-w-0 flex-1">
            <nav v-if="breadcrumb.length" class="mb-0.5 hidden items-center gap-1 text-xs text-gray-500 sm:flex" aria-label="Breadcrumb">
              <RouterLink
                :to="{ name: 'dashboard' }"
                class="inline-flex items-center gap-1 rounded transition hover:text-gray-700"
              >
                <House :size="14" aria-hidden="true" />
                <span class="sr-only">Beranda</span>
              </RouterLink>
              <template v-for="crumb in breadcrumb" :key="crumb.label">
                <ChevronRight :size="13" class="text-gray-300" aria-hidden="true" />
                <RouterLink v-if="crumb.to" :to="crumb.to" class="rounded transition hover:text-gray-700">
                  {{ crumb.label }}
                </RouterLink>
                <span v-else class="text-gray-600">{{ crumb.label }}</span>
              </template>
            </nav>

            <h1 class="truncate text-[17px] leading-tight font-semibold tracking-tight text-gray-900 sm:text-xl">
              {{ title }}
            </h1>
          </div>

          <div class="flex shrink-0 items-center gap-1.5">
            <slot name="actions" />

            <span class="mx-1 hidden h-6 w-px bg-hairline sm:block" aria-hidden="true" />

            <NotificationBell />

            <button
              type="button"
              class="rounded-lg p-2 text-gray-500 transition hover:bg-red-50 hover:text-red-600 disabled:opacity-50"
              :disabled="leaving"
              aria-label="Keluar dari aplikasi"
              title="Keluar"
              @click="handleLogout"
            >
              <LogOut :size="19" />
            </button>
          </div>
        </div>
      </header>

      <main class="px-4 pt-6 pb-12 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-295">
          <!--
            Memakai gray-600, bukan gray-500. Teks ini duduk langsung di atas
            kanvas yang kini sedikit lebih pekat, dan pada nada itu gray-500
            hanya mencapai 4,42:1, sedikit di bawah ambang WCAG AA.
          -->
          <p v-if="description" class="mb-6 max-w-2xl text-sm leading-relaxed text-gray-600">
            {{ description }}
          </p>

          <slot />
        </div>
      </main>
    </div>
  </div>
</template>
