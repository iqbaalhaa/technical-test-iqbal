<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { ClipboardCheck, Eye, HandGrab, Inbox, ListTodo } from '@lucide/vue'

import AlertMessage from '@/components/AlertMessage.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import DataPanel from '@/components/ui/DataPanel.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import IconButton from '@/components/ui/IconButton.vue'
import PaginationBar from '@/components/ui/PaginationBar.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import TableSkeleton from '@/components/ui/TableSkeleton.vue'
import { applicationApi } from '@/services/applications'
import { readErrorMessage } from '@/services/http'
import { reviewApi } from '@/services/reviews'
import { useNavigationStore } from '@/stores/navigation'
import { useToastStore } from '@/stores/toast'
import { formatDate } from '@/utils/format'
import type { Application, Paginated } from '@/types'

const navigation = useNavigationStore()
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

const isEmptyQueue = computed(() => tab.value === 'open')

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
    const outcome = await reviewApi.claim(application.id)
    toast.success(outcome.message)
    await load()
  } catch (exception) {
    /*
     * Penilai lain mungkin lebih dulu mengambilnya. Daftar dimuat ulang agar
     * tampilannya kembali sesuai keadaan sebenarnya, bukan menyisakan tombol
     * yang sudah tidak berlaku.
     */
    toast.error(readErrorMessage(exception, 'Permohonan gagal diambil.'))
    await load()
  } finally {
    claiming.value = null

    // Berhasil atau gagal, keadaan antrean sudah bergeser: entah berkasnya
    // kini di meja penilai ini, entah lebih dulu diambil penilai lain.
    void navigation.refresh()
  }
}
</script>

<template>
  <AppLayout
    title="Antrean Penilaian"
    description="Ambil permohonan dari antrean bersama. Berkas yang Anda ambil terkunci bagi penilai lain sampai keputusan ditetapkan."
    :breadcrumb="[{ label: 'Penilaian' }, { label: 'Antrean' }]"
  >
    <AlertMessage v-if="error" class="mb-5">{{ error }}</AlertMessage>

    <!-- Tab dipakai karena keduanya adalah daftar yang sama dengan penyaring berbeda. -->
    <div class="mb-5 flex gap-1 border-b border-gray-200" role="tablist">
      <button
        v-for="item in tabs"
        :key="item.key"
        type="button"
        role="tab"
        :aria-selected="tab === item.key"
        class="group relative -mb-px border-b-2 px-4 pt-1 pb-3 text-left transition-colors duration-150"
        :class="
          tab === item.key
            ? 'border-brand-600 text-brand-700'
            : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-800'
        "
        @click="tab = item.key"
      >
        <span class="block text-sm font-medium">{{ item.label }}</span>
        <span class="mt-0.5 block text-xs text-gray-400">{{ item.hint }}</span>
      </button>
    </div>

    <DataPanel flush>
      <TableSkeleton v-if="loading" :columns="6" />

      <EmptyState
        v-else-if="!result?.data.length"
        :icon="isEmptyQueue ? Inbox : ListTodo"
        :title="isEmptyQueue ? 'Antrean kosong' : 'Belum ada berkas yang Anda tangani'"
        :description="
          isEmptyQueue
            ? 'Seluruh permohonan yang masuk sudah dipegang penilai lain. Berkas baru akan muncul di sini begitu dikirim pemohon.'
            : 'Ambil permohonan dari tab Antrean Tersedia untuk mulai menilai.'
        "
      >
        <BaseButton v-if="!isEmptyQueue" variant="primary" size="sm" @click="tab = 'open'">
          <template #icon><Inbox :size="16" /></template>
          Lihat antrean tersedia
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
              <th scope="col" class="px-5 py-3">Nomor</th>
              <th scope="col" class="px-5 py-3">Permohonan</th>
              <th scope="col" class="px-5 py-3">Pemohon</th>
              <th scope="col" class="px-5 py-3">Status</th>
              <th scope="col" class="px-5 py-3">Dikirim</th>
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
              <td class="max-w-44 px-5 py-3.5">
                <p class="truncate text-gray-700">{{ application.applicant?.name }}</p>
                <p v-if="application.applicant?.institution" class="truncate text-xs text-gray-400">
                  {{ application.applicant.institution }}
                </p>
              </td>
              <td class="px-5 py-3.5">
                <StatusBadge :status="application.status" :label="application.status_label" />
              </td>
              <td class="px-5 py-3.5 whitespace-nowrap text-gray-500 tabular">
                {{ formatDate(application.submitted_at) }}
              </td>
              <td class="px-5 py-3.5">
                <div class="flex items-center justify-end gap-1.5">
                  <BaseButton
                    v-if="application.abilities?.claim"
                    variant="primary"
                    size="sm"
                    :loading="claiming === application.id"
                    @click="claim(application)"
                  >
                    <template #icon><HandGrab :size="15" /></template>
                    Ambil
                  </BaseButton>

                  <RouterLink :to="{ name: 'applications.detail', params: { id: application.id } }">
                    <IconButton :label="application.abilities?.decide ? 'Nilai berkas' : 'Lihat detail'" tone="brand">
                      <component :is="application.abilities?.decide ? ClipboardCheck : Eye" :size="16" />
                    </IconButton>
                  </RouterLink>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <template v-if="result?.data.length && !loading" #footer>
        <PaginationBar :meta="result.meta" @change="(next) => ((page = next), load())" />
      </template>
    </DataPanel>
  </AppLayout>
</template>
