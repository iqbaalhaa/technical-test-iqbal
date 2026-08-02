<script setup lang="ts">
import { computed } from 'vue'
import { ChevronLeft, ChevronRight } from '@lucide/vue'

import type { Paginated } from '@/types'

const props = defineProps<{ meta: Paginated<unknown>['meta'] }>()
const emit = defineEmits<{ change: [page: number] }>()

/*
 * Hanya sebagian nomor halaman yang ditampilkan. Pada sepuluh ribu
 * permohonan terdapat ratusan halaman, sehingga menampilkan seluruhnya
 * justru menyulitkan pembacaan.
 */
const pages = computed(() => {
  const { current_page: current, last_page: last } = props.meta
  const start = Math.max(1, current - 2)
  const end = Math.min(last, current + 2)

  return Array.from({ length: Math.max(0, end - start + 1) }, (_, index) => start + index)
})

const canPrevious = computed(() => props.meta.current_page > 1)
const canNext = computed(() => props.meta.current_page < props.meta.last_page)

const navButton =
  'inline-flex size-9 items-center justify-center rounded-lg border border-gray-300 bg-white text-gray-600 transition hover:border-gray-400 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-white'
</script>

<template>
  <nav
    class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 bg-gray-50/60 px-5 py-3"
    aria-label="Navigasi halaman"
  >
    <p class="text-xs text-gray-500 tabular">
      Menampilkan
      <span class="font-medium text-gray-700">{{ meta.from ?? 0 }}</span>
      sampai
      <span class="font-medium text-gray-700">{{ meta.to ?? 0 }}</span>
      dari
      <span class="font-medium text-gray-700">{{ meta.total.toLocaleString('id-ID') }}</span>
      data
    </p>

    <div v-if="meta.last_page > 1" class="flex items-center gap-1">
      <button type="button" :class="navButton" :disabled="!canPrevious" aria-label="Halaman sebelumnya" @click="emit('change', meta.current_page - 1)">
        <ChevronLeft :size="16" />
      </button>

      <button
        v-if="pages[0] !== undefined && pages[0] > 1"
        type="button"
        class="size-9 rounded-lg text-sm font-medium text-gray-600 transition hover:bg-gray-100 tabular"
        @click="emit('change', 1)"
      >
        1
      </button>
      <span v-if="pages[0] !== undefined && pages[0] > 2" class="px-1 text-gray-400">...</span>

      <button
        v-for="page in pages"
        :key="page"
        type="button"
        class="size-9 rounded-lg text-sm font-medium transition tabular"
        :class="
          page === meta.current_page
            ? 'bg-brand-600 text-white shadow-card'
            : 'text-gray-600 hover:bg-gray-100'
        "
        :aria-current="page === meta.current_page ? 'page' : undefined"
        @click="emit('change', page)"
      >
        {{ page }}
      </button>

      <span v-if="pages[pages.length - 1]! < meta.last_page - 1" class="px-1 text-gray-400">...</span>
      <button
        v-if="pages[pages.length - 1]! < meta.last_page"
        type="button"
        class="size-9 rounded-lg text-sm font-medium text-gray-600 transition hover:bg-gray-100 tabular"
        @click="emit('change', meta.last_page)"
      >
        {{ meta.last_page }}
      </button>

      <button type="button" :class="navButton" :disabled="!canNext" aria-label="Halaman berikutnya" @click="emit('change', meta.current_page + 1)">
        <ChevronRight :size="16" />
      </button>
    </div>
  </nav>
</template>
