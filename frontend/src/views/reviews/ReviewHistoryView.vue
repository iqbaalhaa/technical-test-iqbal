<script setup lang="ts">
import { onMounted, reactive, ref, watch } from 'vue'
import { BadgeCheck, CircleX, FilePenLine, FileSpreadsheet, History, MessageSquare } from '@lucide/vue'

import AlertMessage from '@/components/AlertMessage.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import DataPanel from '@/components/ui/DataPanel.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import PaginationBar from '@/components/ui/PaginationBar.vue'
import SearchInput from '@/components/ui/SearchInput.vue'
import SelectField from '@/components/ui/SelectField.vue'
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

const decisionStyles: Record<string, { classes: string; icon: typeof BadgeCheck }> = {
  approved: { classes: 'border-emerald-200 bg-emerald-50 text-emerald-800', icon: BadgeCheck },
  revision_requested: { classes: 'border-orange-200 bg-orange-50 text-orange-800', icon: FilePenLine },
  rejected: { classes: 'border-red-200 bg-red-50 text-red-800', icon: CircleX },
}

const noteStyle = { classes: 'border-gray-200 bg-gray-50 text-gray-700', icon: MessageSquare }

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

/*
 * Berkas ekspor dibuat di latar belakang, sehingga setelah permintaan
 * dikirim kemajuannya ditanyakan berkala sampai berkasnya siap diunduh.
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
  <AppLayout
    title="Histori Penilaian"
    description="Seluruh catatan dan keputusan penilaian yang tercatat pada sistem, lintas permohonan dan penilai."
    :breadcrumb="[{ label: 'Penilaian' }, { label: 'Histori' }]"
  >
    <template #actions>
      <BaseButton variant="secondary" size="sm" :loading="exporting" @click="requestExport">
        <template #icon><FileSpreadsheet :size="16" /></template>
        <span class="hidden sm:inline">{{ exporting ? 'Menyiapkan' : 'Ekspor Excel' }}</span>
        <span class="sm:hidden">Ekspor</span>
      </BaseButton>
    </template>

    <AlertMessage v-if="error" class="mb-5">{{ error }}</AlertMessage>

    <DataPanel flush>
      <template #actions>
        <div class="grid w-full gap-2.5 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_180px_150px_150px]">
          <SearchInput v-model="filters.q" placeholder="Cari nomor atau judul permohonan" />
          <SelectField v-model="filters.decision" label="Saring keputusan">
            <option v-for="option in decisionOptions" :key="option.value" :value="option.value">
              {{ option.label }}
            </option>
          </SelectField>
          <input
            v-model="filters.from"
            type="date"
            aria-label="Tanggal awal"
            class="h-10 rounded-lg border border-gray-300 bg-white px-3.5 text-sm text-gray-700 shadow-card transition hover:border-gray-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-100 focus:outline-none"
          />
          <input
            v-model="filters.to"
            type="date"
            aria-label="Tanggal akhir"
            class="h-10 rounded-lg border border-gray-300 bg-white px-3.5 text-sm text-gray-700 shadow-card transition hover:border-gray-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-100 focus:outline-none"
          />
        </div>
      </template>

      <div v-if="loading" class="divide-y divide-gray-100">
        <div v-for="row in 5" :key="row" class="space-y-2.5 px-5 py-4">
          <div class="flex items-center gap-3">
            <span class="skeleton h-5 w-24 rounded-full" />
            <span class="skeleton h-3.5 w-32" />
          </div>
          <span class="skeleton block h-3.5 w-3/4" />
        </div>
      </div>

      <EmptyState
        v-else-if="!result?.data.length"
        :icon="History"
        title="Belum ada catatan penilaian"
        description="Catatan dan keputusan yang ditulis penilai akan terkumpul di sini beserta permohonannya."
      />

      <ul v-else class="divide-y divide-gray-100">
        <li
          v-for="review in result.data"
          :key="review.id"
          class="px-5 py-4 transition-colors duration-100 hover:bg-gray-50/70"
        >
          <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
            <span
              class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium"
              :class="(decisionStyles[review.decision ?? ''] ?? noteStyle).classes"
            >
              <component :is="(decisionStyles[review.decision ?? ''] ?? noteStyle).icon" :size="13" aria-hidden="true" />
              {{ review.decision_label ?? 'Catatan' }}
            </span>

            <RouterLink
              v-if="review.application"
              :to="{ name: 'applications.detail', params: { id: review.application.id } }"
              class="rounded font-mono text-xs text-brand-700 transition hover:underline"
            >
              {{ review.application.code }}
            </RouterLink>

            <span class="min-w-0 flex-1 truncate text-sm text-gray-700">
              {{ review.application?.title }}
            </span>

            <span class="text-xs whitespace-nowrap text-gray-400 tabular">
              {{ formatDateTime(review.created_at) }}
            </span>
          </div>

          <p class="mt-2 text-sm leading-relaxed text-gray-600">{{ review.note }}</p>
          <p class="mt-1.5 text-xs text-gray-400">
            {{ review.reviewer?.name }} · Revisi ke-{{ review.revision_no }}
          </p>
        </li>
      </ul>

      <template v-if="result?.data.length && !loading" #footer>
        <PaginationBar :meta="result.meta" @change="(page) => ((filters.page = page), load())" />
      </template>
    </DataPanel>
  </AppLayout>
</template>
