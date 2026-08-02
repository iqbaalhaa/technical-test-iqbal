<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  ArrowLeft,
  FileDown,
  FileStack,
  History,
  Send,
  SquarePen,
  Trash2,
} from '@lucide/vue'

import AlertMessage from '@/components/AlertMessage.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import DocumentUploader from '@/components/DocumentUploader.vue'
import ReviewPanel from '@/components/ReviewPanel.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import { applicationApi } from '@/services/applications'
import { readErrorMessage } from '@/services/http'
import { useNavigationStore } from '@/stores/navigation'
import { useToastStore } from '@/stores/toast'
import { formatDateTime, saveBlob } from '@/utils/format'
import type { Application, ApplicationLog, ApplicationRevision } from '@/types'

const route = useRoute()
const router = useRouter()
const navigation = useNavigationStore()
const toast = useToastStore()

const id = Number(route.params.id)
const application = ref<Application | null>(null)
const timeline = ref<ApplicationLog[]>([])
const revisions = ref<ApplicationRevision[]>([])
const loading = ref(true)
const error = ref('')
const tab = ref<'timeline' | 'revisions'>('timeline')

const confirming = ref<'submit' | 'delete' | null>(null)
const working = ref(false)

const currentDocuments = computed(
  () => application.value?.documents?.filter((d) => d.revision_no === application.value?.current_revision) ?? [],
)

/*
 * Panel penilaian muncul mengikuti kewenangan yang dikirim server, bukan
 * ditebak dari peran maupun status, sehingga aturannya tetap hanya ditulis
 * pada policy di backend.
 */
const showReviewPanel = computed(() => {
  const abilities = application.value?.abilities

  return Boolean(
    abilities && (abilities.claim || abilities.comment || abilities.decide || abilities.force_release),
  )
})

const facts = computed(() => [
  { label: 'Jenis Dokumen', value: application.value?.document_type?.name ?? '-' },
  { label: 'Penilai', value: application.value?.reviewer?.name ?? 'Belum ditugaskan' },
  { label: 'Pemohon', value: application.value?.applicant?.name ?? '-' },
  { label: 'Instansi', value: application.value?.applicant?.institution ?? '-' },
  { label: 'Dikirim', value: formatDateTime(application.value?.submitted_at) },
  { label: 'Keputusan', value: formatDateTime(application.value?.decided_at) },
])

onMounted(load)

async function load(): Promise<void> {
  loading.value = true
  error.value = ''

  try {
    const [detail, logs, groups] = await Promise.all([
      applicationApi.find(id),
      applicationApi.timeline(id),
      applicationApi.revisions(id),
    ])

    application.value = detail
    timeline.value = logs
    revisions.value = groups
  } catch (exception) {
    error.value = readErrorMessage(exception, 'Permohonan gagal dimuat.')
  } finally {
    loading.value = false
  }
}

async function submit(): Promise<void> {
  working.value = true

  try {
    const outcome = await applicationApi.submit(id)
    toast.success(outcome.message)
    confirming.value = null
    await load()

    // Berkas berpindah dari meja pemohon ke antrean penilai.
    void navigation.refresh()
  } catch (exception) {
    toast.error(readErrorMessage(exception, 'Permohonan gagal dikirim.'))
    confirming.value = null
  } finally {
    working.value = false
  }
}

async function remove(): Promise<void> {
  working.value = true

  try {
    await applicationApi.remove(id)
    toast.success('Draf permohonan dihapus.')
    await router.push({ name: 'applications.index' })
  } catch (exception) {
    toast.error(readErrorMessage(exception, 'Draf gagal dihapus.'))
    confirming.value = null
  } finally {
    working.value = false
  }
}

async function downloadPdf(): Promise<void> {
  try {
    saveBlob(await applicationApi.downloadPdf(id), `permohonan-${application.value?.code}.pdf`)
  } catch (exception) {
    toast.error(readErrorMessage(exception, 'Berkas PDF gagal diunduh.'))
  }
}
</script>

<template>
  <AppLayout
    :title="application?.title ?? 'Detail Permohonan'"
    :breadcrumb="[
      { label: 'Permohonan', to: { name: 'applications.index' } },
      { label: application?.code ?? 'Detail' },
    ]"
  >
    <template #actions>
      <RouterLink :to="{ name: 'applications.index' }">
        <BaseButton variant="secondary" size="sm">
          <template #icon><ArrowLeft :size="16" /></template>
          <span class="hidden sm:inline">Kembali</span>
        </BaseButton>
      </RouterLink>
    </template>

    <AlertMessage v-if="error" class="mb-5">{{ error }}</AlertMessage>

    <div v-if="loading" class="grid gap-6 lg:grid-cols-[minmax(0,1.7fr)_minmax(0,1fr)]">
      <div class="space-y-6">
        <div class="rounded-xl border border-gray-200/80 bg-white p-6 shadow-card">
          <span class="skeleton block h-4 w-28" />
          <div class="mt-5 grid gap-4 sm:grid-cols-2">
            <div v-for="row in 6" :key="row" class="space-y-2">
              <span class="skeleton block h-3 w-20" />
              <span class="skeleton block h-4 w-32" />
            </div>
          </div>
        </div>
        <div class="rounded-xl border border-gray-200/80 bg-white p-6 shadow-card">
          <span class="skeleton block h-4 w-24" />
          <div class="mt-5 space-y-4">
            <span v-for="row in 4" :key="row" class="skeleton block h-12 w-full" />
          </div>
        </div>
      </div>
      <div class="rounded-xl border border-gray-200/80 bg-white p-6 shadow-card">
        <span class="skeleton block h-4 w-36" />
        <span class="skeleton mt-4 block h-32 w-full" />
      </div>
    </div>

    <template v-else-if="application">
      <!-- Ringkasan status dan aksi utama permohonan -->
      <div
        class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-gray-200/80 bg-white px-5 py-4 shadow-card"
      >
        <div class="flex flex-wrap items-center gap-3">
          <StatusBadge :status="application.status" :label="application.status_label" size="md" />
          <span class="font-mono text-sm text-gray-500">{{ application.code }}</span>
          <span
            v-if="application.current_revision > 0"
            class="rounded-md bg-orange-50 px-2 py-0.5 text-xs font-medium text-orange-700"
          >
            {{ application.revision_label }}
          </span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <BaseButton variant="secondary" size="sm" @click="downloadPdf">
            <template #icon><FileDown :size="16" /></template>
            Unduh PDF
          </BaseButton>
          <RouterLink
            v-if="application.abilities?.update"
            :to="{ name: 'applications.edit', params: { id: application.id } }"
          >
            <BaseButton variant="secondary" size="sm">
              <template #icon><SquarePen :size="16" /></template>
              Ubah
            </BaseButton>
          </RouterLink>
          <BaseButton
            v-if="application.abilities?.delete"
            variant="danger"
            size="sm"
            @click="confirming = 'delete'"
          >
            <template #icon><Trash2 :size="16" /></template>
            Hapus
          </BaseButton>
          <BaseButton
            v-if="application.abilities?.submit"
            variant="primary"
            size="sm"
            @click="confirming = 'submit'"
          >
            <template #icon><Send :size="16" /></template>
            Kirim untuk Dinilai
          </BaseButton>
        </div>
      </div>

      <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1.7fr)_minmax(0,1fr)]">
        <div class="space-y-6">
          <section class="rounded-xl border border-gray-200/80 bg-white px-6 py-5 shadow-card">
            <h2 class="text-[15px] font-semibold text-gray-900">Rincian Permohonan</h2>

            <dl class="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2">
              <div v-for="fact in facts" :key="fact.label">
                <dt class="text-xs text-gray-500">{{ fact.label }}</dt>
                <dd class="mt-0.5 text-sm text-gray-800">{{ fact.value }}</dd>
              </div>
            </dl>

            <div v-if="application.description" class="mt-5 border-t border-gray-100 pt-4">
              <dt class="text-xs text-gray-500">Uraian</dt>
              <dd class="mt-1 text-sm leading-relaxed whitespace-pre-line text-gray-700">
                {{ application.description }}
              </dd>
            </div>
          </section>

          <section class="overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-card">
            <div class="flex gap-1 border-b border-gray-200 px-5" role="tablist">
              <button
                type="button"
                role="tab"
                :aria-selected="tab === 'timeline'"
                class="-mb-px inline-flex items-center gap-2 border-b-2 px-3 py-3.5 text-sm font-medium transition-colors duration-150"
                :class="
                  tab === 'timeline'
                    ? 'border-brand-600 text-brand-700'
                    : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-800'
                "
                @click="tab = 'timeline'"
              >
                <History :size="16" aria-hidden="true" />
                Lini Masa
              </button>
              <button
                type="button"
                role="tab"
                :aria-selected="tab === 'revisions'"
                class="-mb-px inline-flex items-center gap-2 border-b-2 px-3 py-3.5 text-sm font-medium transition-colors duration-150"
                :class="
                  tab === 'revisions'
                    ? 'border-brand-600 text-brand-700'
                    : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-800'
                "
                @click="tab = 'revisions'"
              >
                <FileStack :size="16" aria-hidden="true" />
                Riwayat Revisi
              </button>
            </div>

            <div class="px-6 py-5">
              <ol v-if="tab === 'timeline'" class="relative space-y-5 border-l border-gray-200 pl-6">
                <li v-for="entry in timeline" :key="entry.id" class="relative">
                  <span
                    class="absolute top-1.5 left-[-1.6rem] size-2.5 rounded-full bg-brand-500 ring-4 ring-white"
                    aria-hidden="true"
                  />
                  <p class="text-sm font-medium text-gray-900">{{ entry.action_label }}</p>
                  <p class="mt-0.5 text-xs text-gray-500">
                    {{ entry.actor?.name ?? 'Sistem' }} · {{ formatDateTime(entry.created_at) }}
                  </p>
                  <p
                    v-if="entry.note"
                    class="mt-2 rounded-lg border border-gray-100 bg-gray-50 px-3 py-2 text-xs leading-relaxed text-gray-600"
                  >
                    {{ entry.note }}
                  </p>
                </li>
              </ol>

              <div v-else class="space-y-4">
                <article
                  v-for="revision in revisions"
                  :key="revision.revision_no"
                  class="rounded-lg border px-4 py-4"
                  :class="revision.is_current ? 'border-brand-200 bg-brand-50/40' : 'border-gray-200'"
                >
                  <div class="mb-3 flex items-center justify-between gap-3">
                    <h3 class="text-sm font-semibold text-gray-900">{{ revision.label }}</h3>
                    <span
                      v-if="revision.is_current"
                      class="rounded-full bg-brand-600 px-2 py-0.5 text-[11px] font-medium text-white"
                    >
                      Berjalan
                    </span>
                  </div>

                  <p class="text-xs font-medium text-gray-500">Dokumen ({{ revision.documents.length }})</p>
                  <ul class="mt-1.5 mb-4 space-y-1">
                    <li
                      v-for="document in revision.documents"
                      :key="document.id"
                      class="flex items-baseline gap-2 text-sm text-gray-700"
                    >
                      <span class="truncate">{{ document.original_name }}</span>
                      <span class="shrink-0 text-xs text-gray-400 tabular">{{ document.size_label }}</span>
                    </li>
                    <li v-if="!revision.documents.length" class="text-sm text-gray-400">Tidak ada dokumen.</li>
                  </ul>

                  <p class="text-xs font-medium text-gray-500">Catatan Penilaian ({{ revision.reviews.length }})</p>
                  <ul class="mt-1.5 space-y-2">
                    <li
                      v-for="review in revision.reviews"
                      :key="review.id"
                      class="rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm"
                    >
                      <p class="text-xs font-medium text-gray-700">
                        {{ review.decision_label ?? 'Catatan' }} · {{ review.reviewer?.name }}
                      </p>
                      <p class="mt-1 leading-relaxed text-gray-600">{{ review.note }}</p>
                    </li>
                    <li v-if="!revision.reviews.length" class="text-sm text-gray-400">Belum ada catatan.</li>
                  </ul>
                </article>
              </div>
            </div>
          </section>
        </div>

        <aside class="space-y-6">
          <ReviewPanel v-if="showReviewPanel" :application="application" @changed="load" />

          <div class="rounded-xl border border-gray-200/80 bg-white px-5 py-5 shadow-card">
            <DocumentUploader
              :application-id="application.id"
              :documents="currentDocuments"
              :editable="application.abilities?.manage_documents ?? false"
              @changed="load"
            />
          </div>
        </aside>
      </div>

      <ConfirmDialog
        :open="confirming === 'submit'"
        title="Kirim permohonan untuk dinilai?"
        description="Setelah dikirim, permohonan tidak dapat diubah sampai penilai memberikan keputusan."
        confirm-label="Kirim Sekarang"
        :busy="working"
        @confirm="submit"
        @cancel="confirming = null"
      />

      <ConfirmDialog
        :open="confirming === 'delete'"
        title="Hapus draf permohonan?"
        description="Draf beserta seluruh dokumen yang sudah diunggah akan dihapus permanen."
        confirm-label="Hapus Draf"
        tone="danger"
        :busy="working"
        @confirm="remove"
        @cancel="confirming = null"
      />
    </template>
  </AppLayout>
</template>
