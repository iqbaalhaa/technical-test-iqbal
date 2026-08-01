<script setup lang="ts">
import { onMounted, reactive, ref, watch } from 'vue'

import AppLayout from '@/layouts/AppLayout.vue'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import EmptyState from '@/components/EmptyState.vue'
import FormField from '@/components/FormField.vue'
import ModalDialog from '@/components/ModalDialog.vue'
import PaginationBar from '@/components/PaginationBar.vue'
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
const errors = ref<Record<string, string[]>>({})

const form = reactive<DocumentTypeInput>({ code: '', name: '', description: '', is_active: true })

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

/**
 * Menonaktifkan lebih aman daripada menghapus: jenis dokumen yang tidak lagi
 * dilayani tetap dibutuhkan permohonan lama agar riwayatnya dapat ditelusuri.
 */
async function toggleActive(type: DocumentType): Promise<void> {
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
    // Jenis dokumen yang sudah dipakai permohonan ditolak penghapusannya oleh
    // batasan kunci asing di basis data.
    toast.error(
      readErrorMessage(exception, 'Jenis dokumen gagal dihapus. Kemungkinan masih dipakai permohonan; nonaktifkan saja.'),
    )
    deleting.value = null
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <AppLayout>
    <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="text-2xl font-semibold text-slate-900">Master Jenis Dokumen</h1>
        <p class="mt-1 text-sm text-slate-600">
          Daftar dokumen kelayakan yang dapat dimohonkan. Hanya yang aktif muncul pada formulir pemohon.
        </p>
      </div>

      <button
        type="button"
        class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700"
        @click="openCreate"
      >
        Tambah Jenis Dokumen
      </button>
    </header>

    <div class="mb-4 grid gap-3 sm:grid-cols-3">
      <input
        v-model="filters.q"
        type="search"
        placeholder="Cari kode atau nama"
        class="rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 sm:col-span-2"
      />
      <select
        v-model="filters.is_active"
        class="rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
      >
        <option value="">Semua status</option>
        <option value="1">Aktif</option>
        <option value="0">Nonaktif</option>
      </select>
    </div>

    <p v-if="error" class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
      {{ error }}
    </p>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
      <div v-if="loading" class="px-6 py-12 text-center text-sm text-slate-500">Memuat data…</div>

      <EmptyState v-else-if="!result?.data.length" title="Tidak ada jenis dokumen yang cocok" />

      <template v-else>
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
              <tr>
                <th class="px-4 py-3 font-medium">Kode</th>
                <th class="px-4 py-3 font-medium">Nama</th>
                <th class="px-4 py-3 font-medium">Keterangan</th>
                <th class="px-4 py-3 font-medium">Status</th>
                <th class="px-4 py-3 text-right font-medium">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="type in result.data" :key="type.id" class="hover:bg-slate-50">
                <td class="px-4 py-3 font-mono text-xs font-medium text-slate-800">{{ type.code }}</td>
                <td class="px-4 py-3 font-medium text-slate-900">{{ type.name }}</td>
                <td class="max-w-md px-4 py-3 text-slate-600">{{ type.description ?? '—' }}</td>
                <td class="px-4 py-3">
                  <span
                    class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                    :class="
                      type.is_active
                        ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                        : 'border-slate-200 bg-slate-100 text-slate-600'
                    "
                  >
                    {{ type.is_active ? 'Aktif' : 'Nonaktif' }}
                  </span>
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                  <button type="button" class="text-xs font-medium text-indigo-600 hover:underline" @click="openEdit(type)">
                    Ubah
                  </button>
                  <button
                    type="button"
                    class="ml-3 text-xs font-medium text-slate-600 hover:underline"
                    @click="toggleActive(type)"
                  >
                    {{ type.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                  </button>
                  <button
                    type="button"
                    class="ml-3 text-xs font-medium text-rose-600 hover:underline"
                    @click="deleting = type"
                  >
                    Hapus
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <PaginationBar :meta="result.meta" @change="(page) => ((filters.page = page), load())" />
      </template>
    </div>

    <ModalDialog
      :open="showForm"
      :title="editing ? 'Ubah Jenis Dokumen' : 'Tambah Jenis Dokumen'"
      description="Kode dipakai sebagai awalan nomor permohonan, misalnya SKO-2026-000123."
      @close="showForm = false"
    >
      <form class="space-y-4" novalidate @submit.prevent="save">
        <FormField
          id="code"
          v-model="form.code"
          label="Kode"
          placeholder="SKO"
          required
          :errors="errors.code"
        />
        <FormField id="name" v-model="form.name" label="Nama" required :errors="errors.name" />

        <div>
          <label for="description" class="mb-1.5 block text-sm font-medium text-slate-700">Keterangan</label>
          <textarea
            id="description"
            v-model="form.description"
            rows="3"
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
          />
          <p v-for="text in errors.description" :key="text" class="mt-1.5 text-xs text-rose-600">{{ text }}</p>
        </div>

        <label class="flex items-center gap-2.5">
          <input v-model="form.is_active" type="checkbox" class="size-4" />
          <span class="text-sm text-slate-700">Aktif dan dapat dipilih pemohon</span>
        </label>

        <div class="flex justify-end gap-2 pt-2">
          <button
            type="button"
            class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
            @click="showForm = false"
          >
            Batal
          </button>
          <button
            type="submit"
            class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:opacity-60"
            :disabled="saving"
          >
            {{ saving ? 'Menyimpan…' : 'Simpan' }}
          </button>
        </div>
      </form>
    </ModalDialog>

    <ConfirmDialog
      :open="deleting !== null"
      title="Hapus jenis dokumen?"
      :description="`${deleting?.name ?? ''} akan dihapus. Bila sudah pernah dipakai permohonan, nonaktifkan saja agar riwayatnya tetap utuh.`"
      confirm-label="Hapus"
      tone="danger"
      :busy="saving"
      @confirm="remove"
      @cancel="deleting = null"
    />
  </AppLayout>
</template>
