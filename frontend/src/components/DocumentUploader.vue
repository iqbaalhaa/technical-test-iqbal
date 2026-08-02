<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { Download, FileText, Trash2, Upload, UploadCloud } from '@lucide/vue'

import IconButton from '@/components/ui/IconButton.vue'
import { applicationApi } from '@/services/applications'
import { readErrorMessage } from '@/services/http'
import { referenceApi, type UploadRules } from '@/services/references'
import { useToastStore } from '@/stores/toast'
import { saveBlob } from '@/utils/format'
import type { ApplicationDocument } from '@/types'

const props = defineProps<{
  applicationId: number
  documents: ApplicationDocument[]
  editable: boolean
}>()

const emit = defineEmits<{ changed: [] }>()

const toast = useToastStore()
const rules = ref<UploadRules | null>(null)
const input = ref<HTMLInputElement | null>(null)
const uploading = ref(false)
const progress = ref(0)
const dragging = ref(false)
const error = ref('')

onMounted(async () => {
  try {
    rules.value = await referenceApi.uploadRules()
  } catch {
    // Aturan gagal dimuat bukan alasan menghalangi unggahan; server tetap memeriksa berkasnya.
  }
})

const accept = computed(() =>
  rules.value ? rules.value.allowed_extensions.map((ext) => `.${ext}`).join(',') : undefined,
)

const hint = computed(() => {
  if (!rules.value) {
    return 'Memuat aturan unggahan'
  }

  return `${rules.value.allowed_extensions.join(', ').toUpperCase()} · maksimal ${Math.round(rules.value.max_size_kb / 1024)} MB per berkas`
})

const isFull = computed(
  () => rules.value !== null && props.documents.length >= rules.value.max_per_revision,
)

/*
 * Pemeriksaan di sisi klien hanya untuk menghemat waktu pengguna; server
 * tetap memeriksa ulang setiap berkas yang masuk.
 */
function validate(file: File): string | null {
  if (!rules.value) {
    return null
  }

  const extension = file.name.split('.').pop()?.toLowerCase() ?? ''

  if (!rules.value.allowed_extensions.includes(extension)) {
    return `Format berkas "${extension || 'tidak dikenal'}" tidak diterima.`
  }

  if (file.size / 1024 > rules.value.max_size_kb) {
    return `Ukuran berkas melebihi ${Math.round(rules.value.max_size_kb / 1024)} MB.`
  }

  return null
}

async function handleFiles(files: FileList | null): Promise<void> {
  if (!files?.length) {
    return
  }

  error.value = ''

  for (const file of Array.from(files)) {
    const problem = validate(file)

    if (problem !== null) {
      error.value = problem
      break
    }

    await upload(file)
  }

  if (input.value) {
    input.value.value = ''
  }
}

async function upload(file: File): Promise<void> {
  uploading.value = true
  progress.value = 0

  try {
    await applicationApi.uploadDocument(props.applicationId, file, (percent) => {
      progress.value = percent
    })
    toast.success(`Dokumen "${file.name}" berhasil diunggah.`)
    emit('changed')
  } catch (exception) {
    error.value = readErrorMessage(exception, 'Dokumen gagal diunggah.')
  } finally {
    uploading.value = false
    progress.value = 0
  }
}

function handleDrop(event: DragEvent): void {
  dragging.value = false
  void handleFiles(event.dataTransfer?.files ?? null)
}

async function remove(document: ApplicationDocument): Promise<void> {
  try {
    await applicationApi.removeDocument(props.applicationId, document.id)
    toast.success('Dokumen dihapus.')
    emit('changed')
  } catch (exception) {
    toast.error(readErrorMessage(exception, 'Dokumen gagal dihapus.'))
  }
}

async function download(document: ApplicationDocument): Promise<void> {
  try {
    saveBlob(await applicationApi.downloadDocument(props.applicationId, document.id), document.original_name)
  } catch (exception) {
    toast.error(readErrorMessage(exception, 'Dokumen gagal diunduh.'))
  }
}
</script>

<template>
  <section>
    <div class="mb-3 flex items-center justify-between gap-3">
      <h2 class="text-[15px] font-semibold text-gray-900">
        Dokumen Pendukung
        <span class="ml-1 text-sm font-normal text-gray-400 tabular">({{ documents.length }})</span>
      </h2>
    </div>

    <!--
      Area seret dan lepas sekaligus tombol pilih berkas. Keduanya menuju
      penanganan yang sama, sehingga pengguna bebas memilih caranya.
    -->
    <div
      v-if="editable && !isFull"
      class="rounded-xl border-2 border-dashed px-4 py-6 text-center transition-colors duration-150"
      :class="dragging ? 'border-brand-400 bg-brand-50' : 'border-gray-300 bg-gray-50/60 hover:border-gray-400'"
      @dragover.prevent="dragging = true"
      @dragleave.prevent="dragging = false"
      @drop.prevent="handleDrop"
    >
      <input ref="input" type="file" class="hidden" multiple :accept="accept" @change="handleFiles(($event.target as HTMLInputElement).files)" />

      <UploadCloud :size="26" class="mx-auto text-gray-400" aria-hidden="true" />
      <p class="mt-2.5 text-sm text-gray-600">
        Seret berkas ke sini, atau
        <button
          type="button"
          class="rounded font-medium text-brand-700 transition hover:underline"
          :disabled="uploading"
          @click="input?.click()"
        >
          pilih dari perangkat
        </button>
      </p>
      <p class="mt-1 text-xs text-gray-400">{{ hint }}</p>

      <div v-if="uploading" class="mx-auto mt-4 max-w-xs">
        <div class="h-1.5 overflow-hidden rounded-full bg-gray-200">
          <div class="h-full rounded-full bg-brand-600 transition-all duration-200" :style="{ width: `${progress}%` }" />
        </div>
        <p class="mt-1.5 text-xs text-gray-500 tabular">Mengunggah {{ progress }}%</p>
      </div>
    </div>

    <p
      v-if="isFull && editable"
      class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800"
    >
      Batas jumlah dokumen untuk revisi ini sudah tercapai. Hapus salah satu berkas bila ingin menggantinya.
    </p>

    <p v-if="error" class="mt-3 rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-xs text-red-700">
      {{ error }}
    </p>

    <ul v-if="documents.length" class="mt-4 space-y-2">
      <li
        v-for="document in documents"
        :key="document.id"
        class="group flex items-center gap-3 rounded-lg border border-gray-200 bg-white px-3.5 py-2.5 transition hover:border-gray-300 hover:shadow-card"
      >
        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-500">
          <FileText :size="17" aria-hidden="true" />
        </span>

        <div class="min-w-0 flex-1">
          <p class="truncate text-sm font-medium text-gray-800">{{ document.original_name }}</p>
          <p class="text-xs text-gray-400 tabular">
            {{ document.size_label }} · Revisi ke-{{ document.revision_no }}
          </p>
        </div>

        <div class="flex shrink-0 items-center gap-0.5">
          <IconButton label="Unduh dokumen" tone="brand" @click="download(document)">
            <Download :size="16" />
          </IconButton>
          <IconButton v-if="editable" label="Hapus dokumen" tone="danger" @click="remove(document)">
            <Trash2 :size="16" />
          </IconButton>
        </div>
      </li>
    </ul>

    <p
      v-else-if="!editable"
      class="rounded-lg border border-dashed border-gray-300 px-4 py-8 text-center text-sm text-gray-500"
    >
      Belum ada dokumen yang diunggah.
    </p>
  </section>
</template>
