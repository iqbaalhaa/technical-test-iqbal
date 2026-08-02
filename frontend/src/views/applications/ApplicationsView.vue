<script setup lang="ts">
import { onMounted, reactive, ref, watch } from 'vue'
import { CirclePlus, Eye, FileDown, FileText, FolderOpen, SquarePen } from '@lucide/vue'

import AlertMessage from '@/components/AlertMessage.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import DataPanel from '@/components/ui/DataPanel.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import IconButton from '@/components/ui/IconButton.vue'
import PaginationBar from '@/components/ui/PaginationBar.vue'
import SearchInput from '@/components/ui/SearchInput.vue'
import SelectField from '@/components/ui/SelectField.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import TableSkeleton from '@/components/ui/TableSkeleton.vue'
import { applicationApi } from '@/services/applications'
import { readErrorMessage } from '@/services/http'
import { referenceApi } from '@/services/references'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import { formatDate, saveBlob } from '@/utils/format'
import type { Application, DocumentType, Paginated } from '@/types'

const auth = useAuthStore()
const toast = useToastStore()

const result = ref<Paginated<Application> | null>(null)
const documentTypes = ref<DocumentType[]>([])
const loading = ref(true)
const error = ref('')
const downloading = ref<number | null>(null)

const filters = reactive({ q: '', status: '', document_type_id: '' as string | number, page: 1 })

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

/*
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
  downloading.value = application.id

  try {
    saveBlob(await applicationApi.downloadPdf(application.id), `permohonan-${application.code}.pdf`)
  } catch (exception) {
    toast.error(readErrorMessage(exception, 'Berkas PDF gagal diunduh.'))
  } finally {
    downloading.value = null
  }
}
</script>

<template>
  <AppLayout
    :title="auth.role === 'pemohon' ? 'Permohonan Saya' : 'Semua Permohonan'"
    :description="
      auth.role === 'pemohon'
        ? 'Ajukan permohonan dokumen kelayakan dan pantau perkembangan penilaiannya.'
        : 'Seluruh permohonan yang tercatat pada sistem, lintas pemohon dan jenis dokumen.'
    "
    :breadcrumb="[{ label: 'Permohonan' }]"
  >
    <template #actions>
      <RouterLink v-if="auth.can('applications.create')" :to="{ name: 'applications.create' }">
        <BaseButton variant="primary" size="sm">
          <template #icon><CirclePlus :size="16" /></template>
          <span class="hidden sm:inline">Buat Permohonan</span>
          <span class="sm:hidden">Buat</span>
        </BaseButton>
      </RouterLink>
    </template>

    <AlertMessage v-if="error" class="mb-5">{{ error }}</AlertMessage>

    <DataPanel flush>
      <template #actions>
        <div class="grid w-full gap-2.5 sm:grid-cols-[minmax(0,1fr)_170px_190px]">
          <SearchInput v-model="filters.q" placeholder="Cari nomor atau judul permohonan" />
          <SelectField v-model="filters.status" label="Saring status">
            <option v-for="option in statusOptions" :key="option.value" :value="option.value">
              {{ option.label }}
            </option>
          </SelectField>
          <SelectField v-model="filters.document_type_id" label="Saring jenis dokumen" :icon="FileText">
            <option value="">Semua jenis dokumen</option>
            <option v-for="type in documentTypes" :key="type.id" :value="type.id">{{ type.name }}</option>
          </SelectField>
        </div>
      </template>

      <TableSkeleton v-if="loading" :columns="auth.role === 'pemohon' ? 5 : 6" />

      <EmptyState
        v-else-if="!result?.data.length"
        :icon="FolderOpen"
        title="Belum ada permohonan"
        :description="
          filters.q || filters.status || filters.document_type_id
            ? 'Tidak ada data yang cocok dengan penyaring yang dipakai. Coba ubah kata kunci atau statusnya.'
            : 'Permohonan yang Anda buat akan tampil di sini beserta perkembangan penilaiannya.'
        "
      >
        <RouterLink v-if="auth.can('applications.create')" :to="{ name: 'applications.create' }">
          <BaseButton variant="primary" size="sm">
            <template #icon><CirclePlus :size="16" /></template>
            Buat permohonan pertama
          </BaseButton>
        </RouterLink>
      </EmptyState>

      <template v-else>
        <div class="overflow-x-auto">
          <table class="w-full min-w-208 text-sm">
            <!--
              Kepala tabel sengaja tidak dibuat sticky. Pembungkus gulir mendatar di
              atasnya sudah menjadi scroll container tersendiri, sehingga offset sticky
              tidak diukur terhadap layar melainkan terhadap pembungkus itu: kepala
              tabel justru turun setinggi bilah atas dan menutupi baris pertama.
            -->
            <thead class="bg-gray-50">
              <tr class="border-b border-gray-200 text-left text-xs font-medium tracking-wide text-gray-500 uppercase">
                <th scope="col" class="px-5 py-3">Nomor</th>
                <th scope="col" class="px-5 py-3">Permohonan</th>
                <th scope="col" class="px-5 py-3">Jenis</th>
                <th v-if="auth.role !== 'pemohon'" scope="col" class="px-5 py-3">Pemohon</th>
                <th scope="col" class="px-5 py-3">Status</th>
                <th scope="col" class="px-5 py-3">Dibuat</th>
                <th scope="col" class="px-5 py-3 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <tr
                v-for="application in result.data"
                :key="application.id"
                class="transition-colors duration-100 hover:bg-brand-50/40"
              >
                <td class="px-5 py-3.5 font-mono text-xs whitespace-nowrap text-gray-600">
                  {{ application.code }}
                </td>
                <td class="max-w-xs px-5 py-3.5">
                  <RouterLink
                    :to="{ name: 'applications.detail', params: { id: application.id } }"
                    class="block truncate font-medium text-gray-900 transition hover:text-brand-700"
                  >
                    {{ application.title }}
                  </RouterLink>
                  <p v-if="application.current_revision > 0" class="mt-0.5 text-xs text-orange-600">
                    {{ application.revision_label }}
                  </p>
                </td>
                <td class="px-5 py-3.5 whitespace-nowrap text-gray-600">
                  {{ application.document_type?.code }}
                </td>
                <td v-if="auth.role !== 'pemohon'" class="max-w-44 px-5 py-3.5">
                  <p class="truncate text-gray-700">{{ application.applicant?.name }}</p>
                  <p v-if="application.applicant?.institution" class="truncate text-xs text-gray-400">
                    {{ application.applicant.institution }}
                  </p>
                </td>
                <td class="px-5 py-3.5">
                  <StatusBadge :status="application.status" :label="application.status_label" />
                </td>
                <td class="px-5 py-3.5 whitespace-nowrap text-gray-500 tabular">
                  {{ formatDate(application.created_at) }}
                </td>
                <td class="px-5 py-3.5">
                  <div class="flex items-center justify-end gap-0.5">
                    <RouterLink :to="{ name: 'applications.detail', params: { id: application.id } }">
                      <IconButton label="Lihat detail" tone="brand">
                        <Eye :size="16" />
                      </IconButton>
                    </RouterLink>
                    <RouterLink
                      v-if="application.abilities?.update"
                      :to="{ name: 'applications.edit', params: { id: application.id } }"
                    >
                      <IconButton label="Ubah permohonan" tone="brand">
                        <SquarePen :size="16" />
                      </IconButton>
                    </RouterLink>
                    <IconButton
                      label="Unduh PDF"
                      :disabled="downloading === application.id"
                      @click="downloadPdf(application)"
                    >
                      <FileDown :size="16" />
                    </IconButton>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </template>

      <template v-if="result?.data.length && !loading" #footer>
        <PaginationBar :meta="result.meta" @change="goToPage" />
      </template>
    </DataPanel>
  </AppLayout>
</template>
