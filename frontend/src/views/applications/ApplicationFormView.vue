<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ArrowLeft, FilePlus2, Save, SquarePen } from '@lucide/vue'

import AlertMessage from '@/components/AlertMessage.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import DocumentUploader from '@/components/DocumentUploader.vue'
import FormField from '@/components/FormField.vue'
import SelectField from '@/components/ui/SelectField.vue'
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
      const outcome = await applicationApi.update(id.value!, payload)
      application.value = outcome.data
      toast.success(outcome.message)
    } else {
      const outcome = await applicationApi.create(payload)
      toast.success(outcome.message)
      /*
       * Setelah draf terbentuk, pengguna diarahkan ke mode penyuntingan agar
       * dapat langsung mengunggah dokumen pendukungnya.
       */
      await router.replace({ name: 'applications.edit', params: { id: outcome.data.id } })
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
    :description="
      isEditing
        ? 'Perbarui isian permohonan dan lengkapi dokumen pendukungnya sebelum dikirim untuk dinilai.'
        : 'Simpan sebagai draf terlebih dahulu, lalu unggah dokumen pendukungnya.'
    "
    :breadcrumb="[
      { label: 'Permohonan', to: { name: 'applications.index' } },
      { label: isEditing ? 'Ubah' : 'Baru' },
    ]"
  >
    <template #actions>
      <RouterLink :to="{ name: 'applications.index' }">
        <BaseButton variant="secondary" size="sm">
          <template #icon><ArrowLeft :size="16" /></template>
          Kembali
        </BaseButton>
      </RouterLink>
    </template>

    <div v-if="loading" class="grid gap-6 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
      <div class="space-y-5 rounded-xl border border-gray-200/80 bg-white p-6 shadow-card">
        <div v-for="row in 3" :key="row" class="space-y-2">
          <span class="skeleton block h-3.5 w-24" />
          <span class="skeleton block h-10 w-full" />
        </div>
      </div>
      <div class="rounded-xl border border-gray-200/80 bg-white p-6 shadow-card">
        <span class="skeleton block h-4 w-40" />
        <span class="skeleton mt-4 block h-28 w-full" />
      </div>
    </div>

    <div v-else class="grid items-start gap-6 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
      <form class="overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-card" novalidate @submit.prevent="save">
        <div class="space-y-5 px-6 py-6">
          <AlertMessage v-if="message">{{ message }}</AlertMessage>

          <AlertMessage v-if="application?.status === 'revision_requested'" variant="info">
            Permohonan ini dikembalikan untuk diperbaiki. Unggah dokumen perbaikan lalu kirim ulang dari
            halaman detail.
          </AlertMessage>

          <SelectField
            id="document_type_id"
            v-model="form.document_type_id"
            label="Jenis Dokumen"
            :hide-label="false"
            :icon="null"
            :errors="errors.document_type_id"
          >
            <option value="">Pilih jenis dokumen</option>
            <option v-for="type in documentTypes" :key="type.id" :value="type.id">
              {{ type.code }} - {{ type.name }}
            </option>
          </SelectField>

          <FormField
            id="title"
            v-model="form.title"
            label="Judul Permohonan"
            placeholder="Contoh: Permohonan kelayakan operasi gudang penyimpanan"
            hint="Tuliskan singkat namun cukup jelas bagi penilai."
            required
            :errors="errors.title"
          />

          <div>
            <label for="description" class="mb-1.5 block text-sm font-medium text-gray-700">Uraian</label>
            <textarea
              id="description"
              v-model="form.description"
              rows="6"
              class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm leading-relaxed text-gray-900 shadow-card transition placeholder:text-gray-400 hover:border-gray-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-100 focus:outline-none"
              placeholder="Jelaskan maksud permohonan, lokasi, dan hal lain yang perlu diketahui penilai"
            />
            <p v-for="text in errors.description" :key="text" class="mt-1.5 text-xs text-red-600">{{ text }}</p>
          </div>
        </div>

        <footer class="flex items-center justify-between gap-3 border-t border-gray-100 bg-gray-50/60 px-6 py-4">
          <p class="hidden text-xs text-gray-500 sm:block">
            Permohonan disimpan sebagai draf dan belum dikirim untuk dinilai.
          </p>
          <div class="ml-auto flex gap-2.5">
            <RouterLink :to="{ name: 'applications.index' }">
              <BaseButton variant="ghost">Batal</BaseButton>
            </RouterLink>
            <BaseButton type="submit" variant="primary" :loading="saving">
              <template #icon><component :is="isEditing ? Save : FilePlus2" :size="16" /></template>
              {{ isEditing ? 'Simpan Perubahan' : 'Simpan sebagai Draf' }}
            </BaseButton>
          </div>
        </footer>
      </form>

      <aside class="rounded-xl border border-gray-200/80 bg-white p-6 shadow-card">
        <DocumentUploader
          v-if="application"
          :application-id="application.id"
          :documents="application.documents ?? []"
          :editable="application.abilities?.manage_documents ?? false"
          @changed="refresh"
        />

        <div v-else class="text-center">
          <span class="mx-auto flex size-11 items-center justify-center rounded-xl bg-gray-100 text-gray-400">
            <SquarePen :size="21" aria-hidden="true" />
          </span>
          <p class="mt-3.5 text-[15px] font-semibold text-gray-900">Dokumen Pendukung</p>
          <p class="mt-1.5 text-sm leading-relaxed text-gray-500">
            Simpan permohonan sebagai draf terlebih dahulu. Kolom unggah dokumen akan terbuka setelahnya.
          </p>
        </div>
      </aside>
    </div>
  </AppLayout>
</template>
