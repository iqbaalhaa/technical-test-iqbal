<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'

import { readErrorMessage } from '@/services/http'
import { referenceApi, type UploadRules } from '@/services/references'
import { applicationApi } from '@/services/applications'
import { saveBlob } from '@/utils/format'
import { useToastStore } from '@/stores/toast'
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
const error = ref('')

onMounted(async () => {
  try {
    rules.value = await referenceApi.uploadRules()
  } catch {
    // Aturan gagal dimuat bukan alasan menghalangi unggahan; server tetap
    // memeriksa berkasnya.
  }
})

const accept = computed(() =>
  rules.value ? rules.value.allowed_extensions.map((ext) => `.${ext}`).join(',') : undefined,
)

const hint = computed(() => {
  if (!rules.value) {
    return 'Memuat aturan unggahan…'
  }

  const size = Math.round(rules.value.max_size_kb / 1024)

  return `Format ${rules.value.allowed_extensions.join(', ')}. Maksimal ${size} MB per berkas, ${rules.value.max_per_revision} berkas per revisi.`
})

const isFull = computed(
  () => rules.value !== null && props.documents.length >= rules.value.max_per_revision,
)

/**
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

async function handleSelect(event: Event): Promise<void> {
  const files = (event.target as HTMLInputElement).files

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
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
      <h2 class="text-sm font-semibold text-slate-900">
        Dokumen Pendukung
        <span class="ml-1 font-normal text-slate-500">({{ documents.length }})</span>
      </h2>

      <div v-if="editable">
        <input
          ref="input"
          type="file"
          class="hidden"
          multiple
          :accept="accept"
          @change="handleSelect"
        />
        <button
          type="button"
          class="rounded-lg border border-indigo-200 bg-indigo-50 px-3.5 py-2 text-sm font-medium text-indigo-700 transition hover:bg-indigo-100 disabled:opacity-50"
          :disabled="uploading || isFull"
          @click="input?.click()"
        >
          {{ uploading ? `Mengunggah ${progress}%` : 'Unggah dokumen' }}
        </button>
      </div>
    </div>

    <p v-if="editable" class="mb-3 text-xs text-slate-500">{{ hint }}</p>
    <p v-if="isFull" class="mb-3 text-xs text-orange-700">
      Batas jumlah dokumen untuk revisi ini sudah tercapai.
    </p>
    <p v-if="error" class="mb-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">
      {{ error }}
    </p>

    <div v-if="uploading" class="mb-3 h-1.5 overflow-hidden rounded-full bg-slate-200">
      <div class="h-full rounded-full bg-indigo-600 transition-all" :style="{ width: `${progress}%` }" />
    </div>

    <ul v-if="documents.length" class="divide-y divide-slate-200 rounded-lg border border-slate-200">
      <li v-for="document in documents" :key="document.id" class="flex items-center gap-3 px-4 py-3">
        <div class="min-w-0 flex-1">
          <p class="truncate text-sm text-slate-800">{{ document.original_name }}</p>
          <p class="text-xs text-slate-500">
            {{ document.size_label }} · Revisi {{ document.revision_no }}
          </p>
        </div>

        <button
          type="button"
          class="shrink-0 text-xs font-medium text-indigo-600 hover:underline"
          @click="download(document)"
        >
          Unduh
        </button>
        <button
          v-if="editable"
          type="button"
          class="shrink-0 text-xs font-medium text-rose-600 hover:underline"
          @click="remove(document)"
        >
          Hapus
        </button>
      </li>
    </ul>

    <p v-else class="rounded-lg border border-dashed border-slate-300 px-4 py-6 text-center text-sm text-slate-500">
      Belum ada dokumen yang diunggah.
    </p>
  </section>
</template>
