<script setup lang="ts">
import { computed } from 'vue'

import type { Paginated } from '@/types'

const props = defineProps<{ meta: Paginated<unknown>['meta'] }>()
const emit = defineEmits<{ change: [page: number] }>()

/**
 * Menampilkan sebagian nomor halaman saja. Pada 10.000 permohonan terdapat
 * ratusan halaman, sehingga menampilkan seluruhnya justru menyulitkan.
 */
const pages = computed(() => {
  const { current_page: current, last_page: last } = props.meta
  const span = 2
  const start = Math.max(1, current - span)
  const end = Math.min(last, current + span)

  return Array.from({ length: Math.max(0, end - start + 1) }, (_, index) => start + index)
})

const canPrevious = computed(() => props.meta.current_page > 1)
const canNext = computed(() => props.meta.current_page < props.meta.last_page)
</script>

<template>
  <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3">
    <p class="text-xs text-slate-500">
      Menampilkan {{ meta.from ?? 0 }}–{{ meta.to ?? 0 }} dari {{ meta.total.toLocaleString('id-ID') }} data
    </p>

    <nav v-if="meta.last_page > 1" class="flex items-center gap-1" aria-label="Navigasi halaman">
      <button
        type="button"
        class="rounded-md border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50 disabled:opacity-40"
        :disabled="!canPrevious"
        @click="emit('change', meta.current_page - 1)"
      >
        Sebelumnya
      </button>

      <button
        v-if="pages[0] !== undefined && pages[0] > 1"
        type="button"
        class="rounded-md px-2.5 py-1.5 text-xs text-slate-600 hover:bg-slate-100"
        @click="emit('change', 1)"
      >
        1
      </button>
      <span v-if="pages[0] !== undefined && pages[0] > 2" class="px-1 text-xs text-slate-400">…</span>

      <button
        v-for="page in pages"
        :key="page"
        type="button"
        class="rounded-md px-2.5 py-1.5 text-xs font-medium transition"
        :class="
          page === meta.current_page
            ? 'bg-indigo-600 text-white'
            : 'text-slate-600 hover:bg-slate-100'
        "
        @click="emit('change', page)"
      >
        {{ page }}
      </button>

      <span v-if="pages[pages.length - 1]! < meta.last_page - 1" class="px-1 text-xs text-slate-400">…</span>
      <button
        v-if="pages[pages.length - 1]! < meta.last_page"
        type="button"
        class="rounded-md px-2.5 py-1.5 text-xs text-slate-600 hover:bg-slate-100"
        @click="emit('change', meta.last_page)"
      >
        {{ meta.last_page }}
      </button>

      <button
        type="button"
        class="rounded-md border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50 disabled:opacity-40"
        :disabled="!canNext"
        @click="emit('change', meta.current_page + 1)"
      >
        Berikutnya
      </button>
    </nav>
  </div>
</template>
