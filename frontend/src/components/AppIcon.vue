<script setup lang="ts">
/**
 * Kumpulan ikon garis, ditulis langsung sebagai SVG.
 *
 * Tidak memakai pustaka ikon agar tidak ada berkas font atau permintaan
 * jaringan tambahan hanya untuk beberapa bentuk sederhana.
 */
export type IconName =
  | 'dashboard'
  | 'documents'
  | 'inbox'
  | 'history'
  | 'users'
  | 'tag'
  | 'bell'
  | 'logout'
  | 'menu'
  | 'close'
  | 'plus'
  | 'search'

const paths: Record<IconName, string> = {
  dashboard: 'M3 10.5 12 3l9 7.5M5 9.5V20h5v-5.5h4V20h5V9.5',
  documents: 'M8 3.5h6l4 4V19a1.5 1.5 0 0 1-1.5 1.5h-9A1.5 1.5 0 0 1 6 19V5A1.5 1.5 0 0 1 7.5 3.5H8ZM14 3.5V8h4M9 13h6M9 16.5h4',
  inbox: 'M3.5 13.5h4l1.5 3h6l1.5-3h4M3.5 13.5 6 5.5A1.5 1.5 0 0 1 7.5 4.5h9A1.5 1.5 0 0 1 18 5.5l2.5 8v4A1.5 1.5 0 0 1 19 19H5a1.5 1.5 0 0 1-1.5-1.5v-4Z',
  history: 'M3.5 12a8.5 8.5 0 1 0 2.6-6.1M3.5 5v4h4M12 7.5V12l3 2',
  users: 'M15.5 20v-1.5a3.5 3.5 0 0 0-3.5-3.5H7a3.5 3.5 0 0 0-3.5 3.5V20M9.5 11.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7ZM20.5 20v-1.5a3.5 3.5 0 0 0-2.6-3.4M15.9 4.6a3.5 3.5 0 0 1 0 6.8',
  tag: 'M3.5 11.2V5a1.5 1.5 0 0 1 1.5-1.5h6.2a1.5 1.5 0 0 1 1.06.44l7.3 7.3a1.5 1.5 0 0 1 0 2.12l-6.2 6.2a1.5 1.5 0 0 1-2.12 0l-7.3-7.3a1.5 1.5 0 0 1-.44-1.06ZM8 8h.01',
  bell: 'M18 8.5a6 6 0 1 0-12 0c0 5-2 6.5-2 6.5h16s-2-1.5-2-6.5ZM13.7 19a2 2 0 0 1-3.4 0',
  logout: 'M9.5 20H6a1.5 1.5 0 0 1-1.5-1.5v-13A1.5 1.5 0 0 1 6 4h3.5M15 16.5l4.5-4.5L15 7.5M19.5 12H9',
  menu: 'M4 7h16M4 12h16M4 17h16',
  close: 'M6 6l12 12M18 6L6 18',
  plus: 'M12 5v14M5 12h14',
  search: 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14ZM20 20l-4-4',
}

withDefaults(defineProps<{ name: IconName; size?: number }>(), { size: 18 })
</script>

<template>
  <svg
    :width="size"
    :height="size"
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="1.6"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
    focusable="false"
  >
    <path :d="paths[name]" />
  </svg>
</template>
