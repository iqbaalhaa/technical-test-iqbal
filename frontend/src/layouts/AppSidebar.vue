<script setup lang="ts">
import { computed } from 'vue'
import {
  ClipboardCheck,
  FileText,
  History,
  LayoutDashboard,
  ListTodo,
  Tags,
  Users,
  X,
  type LucideIcon,
} from '@lucide/vue'

import { useAuthStore } from '@/stores/auth'

defineProps<{ open: boolean }>()
const emit = defineEmits<{ close: [] }>()

const auth = useAuthStore()

interface NavItem {
  name: string
  label: string
  icon: LucideIcon
  visible: boolean
}

/*
 * Menu disusun dari hak akses yang dikirim server, bukan dari nama peran.
 * Kelompok yang seluruh isinya tidak terlihat ikut disembunyikan, sehingga
 * tiap peran hanya melihat menu yang benar-benar dapat dibukanya.
 */
const groups = computed(() =>
  [
    {
      title: null,
      items: [
        { name: 'dashboard', label: 'Dashboard', icon: LayoutDashboard, visible: true },
      ] as NavItem[],
    },
    {
      title: 'Permohonan',
      items: [
        {
          name: 'applications.index',
          label: auth.role === 'pemohon' ? 'Permohonan Saya' : 'Semua Permohonan',
          icon: FileText,
          visible: auth.can('applications.view-own') || auth.can('applications.view-any'),
        },
      ] as NavItem[],
    },
    {
      title: 'Penilaian',
      items: [
        { name: 'reviews.queue', label: 'Antrean Penilaian', icon: ListTodo, visible: auth.can('reviews.claim') },
        {
          name: 'reviews.history',
          label: 'Histori Penilaian',
          icon: History,
          visible: auth.can('reviews.view-history'),
        },
      ] as NavItem[],
    },
    {
      title: 'Master Data',
      items: [
        { name: 'master.users', label: 'Pengguna', icon: Users, visible: auth.can('users.manage') },
        { name: 'master.document-types', label: 'Jenis Dokumen', icon: Tags, visible: auth.can('document-types.manage') },
      ] as NavItem[],
    },
  ]
    .map((group) => ({ ...group, items: group.items.filter((item) => item.visible) }))
    .filter((group) => group.items.length > 0),
)

const initials = computed(() =>
  (auth.user?.name ?? '?')
    .split(' ')
    .slice(0, 2)
    .map((part) => part.charAt(0).toUpperCase())
    .join(''),
)
</script>

<template>
  <Transition
    enter-active-class="transition-opacity duration-200"
    enter-from-class="opacity-0"
    leave-active-class="transition-opacity duration-150"
    leave-to-class="opacity-0"
  >
    <div v-if="open" class="fixed inset-0 z-30 bg-gray-900/40 lg:hidden" aria-hidden="true" @click="emit('close')" />
  </Transition>

  <aside
    class="fixed inset-y-0 left-0 z-40 flex w-66 flex-col border-r border-gray-200 bg-white transition-transform duration-250 ease-out lg:translate-x-0"
    :class="open ? 'translate-x-0' : '-translate-x-full'"
  >
    <div class="flex items-center gap-3 px-5 pt-5 pb-4">
      <span
        class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-600 shadow-card"
        aria-hidden="true"
      >
        <ClipboardCheck :size="21" class="text-white" />
      </span>
      <div class="min-w-0">
        <p class="truncate text-sm font-semibold tracking-tight text-gray-900">Persetujuan Dokumen</p>
        <p class="truncate text-xs text-gray-500">Sistem Informasi</p>
      </div>

      <button
        type="button"
        class="ml-auto rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 lg:hidden"
        aria-label="Tutup menu"
        @click="emit('close')"
      >
        <X :size="18" />
      </button>
    </div>

    <nav class="flex-1 space-y-6 overflow-y-auto px-3 pb-4">
      <div v-for="(group, index) in groups" :key="group.title ?? index">
        <p v-if="group.title" class="mb-2 px-3 text-[11px] font-semibold tracking-wider text-gray-400 uppercase">
          {{ group.title }}
        </p>
        <ul class="space-y-1">
          <li v-for="item in group.items" :key="item.name">
            <RouterLink
              :to="{ name: item.name }"
              class="group relative flex items-center gap-3 rounded-lg py-2.5 pr-3 pl-3.5 text-sm font-medium text-gray-600 transition-colors duration-150 hover:bg-gray-100 hover:text-gray-900"
              active-class="!bg-brand-50 !text-brand-700 [&>span:first-child]:opacity-100"
              @click="emit('close')"
            >
              <!-- Penanda tegak menegaskan menu yang sedang terbuka. -->
              <span
                class="absolute top-1/2 left-0 h-5 w-[3px] -translate-y-1/2 rounded-r-full bg-brand-600 opacity-0 transition-opacity duration-150"
                aria-hidden="true"
              />
              <component :is="item.icon" :size="20" class="shrink-0" aria-hidden="true" />
              {{ item.label }}
            </RouterLink>
          </li>
        </ul>
      </div>
    </nav>

    <div class="border-t border-gray-100 p-3">
      <div class="flex items-center gap-3 rounded-lg bg-gray-50 px-3 py-2.5">
        <span
          class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-100 text-[13px] font-semibold text-brand-700"
          aria-hidden="true"
        >
          {{ initials }}
        </span>
        <div class="min-w-0">
          <p class="truncate text-sm font-medium text-gray-900">{{ auth.user?.name }}</p>
          <p class="truncate text-xs text-gray-500">{{ auth.user?.role_label }}</p>
        </div>
      </div>
    </div>
  </aside>
</template>
