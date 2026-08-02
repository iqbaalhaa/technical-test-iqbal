<script setup lang="ts">
import { computed, onMounted } from 'vue'
import {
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
import { useNavigationStore } from '@/stores/navigation'
import type { NavigationCounters } from '@/services/navigation'

defineProps<{ open: boolean }>()
const emit = defineEmits<{ close: [] }>()

const auth = useAuthStore()
const navigation = useNavigationStore()

/*
 * Sidebar ikut terpasang ulang setiap kali halaman berganti, sehingga angka
 * penanda selalu disegarkan mengikuti perpindahan menu tanpa perlu penjadwal
 * tersendiri. Aksi yang tidak berpindah halaman menyegarkannya sendiri.
 */
onMounted(() => {
  void navigation.refresh()
})

interface NavItem {
  name: string
  label: string
  icon: LucideIcon
  visible: boolean

  /** Penanda jumlah yang ditampilkan di ujung menu, bila ada. */
  counter?: keyof NavigationCounters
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
          counter: 'applications',
        },
      ] as NavItem[],
    },
    {
      title: 'Penilaian',
      items: [
        {
          name: 'reviews.queue',
          label: 'Antrean Penilaian',
          icon: ListTodo,
          visible: auth.can('reviews.claim'),
          counter: 'review_queue',
        },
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
    .map((group) => ({
      ...group,
      items: group.items
        .filter((item) => item.visible)
        // Penanda dilekatkan di sini, bukan dibaca ulang dari template, agar
        // tiap menu hanya sekali menanyakan angkanya kepada store.
        .map((item) => ({ ...item, badge: item.counter ? navigation.counterFor(item.counter) : null })),
    }))
    .filter((group) => group.items.length > 0),
)

/** Angka besar dipangkas supaya lebar menu tidak ikut melar. */
function badgeText(total: number): string {
  return total > 99 ? '99+' : String(total)
}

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

  <!--
    Sidebar memakai hijau tua kelembagaan sebagai struktur halaman.

    Dipilih brand-900, bukan brand-800, karena teks terang di atasnya mencapai
    rasio kontras sekitar 8,6:1, sementara menu aktif berlatar brand-600 tetap
    terbaca jelas sebagai bidang paling terang di dalamnya. Dengan brand-800,
    jarak antara latar dan penanda aktif menyempit dan keduanya mulai serupa.

    Warnanya hanya menempati satu bilah tegak; area konten tetap netral,
    sehingga proporsinya masih permukaan netral yang dominan.
  -->
  <aside
    class="fixed inset-y-0 left-0 z-40 flex w-66 flex-col bg-brand-900 transition-transform duration-250 ease-out lg:translate-x-0"
    :class="open ? 'translate-x-0' : '-translate-x-full'"
  >
    <div class="flex items-center gap-3 px-5 pt-5 pb-4">
      <!--
        Logo sudah membawa latar hijau dan sudut membulatnya sendiri, sehingga
        tidak dibungkus kotak berwarna lagi. Ukuran berkasnya 256 piksel untuk
        tampilan 40 piksel, jadi tetap tajam pada layar kerapatan ganda.
      -->
      <img
        src="/logo.png"
        alt=""
        width="40"
        height="40"
        class="size-10 shrink-0 rounded-xl"
        aria-hidden="true"
      />
      <div class="min-w-0">
        <p class="truncate text-sm font-semibold tracking-tight text-white">Persetujuan Dokumen</p>
        <p class="truncate text-xs text-brand-200">Sistem Informasi</p>
      </div>

      <button
        type="button"
        class="ml-auto rounded-lg p-1.5 text-brand-200 transition hover:bg-white/10 hover:text-white lg:hidden"
        aria-label="Tutup menu"
        @click="emit('close')"
      >
        <X :size="18" />
      </button>
    </div>

    <nav class="flex-1 space-y-6 overflow-y-auto px-3 pb-4">
      <div v-for="(group, index) in groups" :key="group.title ?? index">
        <p v-if="group.title" class="mb-2 px-3 text-[11px] font-semibold tracking-wider text-brand-300 uppercase">
          {{ group.title }}
        </p>
        <ul class="space-y-1">
          <li v-for="item in group.items" :key="item.name">
            <!--
              Menu tidak aktif memakai teks terang beropasitas, bukan warna
              abu tersendiri, supaya nadanya tetap serumpun dengan latarnya.
              Sorotannya berupa lapisan putih tipis, bukan perubahan warna,
              agar tidak ada rona baru yang masuk ke dalam palet.
            -->
            <RouterLink
              :to="{ name: item.name }"
              class="group relative flex items-center gap-3 rounded-lg py-2.5 pr-3 pl-3.5 text-sm font-medium text-brand-50/85 transition-colors duration-150 hover:bg-white/10 hover:text-white"
              active-class="!bg-brand-600 !text-white [&>span:first-child]:opacity-100"
              @click="emit('close')"
            >
              <!-- Penanda tegak menegaskan menu yang sedang terbuka. -->
              <span
                class="absolute top-1/2 left-0 h-5 w-[3px] -translate-y-1/2 rounded-r-full bg-brand-400 opacity-0 transition-opacity duration-150"
                aria-hidden="true"
              />
              <component :is="item.icon" :size="20" class="shrink-0" aria-hidden="true" />
              <span class="truncate">{{ item.label }}</span>

              <!--
                Penanda jumlah memakai lapisan putih tipis, bukan merah.
                Merah sudah dipakai lonceng pemberitahuan untuk hal yang belum
                dibaca; angka di menu ini hanya menunjukkan banyaknya pekerjaan
                yang menunggu, dan tidak perlu terbaca sebagai peringatan.
                Artinya disebutkan bagi pembaca layar, sebab angka telanjang
                tidak menjelaskan apa yang sedang dihitung.
              -->
              <span
                v-if="item.badge"
                class="ml-auto shrink-0 rounded-full bg-white/15 px-1.75 py-0.5 text-[11px] leading-4 font-semibold text-white tabular"
                :title="item.badge.label"
              >
                <span class="sr-only">{{ item.badge.label }}: </span>
                {{ badgeText(item.badge.total) }}
              </span>
            </RouterLink>
          </li>
        </ul>
      </div>
    </nav>

    <div class="border-t border-white/10 p-3">
      <div class="flex items-center gap-3 rounded-lg bg-white/5 px-3 py-2.5">
        <span
          class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-700 text-[13px] font-semibold text-brand-50"
          aria-hidden="true"
        >
          {{ initials }}
        </span>
        <div class="min-w-0">
          <p class="truncate text-sm font-medium text-white">{{ auth.user?.name }}</p>
          <p class="truncate text-xs text-brand-200">{{ auth.user?.role_label }}</p>
        </div>
      </div>
    </div>
  </aside>
</template>
