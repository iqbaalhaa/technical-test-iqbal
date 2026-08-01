<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'

import AppLayout from '@/layouts/AppLayout.vue'
import EmptyState from '@/components/EmptyState.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { applicationApi } from '@/services/applications'
import { readErrorMessage } from '@/services/http'
import { reviewApi } from '@/services/reviews'
import { useToastStore } from '@/stores/toast'
import { formatDate } from '@/utils/format'
import type { Application, Paginated } from '@/types'

const toast = useToastStore()

const tab = ref<'open' | 'mine'>('open')
const page = ref(1)
const result = ref<Paginated<Application> | null>(null)
const loading = ref(true)
const error = ref('')
const claiming = ref<number | null>(null)

const tabs = [
  { key: 'open' as const, label: 'Antrean Tersedia', hint: 'Belum dipegang penilai mana pun' },
  { key: 'mine' as const, label: 'Berkas Saya', hint: 'Sedang atau pernah Anda tangani' },
]

onMounted(load)

watch(tab, () => {
  page.value = 1
  void load()
})

async function load(): Promise<void> {
  loading.value = true
  error.value = ''

  try {
    result.value = await applicationApi.list({ queue: tab.value, page: page.value })
  } catch (exception) {
    error.value = readErrorMessage(exception, 'Antrean gagal dimuat.')
  } finally {
    loading.value = false
  }
}

async function claim(application: Application): Promise<void> {
  claiming.value = application.id

  try {
    const result = await reviewApi.claim(application.id)
    toast.success(result.message)
    await load()
  } catch (exception) {
    // Penilai lain mungkin lebih dulu mengambilnya; daftar dimuat ulang agar
    // keadaannya kembali sesuai kenyataan.
    toast.error(readErrorMessage(exception, 'Permohonan gagal diambil.'))
    await load()
  } finally {
    claiming.value = null
  }
}

function goToPage(next: number): void {
  page.value = next
  void load()
}
</script>

<template>
  <AppLayout>
    <header class="mb-6">
      <h1 class="text-2xl font-semibold text-slate-900">Antrean Penilaian</h1>
      <p class="mt-1 text-sm text-slate-600">
        Ambil permohonan dari antrean bersama. Berkas yang sudah Anda ambil terkunci bagi penilai lain.
      </p>
    </header>

    <div class="mb-4 flex gap-1 border-b border-slate-200">
      <button
        v-for="item in tabs"
        :key="item.key"
        type="button"
        class="border-b-2 px-4 pb-2.5 text-sm font-medium transition"
        :class="tab === item.key ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-500 hover:text-slate-700'"
        @click="tab = item.key"
      >
        {{ item.label }}
        <span class="block text-xs font-normal text-slate-400">{{ item.hint }}</span>
      </button>
    </div>

    <p v-if="error" class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
      {{ error }}
    </p>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
      <div v-if="loading" class="px-6 py-12 text-center text-sm text-slate-500">Memuat data…</div>

      <EmptyState
        v-else-if="!result?.data.length"
        :title="tab === 'open' ? 'Antrean kosong' : 'Belum ada berkas yang Anda tangani'"
        :description="
          tab === 'open'
            ? 'Seluruh permohonan yang masuk sudah dipegang penilai.'
            : 'Ambil permohonan dari antrean tersedia untuk mulai menilai.'
        "
      />

      <template v-else>
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
              <tr>
                <th class="px-4 py-3 font-medium">Nomor</th>
                <th class="px-4 py-3 font-medium">Judul</th>
                <th class="px-4 py-3 font-medium">Pemohon</th>
                <th class="px-4 py-3 font-medium">Status</th>
                <th class="px-4 py-3 font-medium">Dikirim</th>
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
                <td class="px-4 py-3 text-slate-600">
                  {{ application.applicant?.name }}
                  <span v-if="application.applicant?.institution" class="block text-xs text-slate-400">
                    {{ application.applicant.institution }}
                  </span>
                </td>
                <td class="px-4 py-3">
                  <StatusBadge :status="application.status" :label="application.status_label" />
                </td>
                <td class="px-4 py-3 text-slate-500">{{ formatDate(application.submitted_at) }}</td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                  <button
                    v-if="application.abilities?.claim"
                    type="button"
                    class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-indigo-700 disabled:opacity-60"
                    :disabled="claiming === application.id"
                    @click="claim(application)"
                  >
                    {{ claiming === application.id ? 'Mengambil…' : 'Ambil' }}
                  </button>
                  <RouterLink
                    :to="{ name: 'applications.detail', params: { id: application.id } }"
                    class="ml-3 text-xs font-medium text-indigo-600 hover:underline"
                  >
                    Nilai
                  </RouterLink>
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
