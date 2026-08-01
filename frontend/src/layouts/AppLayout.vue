<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'

import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
const leaving = ref(false)

/**
 * Menu disusun dari hak akses yang dikirim server, bukan dari nama peran,
 * sehingga tampilannya otomatis mengikuti kewenangan yang sebenarnya.
 */
const navigation = computed(() =>
  [
    { name: 'dashboard', label: 'Dashboard', visible: true },
    {
      name: 'applications.index',
      label: auth.role === 'pemohon' ? 'Permohonan Saya' : 'Permohonan',
      visible: auth.can('applications.view-own') || auth.can('applications.view-any'),
    },
    { name: 'reviews.queue', label: 'Antrean Penilaian', visible: auth.can('reviews.claim') },
    { name: 'reviews.history', label: 'Histori Penilaian', visible: auth.can('reviews.view-history') },
    { name: 'master.users', label: 'Pengguna', visible: auth.can('users.manage') },
    { name: 'master.document-types', label: 'Jenis Dokumen', visible: auth.can('document-types.manage') },
  ].filter((item) => item.visible),
)

async function handleLogout(): Promise<void> {
  leaving.value = true

  try {
    await auth.logout()
    await router.push({ name: 'login' })
  } finally {
    leaving.value = false
  }
}
</script>

<template>
  <div class="min-h-screen">
    <header class="border-b border-slate-200 bg-white">
      <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-4 px-6 py-4">
        <RouterLink :to="{ name: 'dashboard' }" class="flex items-center gap-3">
          <div
            class="flex size-9 items-center justify-center rounded-lg bg-indigo-600 text-sm font-bold text-white"
            aria-hidden="true"
          >
            SI
          </div>
          <div>
            <p class="text-sm font-semibold text-slate-900">SI Persetujuan Dokumen</p>
            <p class="text-xs text-slate-500">{{ auth.user?.role_label ?? '—' }}</p>
          </div>
        </RouterLink>

        <nav class="order-3 flex w-full gap-1 sm:order-none sm:w-auto sm:ml-6">
          <RouterLink
            v-for="item in navigation"
            :key="item.name"
            :to="{ name: item.name }"
            class="rounded-lg px-3 py-2 text-sm font-medium transition"
            active-class="bg-indigo-50 text-indigo-700"
            exact-active-class="bg-indigo-50 text-indigo-700"
          >
            {{ item.label }}
          </RouterLink>
        </nav>

        <div class="ml-auto flex items-center gap-4">
          <div class="hidden text-right sm:block">
            <p class="text-sm font-medium text-slate-900">{{ auth.user?.name }}</p>
            <p class="text-xs text-slate-500">{{ auth.user?.email }}</p>
          </div>

          <button
            type="button"
            class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 disabled:opacity-60"
            :disabled="leaving"
            @click="handleLogout"
          >
            {{ leaving ? 'Keluar…' : 'Keluar' }}
          </button>
        </div>
      </div>
    </header>

    <main class="mx-auto max-w-6xl px-6 py-8">
      <slot />
    </main>
  </div>
</template>
