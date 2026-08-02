<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { CirclePlus, Save, SquarePen, Tags, ToggleLeft, ToggleRight, Trash2 } from '@lucide/vue'

import AlertMessage from '@/components/AlertMessage.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import DataPanel from '@/components/ui/DataPanel.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import FormField from '@/components/FormField.vue'
import IconButton from '@/components/ui/IconButton.vue'
import ModalDialog from '@/components/ModalDialog.vue'
import PaginationBar from '@/components/ui/PaginationBar.vue'
import SearchInput from '@/components/ui/SearchInput.vue'
import SelectField from '@/components/ui/SelectField.vue'
import TableSkeleton from '@/components/ui/TableSkeleton.vue'
import { readErrorMessage, readValidationErrors } from '@/services/http'
import { masterDataApi, type DocumentTypeInput } from '@/services/masterData'
import { useToastStore } from '@/stores/toast'
import type { DocumentType, Paginated } from '@/types'

const toast = useToastStore()

const result = ref<Paginated<DocumentType> | null>(null)
const loading = ref(true)
const error = ref('')

const filters = reactive({ q: '', is_active: '', page: 1 })

const editing = ref<DocumentType | null>(null)
const showForm = ref(false)
const deleting = ref<DocumentType | null>(null)
const saving = ref(false)
const toggling = ref<number | null>(null)
const errors = ref<Record<string, string[]>>({})

const form = reactive<DocumentTypeInput>({ code: '', name: '', description: '', is_active: true })

const isFiltering = computed(() => filters.q !== '' || filters.is_active !== '')

onMounted(load)

async function load(): Promise<void> {
  loading.value = true
  error.value = ''

  try {
    result.value = await masterDataApi.documentTypes({
      q: filters.q || undefined,
      is_active: filters.is_active === '' ? undefined : filters.is_active,
      page: filters.page,
    })
  } catch (exception) {
    error.value = readErrorMessage(exception, 'Daftar jenis dokumen gagal dimuat.')
  } finally {
    loading.value = false
  }
}

let debounce: ReturnType<typeof setTimeout> | undefined

watch(
  () => [filters.q, filters.is_active],
  () => {
    clearTimeout(debounce)
    debounce = setTimeout(() => {
      filters.page = 1
      void load()
    }, 350)
  },
)

function openCreate(): void {
  editing.value = null
  errors.value = {}
  Object.assign(form, { code: '', name: '', description: '', is_active: true })
  showForm.value = true
}

function openEdit(type: DocumentType): void {
  editing.value = type
  errors.value = {}
  Object.assign(form, {
    code: type.code,
    name: type.name,
    description: type.description ?? '',
    is_active: type.is_active,
  })
  showForm.value = true
}

async function save(): Promise<void> {
  saving.value = true
  errors.value = {}

  try {
    const outcome = editing.value
      ? await masterDataApi.updateDocumentType(editing.value.id, { ...form })
      : await masterDataApi.createDocumentType({ ...form })

    toast.success(outcome.message)
    showForm.value = false
    await load()
  } catch (exception) {
    errors.value = readValidationErrors(exception)

    if (Object.keys(errors.value).length === 0) {
      toast.error(readErrorMessage(exception, 'Jenis dokumen gagal disimpan.'))
    }
  } finally {
    saving.value = false
  }
}

/*
 * Menonaktifkan lebih aman daripada menghapus: jenis dokumen yang tidak lagi
 * dilayani tetap dibutuhkan permohonan lama agar riwayatnya dapat ditelusuri.
 */
async function toggleActive(type: DocumentType): Promise<void> {
  toggling.value = type.id

  try {
    const outcome = await masterDataApi.updateDocumentType(type.id, {
      code: type.code,
      name: type.name,
      description: type.description ?? '',
      is_active: !type.is_active,
    })

    toast.success(outcome.message)
    await load()
  } catch (exception) {
    toast.error(readErrorMessage(exception, 'Status jenis dokumen gagal diubah.'))
  } finally {
    toggling.value = null
  }
}

async function remove(): Promise<void> {
  if (!deleting.value) {
    return
  }

  saving.value = true

  try {
    await masterDataApi.removeDocumentType(deleting.value.id)
    toast.success('Jenis dokumen dihapus.')
    deleting.value = null
    await load()
  } catch (exception) {
    // Jenis dokumen yang sudah dipakai permohonan ditolak penghapusannya di server.
    toast.error(readErrorMessage(exception, 'Jenis dokumen gagal dihapus.'))
    deleting.value = null
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <AppLayout
    title="Master Jenis Dokumen"
    description="Daftar dokumen kelayakan yang dapat dimohonkan. Hanya jenis yang aktif muncul pada formulir pemohon."
    :breadcrumb="[{ label: 'Master Data' }, { label: 'Jenis Dokumen' }]"
  >
    <template #actions>
      <BaseButton variant="primary" size="sm" @click="openCreate">
        <template #icon><CirclePlus :size="16" /></template>
        <span class="hidden sm:inline">Tambah Jenis</span>
        <span class="sm:hidden">Tambah</span>
      </BaseButton>
    </template>

    <AlertMessage v-if="error" class="mb-5">{{ error }}</AlertMessage>

    <DataPanel flush>
      <template #actions>
        <div class="grid w-full gap-2.5 sm:grid-cols-[minmax(0,1fr)_180px]">
          <SearchInput v-model="filters.q" placeholder="Cari kode atau nama jenis dokumen" />
          <SelectField v-model="filters.is_active" label="Saring status">
            <option value="">Semua status</option>
            <option value="1">Aktif</option>
            <option value="0">Nonaktif</option>
          </SelectField>
        </div>
      </template>

      <TableSkeleton v-if="loading" :columns="5" />

      <EmptyState
        v-else-if="!result?.data.length"
        :icon="Tags"
        :title="isFiltering ? 'Tidak ada jenis dokumen yang cocok' : 'Belum ada jenis dokumen'"
        :description="
          isFiltering
            ? 'Coba ubah kata kunci pencarian atau pilih status yang berbeda.'
            : 'Tambahkan jenis dokumen agar pemohon dapat memilihnya pada formulir permohonan.'
        "
      >
        <BaseButton variant="primary" size="sm" @click="openCreate">
          <template #icon><CirclePlus :size="16" /></template>
          Tambah jenis dokumen
        </BaseButton>
      </EmptyState>

      <div v-else class="overflow-x-auto">
        <table class="w-full min-w-208 text-sm">
          <!--
            Kepala tabel sengaja tidak dibuat sticky. Pembungkus gulir mendatar di
            atasnya sudah menjadi scroll container tersendiri, sehingga offset sticky
            tidak diukur terhadap layar melainkan terhadap pembungkus itu: kepala
            tabel justru turun setinggi bilah atas dan menutupi baris pertama.
          -->
          <thead class="bg-gray-50">
            <tr class="border-b border-gray-200 text-left text-xs font-medium tracking-wide text-gray-500 uppercase">
              <th scope="col" class="px-5 py-3">Kode</th>
              <th scope="col" class="px-5 py-3">Nama</th>
              <th scope="col" class="px-5 py-3">Keterangan</th>
              <th scope="col" class="px-5 py-3">Status</th>
              <th scope="col" class="px-5 py-3 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr
              v-for="type in result.data"
              :key="type.id"
              class="transition-colors duration-100 hover:bg-brand-50/40"
            >
              <td class="px-5 py-3.5">
                <span class="rounded-md bg-gray-100 px-2 py-1 font-mono text-xs font-medium text-gray-700">
                  {{ type.code }}
                </span>
              </td>
              <td class="px-5 py-3.5 font-medium text-gray-900">{{ type.name }}</td>
              <td class="max-w-md px-5 py-3.5">
                <span class="block truncate text-gray-600">{{ type.description ?? '-' }}</span>
              </td>
              <td class="px-5 py-3.5">
                <span
                  class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium"
                  :class="
                    type.is_active
                      ? 'border-brand-200 bg-brand-50 text-brand-800'
                      : 'border-gray-200 bg-gray-50 text-gray-600'
                  "
                >
                  <span class="size-1.5 rounded-full" :class="type.is_active ? 'bg-brand-500' : 'bg-gray-400'" />
                  {{ type.is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
              </td>
              <td class="px-5 py-3.5">
                <div class="flex items-center justify-end gap-0.5">
                  <IconButton label="Ubah jenis dokumen" tone="brand" @click="openEdit(type)">
                    <SquarePen :size="16" />
                  </IconButton>
                  <IconButton
                    :label="type.is_active ? 'Nonaktifkan' : 'Aktifkan'"
                    :disabled="toggling === type.id"
                    @click="toggleActive(type)"
                  >
                    <component :is="type.is_active ? ToggleRight : ToggleLeft" :size="17" />
                  </IconButton>
                  <IconButton label="Hapus jenis dokumen" tone="danger" @click="deleting = type">
                    <Trash2 :size="16" />
                  </IconButton>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <template v-if="result?.data.length && !loading" #footer>
        <PaginationBar :meta="result.meta" @change="(page) => ((filters.page = page), load())" />
      </template>
    </DataPanel>

    <ModalDialog
      :open="showForm"
      :title="editing ? 'Ubah Jenis Dokumen' : 'Tambah Jenis Dokumen'"
      description="Kode dipakai sebagai awalan nomor permohonan, misalnya SKO-2026-000123."
      :icon="editing ? SquarePen : Tags"
      @close="showForm = false"
    >
      <form class="space-y-5" novalidate @submit.prevent="save">
        <div class="grid gap-5 sm:grid-cols-[140px_minmax(0,1fr)]">
          <FormField id="code" v-model="form.code" label="Kode" placeholder="SKO" required :errors="errors.code" />
          <FormField id="name" v-model="form.name" label="Nama" required :errors="errors.name" />
        </div>

        <div>
          <label for="description" class="mb-1.5 block text-sm font-medium text-gray-700">Keterangan</label>
          <textarea
            id="description"
            v-model="form.description"
            rows="3"
            class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm leading-relaxed text-gray-900 shadow-card transition placeholder:text-gray-400 hover:border-gray-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-100 focus:outline-none"
            placeholder="Penjelasan singkat tentang dokumen ini"
          />
          <p v-for="text in errors.description" :key="text" class="mt-1.5 text-xs text-red-600">{{ text }}</p>
        </div>

        <label
          class="flex cursor-pointer items-start gap-3 rounded-lg border border-gray-200 bg-gray-50/60 px-4 py-3 transition hover:border-gray-300"
        >
          <input v-model="form.is_active" type="checkbox" class="mt-0.5 size-4 accent-brand-600" />
          <span>
            <span class="block text-sm font-medium text-gray-800">Aktif</span>
            <span class="block text-xs text-gray-500">Dapat dipilih pemohon pada formulir permohonan baru.</span>
          </span>
        </label>

        <div class="flex justify-end gap-2.5 border-t border-gray-100 pt-5">
          <BaseButton variant="ghost" @click="showForm = false">Batal</BaseButton>
          <BaseButton type="submit" variant="primary" :loading="saving">
            <template #icon><Save :size="16" /></template>
            Simpan
          </BaseButton>
        </div>
      </form>
    </ModalDialog>

    <ConfirmDialog
      :open="deleting !== null"
      title="Hapus jenis dokumen?"
      :description="`${deleting?.name ?? ''} akan dihapus. Bila sudah pernah dipakai permohonan, nonaktifkan saja agar riwayatnya tetap utuh.`"
      confirm-label="Hapus Jenis"
      tone="danger"
      :busy="saving"
      @confirm="remove"
      @cancel="deleting = null"
    />
  </AppLayout>
</template>
