<script setup lang="ts">
import { onMounted, reactive, ref, watch } from 'vue'

import AppLayout from '@/layouts/AppLayout.vue'
import EmptyState from '@/components/EmptyState.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { applicationApi } from '@/services/applications'
import { readErrorMessage } from '@/services/http'
import { referenceApi } from '@/services/references'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import { formatDate } from '@/utils/format'
import type { Application, DocumentType, Paginated } from '@/types'

const auth = useAuthStore()
const toast = useToastStore()

const result = ref<Paginated<Application> | null>(null)
const documentTypes = ref<DocumentType[]>([])
const loading = ref(true)
const error = ref('')

const filters = reactive({
  q: '',
  status: '',
  document_type_id: '' as string | number,
  page: 1,
})

const statusOptions = [
  { value: '', label: 'Semua status' },
  { value: 'draft', label: 'Draf' },
  { value: 'submitted', label: 'Menunggu Penilaian' },
  { value: 'under_review', label: 'Sedang Dinilai' },
  { value: 'revision_requested', label: 'Perlu Revisi' },
  { value: 'approved', label: 'Disetujui' },
  { value: 'rejected', label: 'Ditolak' },
]

onMounted(async () => {
  documentTypes.value = await referenceApi.documentTypes().catch(() => [])
  await load()
})

async function load(): Promise<void> {
  loading.value = true
  error.value = ''

  try {
    result.value = await applicationApi.list({
      q: filters.q || undefined,
      status: filters.status || undefined,
      document_type_id: filters.document_type_id || undefined,
      page: filters.page,
    })
  } catch (exception) {
    error.value = readErrorMessage(exception, 'Daftar permohonan gagal dimuat.')
  } finally {
    loading.value = false
  }
}

/**
 * Penyaring yang diketik menunggu jeda singkat sebelum dikirim, supaya
 * setiap huruf tidak menghasilkan satu permintaan tersendiri.
 */
let debounce: ReturnType<typeof setTimeout> | undefined

watch(
  () => [filters.q, filters.status, filters.document_type_id],
  () => {
    clearTimeout(debounce)
    debounce = setTimeout(() => {
      filters.page = 1
      void load()
    }, 350)
  },
)

function goToPage(page: number): void {
  filters.page = page
  void load()
}

async function downloadPdf(application: Application): Promise<void> {
  try {
    const { saveBlob } = await import('@/utils/format')
    saveBlob(await applicationApi.downloadPdf(application.id), `permohonan-${application.code}.pdf`)
  } catch (exception) {
    toast.error(readErrorMessage(exception, 'Berkas PDF gagal diunduh.'))
  }
}
</script>

<template>
  <AppLayout>
    <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="text-2xl font-semibold text-slate-900">
          {{ auth.role === 'pemohon' ? 'Permohonan Saya' : 'Seluruh Permohonan' }}
        </h1>
        <p class="mt-1 text-sm text-slate-600">
          {{
            auth.role === 'pemohon'
              ? 'Ajukan permohonan dokumen kelayakan dan pantau perkembangannya.'
              : 'Daftar seluruh permohonan yang tercatat pada sistem.'
          }}
        </p>
      </div>

      <RouterLink
        v-if="auth.can('applications.create')"
        :to="{ name: 'applications.create' }"
        class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700"
      >
        Buat Permohonan
      </RouterLink>
    </header>

    <div class="mb-4 grid gap-3 sm:grid-cols-3">
      <input
        v-model="filters.q"
        type="search"
        placeholder="Cari nomor atau judul permohonan"
        class="rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
      />
      <select
        v-model="filters.status"
        class="rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
      >
        <option v-for="option in statusOptions" :key="option.value" :value="option.value">
          {{ option.label }}
        </option>
      </select>
      <select
        v-model="filters.document_type_id"
        class="rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
      >
        <option value="">Semua jenis dokumen</option>
        <option v-for="type in documentTypes" :key="type.id" :value="type.id">{{ type.name }}</option>
      </select>
    </div>

    <p v-if="error" class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
      {{ error }}
    </p>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
      <div v-if="loading" class="px-6 py-12 text-center text-sm text-slate-500">Memuat data…</div>

      <EmptyState
        v-else-if="!result?.data.length"
        title="Belum ada permohonan"
        description="Permohonan yang Anda buat akan tampil di sini."
      >
        <RouterLink
          v-if="auth.can('applications.create')"
          :to="{ name: 'applications.create' }"
          class="text-sm font-medium text-indigo-600 hover:underline"
        >
          Buat permohonan pertama
        </RouterLink>
      </EmptyState>

      <template v-else>
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
              <tr>
                <th class="px-4 py-3 font-medium">Nomor</th>
                <th class="px-4 py-3 font-medium">Judul</th>
                <th class="px-4 py-3 font-medium">Jenis</th>
                <th v-if="auth.role !== 'pemohon'" class="px-4 py-3 font-medium">Pemohon</th>
                <th class="px-4 py-3 font-medium">Status</th>
                <th class="px-4 py-3 font-medium">Dibuat</th>
                <th class="px-4 py-3 text-right font-medium">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="application in result.data" :key="application.id" class="hover:bg-slate-50">
                <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ application.code }}</td>
                <td class="px-4 py-3">
                  <RouterLink
                    :to="{ name: 'applications.detail', params: { id: application.id } }"
                    class="font-medium text-slate-900 hover:text-indigo-600"
                  >
                    {{ application.title }}
                  </RouterLink>
                  <p v-if="application.current_revision > 0" class="text-xs text-orange-700">
                    {{ application.revision_label }}
                  </p>
                </td>
                <td class="px-4 py-3 text-slate-600">{{ application.document_type?.code }}</td>
                <td v-if="auth.role !== 'pemohon'" class="px-4 py-3 text-slate-600">
                  {{ application.applicant?.name }}
                </td>
                <td class="px-4 py-3">
                  <StatusBadge :status="application.status" :label="application.status_label" />
                </td>
                <td class="px-4 py-3 text-slate-500">{{ formatDate(application.created_at) }}</td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                  <RouterLink
                    :to="{ name: 'applications.detail', params: { id: application.id } }"
                    class="text-xs font-medium text-indigo-600 hover:underline"
                  >
                    Detail
                  </RouterLink>
                  <button
                    type="button"
                    class="ml-3 text-xs font-medium text-slate-500 hover:underline"
                    @click="downloadPdf(application)"
                  >
                    PDF
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <PaginationBar :meta="result.meta" @change="goToPage" />
      </template>
    </div>
  </AppLayout>
</template>
