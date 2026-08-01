<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import AppLayout from '@/layouts/AppLayout.vue'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import DocumentUploader from '@/components/DocumentUploader.vue'
import ReviewPanel from '@/components/ReviewPanel.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { applicationApi } from '@/services/applications'
import { readErrorMessage } from '@/services/http'
import { useToastStore } from '@/stores/toast'
import { formatDateTime, saveBlob } from '@/utils/format'
import type { Application, ApplicationLog, ApplicationRevision } from '@/types'

const route = useRoute()
const router = useRouter()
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

/**
 * Panel penilaian muncul mengikuti kewenangan yang dikirim server, bukan
 * ditebak dari peran maupun status, sehingga aturannya tetap hanya ditulis
 * pada policy di backend.
 */
const showReviewPanel = computed(() => {
  const abilities = application.value?.abilities

  return Boolean(
    abilities &&
      (abilities.claim || abilities.comment || abilities.decide || abilities.force_release),
  )
})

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
    const result = await applicationApi.submit(id)
    toast.success(result.message)
    confirming.value = null
    await load()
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
  <AppLayout>
    <RouterLink :to="{ name: 'applications.index' }" class="text-sm text-slate-500 hover:text-slate-700">
      &larr; Kembali ke daftar
    </RouterLink>

    <p v-if="error" class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
      {{ error }}
    </p>

    <div v-if="loading" class="mt-4 rounded-xl border border-slate-200 bg-white px-6 py-12 text-center text-sm text-slate-500">
      Memuat…
    </div>

    <template v-else-if="application">
      <header class="mt-3 mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
          <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-semibold text-slate-900">{{ application.title }}</h1>
            <StatusBadge :status="application.status" :label="application.status_label" />
          </div>
          <p class="mt-1 font-mono text-sm text-slate-500">
            {{ application.code }} · {{ application.revision_label }}
          </p>
        </div>

        <div class="flex flex-wrap gap-2">
          <button
            type="button"
            class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
            @click="downloadPdf"
          >
            Unduh PDF
          </button>
          <RouterLink
            v-if="application.abilities?.update"
            :to="{ name: 'applications.edit', params: { id: application.id } }"
            class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
          >
            Ubah
          </RouterLink>
          <button
            v-if="application.abilities?.delete"
            type="button"
            class="rounded-lg border border-rose-300 px-3.5 py-2 text-sm font-medium text-rose-700 transition hover:bg-rose-50"
            @click="confirming = 'delete'"
          >
            Hapus
          </button>
          <button
            v-if="application.abilities?.submit"
            type="button"
            class="rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700"
            @click="confirming = 'submit'"
          >
            Kirim untuk Dinilai
          </button>
        </div>
      </header>

      <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
          <section class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="mb-4 text-sm font-semibold text-slate-900">Rincian</h2>
            <dl class="grid gap-4 sm:grid-cols-2">
              <div>
                <dt class="text-xs text-slate-500">Jenis Dokumen</dt>
                <dd class="text-sm text-slate-800">{{ application.document_type?.name ?? '—' }}</dd>
              </div>
              <div>
                <dt class="text-xs text-slate-500">Penilai</dt>
                <dd class="text-sm text-slate-800">{{ application.reviewer?.name ?? 'Belum ditugaskan' }}</dd>
              </div>
              <div>
                <dt class="text-xs text-slate-500">Dikirim</dt>
                <dd class="text-sm text-slate-800">{{ formatDateTime(application.submitted_at) }}</dd>
              </div>
              <div>
                <dt class="text-xs text-slate-500">Keputusan</dt>
                <dd class="text-sm text-slate-800">{{ formatDateTime(application.decided_at) }}</dd>
              </div>
              <div class="sm:col-span-2">
                <dt class="text-xs text-slate-500">Uraian</dt>
                <dd class="whitespace-pre-line text-sm text-slate-800">
                  {{ application.description || '—' }}
                </dd>
              </div>
            </dl>
          </section>

          <section class="rounded-xl border border-slate-200 bg-white p-6">
            <div class="mb-4 flex gap-1 border-b border-slate-200">
              <button
                type="button"
                class="border-b-2 px-3 pb-2 text-sm font-medium transition"
                :class="tab === 'timeline' ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-500 hover:text-slate-700'"
                @click="tab = 'timeline'"
              >
                Lini Masa
              </button>
              <button
                type="button"
                class="border-b-2 px-3 pb-2 text-sm font-medium transition"
                :class="tab === 'revisions' ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-500 hover:text-slate-700'"
                @click="tab = 'revisions'"
              >
                Riwayat Revisi
              </button>
            </div>

            <ol v-if="tab === 'timeline'" class="relative space-y-5 border-l border-slate-200 pl-5">
              <li v-for="entry in timeline" :key="entry.id" class="relative">
                <span class="absolute -left-[1.4rem] top-1.5 size-2.5 rounded-full bg-indigo-500 ring-4 ring-white" />
                <p class="text-sm font-medium text-slate-800">{{ entry.action_label }}</p>
                <p class="text-xs text-slate-500">
                  {{ entry.actor?.name ?? 'Sistem' }} · {{ formatDateTime(entry.created_at) }}
                </p>
                <p v-if="entry.note" class="mt-1 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
                  {{ entry.note }}
                </p>
              </li>
            </ol>

            <div v-else class="space-y-4">
              <article
                v-for="revision in revisions"
                :key="revision.revision_no"
                class="rounded-lg border p-4"
                :class="revision.is_current ? 'border-indigo-200 bg-indigo-50/40' : 'border-slate-200'"
              >
                <div class="mb-3 flex items-center justify-between">
                  <h3 class="text-sm font-semibold text-slate-900">{{ revision.label }}</h3>
                  <span v-if="revision.is_current" class="text-xs font-medium text-indigo-700">Berjalan</span>
                </div>

                <p class="text-xs font-medium text-slate-500">Dokumen ({{ revision.documents.length }})</p>
                <ul class="mt-1 mb-3 space-y-1">
                  <li v-for="document in revision.documents" :key="document.id" class="text-sm text-slate-700">
                    {{ document.original_name }}
                    <span class="text-xs text-slate-400">{{ document.size_label }}</span>
                  </li>
                  <li v-if="!revision.documents.length" class="text-sm text-slate-400">Tidak ada dokumen.</li>
                </ul>

                <p class="text-xs font-medium text-slate-500">Catatan Penilaian ({{ revision.reviews.length }})</p>
                <ul class="mt-1 space-y-2">
                  <li
                    v-for="review in revision.reviews"
                    :key="review.id"
                    class="rounded-lg bg-white px-3 py-2 text-sm ring-1 ring-slate-200"
                  >
                    <p class="text-xs font-medium text-slate-700">
                      {{ review.decision_label ?? 'Catatan' }} — {{ review.reviewer?.name }}
                    </p>
                    <p class="mt-0.5 text-slate-600">{{ review.note }}</p>
                  </li>
                  <li v-if="!revision.reviews.length" class="text-sm text-slate-400">Belum ada catatan.</li>
                </ul>
              </article>
            </div>
          </section>
        </div>

        <aside class="space-y-6">
          <ReviewPanel v-if="showReviewPanel" :application="application" @changed="load" />

          <div class="rounded-xl border border-slate-200 bg-white p-6">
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
        confirm-label="Kirim"
        :busy="working"
        @confirm="submit"
        @cancel="confirming = null"
      />

      <ConfirmDialog
        :open="confirming === 'delete'"
        title="Hapus draf permohonan?"
        description="Draf beserta seluruh dokumennya akan dihapus permanen."
        confirm-label="Hapus"
        tone="danger"
        :busy="working"
        @confirm="remove"
        @cancel="confirming = null"
      />
    </template>
  </AppLayout>
</template>
