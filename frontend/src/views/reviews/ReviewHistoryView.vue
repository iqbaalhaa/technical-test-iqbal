<script setup lang="ts">
import { onMounted, reactive, ref, watch } from 'vue'

import AppLayout from '@/layouts/AppLayout.vue'
import EmptyState from '@/components/EmptyState.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import { exportApi } from '@/services/exports'
import { readErrorMessage } from '@/services/http'
import { reviewApi } from '@/services/reviews'
import { useToastStore } from '@/stores/toast'
import { formatDateTime, saveBlob } from '@/utils/format'
import type { ApplicationReview, Paginated } from '@/types'

const toast = useToastStore()

const result = ref<Paginated<ApplicationReview> | null>(null)
const loading = ref(true)
const error = ref('')
const exporting = ref(false)

const filters = reactive({ q: '', decision: '', from: '', to: '', page: 1 })

const decisionOptions = [
  { value: '', label: 'Semua keputusan' },
  { value: 'approved', label: 'Disetujui' },
  { value: 'revision_requested', label: 'Perlu Revisi' },
  { value: 'rejected', label: 'Ditolak' },
]

const decisionTone: Record<string, string> = {
  approved: 'border-emerald-200 bg-emerald-50 text-emerald-800',
  revision_requested: 'border-orange-200 bg-orange-50 text-orange-800',
  rejected: 'border-rose-200 bg-rose-50 text-rose-800',
}

onMounted(load)

async function load(): Promise<void> {
  loading.value = true
  error.value = ''

  try {
    result.value = await reviewApi.history({
      q: filters.q || undefined,
      decision: filters.decision || undefined,
      from: filters.from || undefined,
      to: filters.to || undefined,
      page: filters.page,
    })
  } catch (exception) {
    error.value = readErrorMessage(exception, 'Histori penilaian gagal dimuat.')
  } finally {
    loading.value = false
  }
}

let debounce: ReturnType<typeof setTimeout> | undefined

watch(
  () => [filters.q, filters.decision, filters.from, filters.to],
  () => {
    clearTimeout(debounce)
    debounce = setTimeout(() => {
      filters.page = 1
      void load()
    }, 350)
  },
)

/**
 * Berkas ekspor dibuat di latar belakang, jadi setelah permintaan dikirim
 * kemajuannya ditanyakan berkala sampai berkasnya siap diunduh.
 */
async function requestExport(): Promise<void> {
  exporting.value = true

  try {
    const created = await exportApi.request()
    toast.info(created.message)

    for (let attempt = 0; attempt < 30; attempt++) {
      await new Promise((resolve) => setTimeout(resolve, 1500))
      const current = await exportApi.find(created.data.id)

      if (current.status === 'completed') {
        saveBlob(await exportApi.download(current.id), current.file_name ?? 'permohonan.xlsx')
        toast.success(`Berkas berisi ${current.row_count} baris berhasil diunduh.`)

        return
      }

      if (current.status === 'failed') {
        toast.error(current.error_message ?? 'Pembuatan berkas ekspor gagal.')

        return
      }
    }

    toast.info('Berkas masih diproses. Pastikan pekerja antrean berjalan, lalu coba lagi.')
  } catch (exception) {
    toast.error(readErrorMessage(exception, 'Ekspor gagal diminta.'))
  } finally {
    exporting.value = false
  }
}
</script>

<template>
  <AppLayout>
    <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="text-2xl font-semibold text-slate-900">Histori Penilaian</h1>
        <p class="mt-1 text-sm text-slate-600">
          Seluruh catatan dan keputusan penilaian yang tercatat pada sistem.
        </p>
      </div>

      <button
        type="button"
        class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50 disabled:opacity-60"
        :disabled="exporting"
        @click="requestExport"
      >
        {{ exporting ? 'Menyiapkan berkas…' : 'Ekspor Permohonan (Excel)' }}
      </button>
    </header>

    <div class="mb-4 grid gap-3 sm:grid-cols-4">
      <input
        v-model="filters.q"
        type="search"
        placeholder="Cari nomor atau judul"
        class="rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
      />
      <select
        v-model="filters.decision"
        class="rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
      >
        <option v-for="option in decisionOptions" :key="option.value" :value="option.value">
          {{ option.label }}
        </option>
      </select>
      <input
        v-model="filters.from"
        type="date"
        aria-label="Tanggal awal"
        class="rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
      />
      <input
        v-model="filters.to"
        type="date"
        aria-label="Tanggal akhir"
        class="rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
      />
    </div>

    <p v-if="error" class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
      {{ error }}
    </p>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
      <div v-if="loading" class="px-6 py-12 text-center text-sm text-slate-500">Memuat data…</div>

      <EmptyState
        v-else-if="!result?.data.length"
        title="Belum ada catatan penilaian"
        description="Catatan dan keputusan penilai akan tampil di sini."
      />

      <template v-else>
        <ul class="divide-y divide-slate-100">
          <li v-for="review in result.data" :key="review.id" class="px-5 py-4">
            <div class="flex flex-wrap items-center gap-3">
              <span
                class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                :class="decisionTone[review.decision ?? ''] ?? 'border-slate-200 bg-slate-100 text-slate-700'"
              >
                {{ review.decision_label ?? 'Catatan' }}
              </span>
              <RouterLink
                v-if="review.application"
                :to="{ name: 'applications.detail', params: { id: review.application.id } }"
                class="font-mono text-xs text-indigo-600 hover:underline"
              >
                {{ review.application.code }}
              </RouterLink>
              <span class="text-sm text-slate-700">{{ review.application?.title }}</span>
              <span class="ml-auto text-xs text-slate-400">{{ formatDateTime(review.created_at) }}</span>
            </div>

            <p class="mt-2 text-sm text-slate-600">{{ review.note }}</p>
            <p class="mt-1 text-xs text-slate-500">
              {{ review.reviewer?.name }} · Revisi {{ review.revision_no }}
            </p>
          </li>
        </ul>

        <PaginationBar :meta="result.meta" @change="(page) => ((filters.page = page), load())" />
      </template>
    </div>
  </AppLayout>
</template>
