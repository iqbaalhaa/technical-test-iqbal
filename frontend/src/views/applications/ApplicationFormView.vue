<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import AlertMessage from '@/components/AlertMessage.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import DocumentUploader from '@/components/DocumentUploader.vue'
import FormField from '@/components/FormField.vue'
import { applicationApi } from '@/services/applications'
import { readErrorMessage, readValidationErrors } from '@/services/http'
import { referenceApi } from '@/services/references'
import { useToastStore } from '@/stores/toast'
import type { Application, DocumentType } from '@/types'

const route = useRoute()
const router = useRouter()
const toast = useToastStore()

const id = computed(() => (route.params.id ? Number(route.params.id) : null))
const isEditing = computed(() => id.value !== null)

const application = ref<Application | null>(null)
const documentTypes = ref<DocumentType[]>([])
const form = reactive({ document_type_id: '' as string | number, title: '', description: '' })
const errors = ref<Record<string, string[]>>({})
const message = ref('')
const loading = ref(true)
const saving = ref(false)

onMounted(async () => {
  documentTypes.value = await referenceApi.documentTypes().catch(() => [])

  if (isEditing.value) {
    try {
      const found = await applicationApi.find(id.value!)
      application.value = found
      form.document_type_id = found.document_type?.id ?? ''
      form.title = found.title
      form.description = found.description ?? ''
    } catch (exception) {
      message.value = readErrorMessage(exception, 'Permohonan gagal dimuat.')
    }
  }

  loading.value = false
})

async function refresh(): Promise<void> {
  if (id.value !== null) {
    application.value = await applicationApi.find(id.value)
  }
}

async function save(): Promise<void> {
  saving.value = true
  errors.value = {}
  message.value = ''

  const payload = {
    document_type_id: Number(form.document_type_id) || null,
    title: form.title,
    description: form.description,
  }

  try {
    if (isEditing.value) {
      const result = await applicationApi.update(id.value!, payload)
      application.value = result.data
      toast.success(result.message)
    } else {
      const result = await applicationApi.create(payload)
      toast.success(result.message)
      // Setelah draf terbentuk, pengguna diarahkan ke mode penyuntingan
      // supaya dapat langsung mengunggah dokumen pendukungnya.
      await router.replace({ name: 'applications.edit', params: { id: result.data.id } })
    }
  } catch (exception) {
    errors.value = readValidationErrors(exception)
    message.value = readErrorMessage(exception, 'Permohonan gagal disimpan.')
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <AppLayout
    :title="isEditing ? 'Ubah Permohonan' : 'Permohonan Baru'"
    :description="application?.code ?? 'Susun permohonan sebagai draf, lalu lengkapi dokumennya.'"
  >
    <template #actions>
      <RouterLink
        :to="{ name: 'applications.index' }"
        class="mr-1 rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
      >
        Kembali
      </RouterLink>
    </template>

    <div v-if="loading" class="rounded-xl border border-slate-200 bg-white px-6 py-12 text-center text-sm text-slate-500">
      Memuat…
    </div>

    <div v-else class="grid gap-6 lg:grid-cols-3">
      <form class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 lg:col-span-2" novalidate @submit.prevent="save">
        <AlertMessage v-if="message">{{ message }}</AlertMessage>

        <AlertMessage
          v-if="application && application.status === 'revision_requested'"
          variant="info"
        >
          Permohonan ini dikembalikan untuk diperbaiki. Unggah dokumen perbaikan lalu kirim ulang.
        </AlertMessage>

        <div>
          <label for="document_type_id" class="mb-1.5 block text-sm font-medium text-slate-700">
            Jenis Dokumen <span class="text-rose-600">*</span>
          </label>
          <select
            id="document_type_id"
            v-model="form.document_type_id"
            class="w-full rounded-lg border px-3.5 py-2.5 text-sm outline-none transition focus:ring-2"
            :class="
              errors.document_type_id
                ? 'border-rose-400 bg-rose-50 focus:border-rose-500 focus:ring-rose-200'
                : 'border-slate-300 bg-white focus:border-indigo-500 focus:ring-indigo-200'
            "
          >
            <option value="">Pilih jenis dokumen</option>
            <option v-for="type in documentTypes" :key="type.id" :value="type.id">
              {{ type.code }} — {{ type.name }}
            </option>
          </select>
          <p v-for="text in errors.document_type_id" :key="text" class="mt-1.5 text-xs text-rose-600">
            {{ text }}
          </p>
        </div>

        <FormField
          id="title"
          v-model="form.title"
          label="Judul Permohonan"
          placeholder="Contoh: Permohonan kelayakan operasi gudang"
          required
          :errors="errors.title"
        />

        <div>
          <label for="description" class="mb-1.5 block text-sm font-medium text-slate-700">Uraian</label>
          <textarea
            id="description"
            v-model="form.description"
            rows="5"
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
            placeholder="Jelaskan singkat maksud permohonan ini"
          />
          <p v-for="text in errors.description" :key="text" class="mt-1.5 text-xs text-rose-600">{{ text }}</p>
        </div>

        <div class="flex justify-end gap-2">
          <RouterLink
            :to="{ name: 'applications.index' }"
            class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
          >
            Batal
          </RouterLink>
          <button
            type="submit"
            class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:opacity-60"
            :disabled="saving"
          >
            {{ saving ? 'Menyimpan…' : isEditing ? 'Simpan Perubahan' : 'Simpan sebagai Draf' }}
          </button>
        </div>
      </form>

      <aside class="rounded-xl border border-slate-200 bg-white p-6">
        <DocumentUploader
          v-if="application"
          :application-id="application.id"
          :documents="application.documents ?? []"
          :editable="application.abilities?.manage_documents ?? false"
          @changed="refresh"
        />

        <div v-else class="text-center">
          <p class="text-sm font-medium text-slate-700">Dokumen Pendukung</p>
          <p class="mt-2 text-sm text-slate-500">
            Simpan permohonan sebagai draf terlebih dahulu, lalu unggah dokumennya di sini.
          </p>
        </div>
      </aside>
    </div>
  </AppLayout>
</template>
