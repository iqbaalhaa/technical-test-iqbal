<script setup lang="ts">
import { computed } from 'vue'

import AppIcon, { type IconName } from '@/components/AppIcon.vue'
import { useAuthStore } from '@/stores/auth'

defineProps<{ open: boolean }>()
const emit = defineEmits<{ close: [] }>()

const auth = useAuthStore()

interface NavItem {
  name: string
  label: string
  icon: IconName
  visible: boolean
}

interface NavGroup {
  title: string
  items: NavItem[]
}

/**
 * Menu disusun dari hak akses yang dikirim server, bukan dari nama peran.
 * Kelompok yang seluruh isinya tidak terlihat ikut disembunyikan, sehingga
 * setiap peran hanya melihat menu yang benar-benar dapat dibukanya.
 */
const groups = computed<NavGroup[]>(() =>
  [
    {
      title: 'Utama',
      items: [{ name: 'dashboard', label: 'Dashboard', icon: 'dashboard' as IconName, visible: true }],
    },
    {
      title: 'Permohonan',
      items: [
        {
          name: 'applications.index',
          label: auth.role === 'pemohon' ? 'Permohonan Saya' : 'Semua Permohonan',
          icon: 'documents' as IconName,
          visible: auth.can('applications.view-own') || auth.can('applications.view-any'),
        },
        {
          name: 'applications.create',
          label: 'Buat Permohonan',
          icon: 'plus' as IconName,
          visible: auth.can('applications.create'),
        },
      ],
    },
    {
      title: 'Penilaian',
      items: [
        {
          name: 'reviews.queue',
          label: 'Antrean Penilaian',
          icon: 'inbox' as IconName,
          visible: auth.can('reviews.claim'),
        },
        {
          name: 'reviews.history',
          label: 'Histori Penilaian',
          icon: 'history' as IconName,
          visible: auth.can('reviews.view-history'),
        },
      ],
    },
    {
      title: 'Master Data',
      items: [
        { name: 'master.users', label: 'Pengguna', icon: 'users' as IconName, visible: auth.can('users.manage') },
        {
          name: 'master.document-types',
          label: 'Jenis Dokumen',
          icon: 'tag' as IconName,
          visible: auth.can('document-types.manage'),
        },
      ],
    },
  ]
    .map((group) => ({ ...group, items: group.items.filter((item) => item.visible) }))
    .filter((group) => group.items.length > 0),
)
</script>

<template>
  <!-- Latar gelap hanya muncul pada layar sempit, saat menu ditarik keluar. -->
  <div
    v-if="open"
    class="fixed inset-0 z-30 bg-slate-900/40 lg:hidden"
    aria-hidden="true"
    @click="emit('close')"
  />

  <aside
    class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-slate-200 bg-white transition-transform lg:translate-x-0"
    :class="open ? 'translate-x-0' : '-translate-x-full'"
  >
    <div class="flex items-center gap-3 border-b border-slate-200 px-5 py-4">
      <div
        class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-indigo-600 text-sm font-bold text-white"
        aria-hidden="true"
      >
        SI
      </div>
      <div class="min-w-0">
        <p class="truncate text-sm font-semibold text-slate-900">Persetujuan Dokumen</p>
        <p class="truncate text-xs text-slate-500">{{ auth.user?.role_label ?? '—' }}</p>
      </div>

      <button
        type="button"
        class="ml-auto rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 lg:hidden"
        aria-label="Tutup menu"
        @click="emit('close')"
      >
        <AppIcon name="close" />
      </button>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-4">
      <div v-for="group in groups" :key="group.title" class="mb-5">
        <p class="mb-1.5 px-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
          {{ group.title }}
        </p>
        <ul class="space-y-0.5">
          <li v-for="item in group.items" :key="item.name">
            <RouterLink
              :to="{ name: item.name }"
              class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
              active-class="bg-indigo-50 text-indigo-700 hover:bg-indigo-50 hover:text-indigo-700"
              @click="emit('close')"
            >
              <AppIcon :name="item.icon" />
              {{ item.label }}
            </RouterLink>
          </li>
        </ul>
      </div>
    </nav>

    <div class="border-t border-slate-200 px-3 py-3">
      <div class="rounded-lg px-3 py-2">
        <p class="truncate text-sm font-medium text-slate-900">{{ auth.user?.name }}</p>
        <p class="truncate text-xs text-slate-500">{{ auth.user?.email }}</p>
      </div>
    </div>
  </aside>
</template>
