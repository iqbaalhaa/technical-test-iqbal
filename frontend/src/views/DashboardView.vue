<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'

import AppLayout from '@/layouts/AppLayout.vue'
import BreakdownChart from '@/components/charts/BreakdownChart.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import TrendChart from '@/components/charts/TrendChart.vue'
import { dashboardApi, type DashboardSummary } from '@/services/dashboard'
import { readErrorMessage } from '@/services/http'
import { useAuthStore } from '@/stores/auth'
import { formatDate, formatNumber } from '@/utils/format'
import type { ApplicationStatus } from '@/types'

const auth = useAuthStore()
const summary = ref<DashboardSummary | null>(null)
const loading = ref(true)
const error = ref('')

const headings: Record<string, { title: string; description: string }> = {
  pemohon: {
    title: 'Dashboard Pemohon',
    description: 'Ajukan permohonan dokumen kelayakan dan pantau perkembangan penilaiannya.',
  },
  penilai: {
    title: 'Dashboard Penilai',
    description: 'Ambil permohonan dari antrean, berikan catatan, lalu tentukan keputusan.',
  },
  admin: {
    title: 'Dashboard Administrator',
    description: 'Pantau kondisi sistem secara menyeluruh dan kelola data acuannya.',
  },
}

/**
 * Grafik tambahan yang hanya bermakna bagi peran tertentu: rekapitulasi
 * keputusan bagi penilai, sebaran peran pengguna bagi administrator.
 */
const secondaryBreakdown = computed(() => {
  if (summary.value?.my_decision_breakdown?.length) {
    return {
      title: 'Rekapitulasi Keputusan Saya',
      rows: summary.value.my_decision_breakdown.map((row) => ({ label: row.label, total: row.total })),
    }
  }

  if (summary.value?.users_by_role?.length) {
    return {
      title: 'Jumlah Pengguna per Peran',
      rows: summary.value.users_by_role.map((row) => ({ label: row.label, total: row.total })),
    }
  }

  return null
})

onMounted(async () => {
  try {
    summary.value = await dashboardApi.summary()
  } catch (exception) {
    error.value = readErrorMessage(exception, 'Ringkasan gagal dimuat.')
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <AppLayout>
    <header class="mb-8">
      <h1 class="text-2xl font-semibold text-slate-900">
        {{ headings[auth.role ?? '']?.title ?? 'Dashboard' }}
      </h1>
      <p class="mt-1 text-sm text-slate-600">{{ headings[auth.role ?? '']?.description }}</p>
    </header>

    <p v-if="error" class="mb-6 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
      {{ error }}
    </p>

    <div v-if="loading" class="rounded-xl border border-slate-200 bg-white px-6 py-12 text-center text-sm text-slate-500">
      Memuat ringkasan…
    </div>

    <template v-else-if="summary">
      <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <article
          v-for="card in summary.cards"
          :key="card.key"
          class="rounded-xl border border-slate-200 bg-white p-5"
        >
          <p class="text-xs text-slate-500">{{ card.label }}</p>
          <p class="mt-1 text-2xl font-semibold text-slate-900">{{ formatNumber(card.total) }}</p>
        </article>
      </div>

      <div class="mb-6 grid gap-6 lg:grid-cols-5">
        <section class="rounded-xl border border-slate-200 bg-white p-6 lg:col-span-3">
          <TrendChart
            title="Tren Permohonan"
            description="Jumlah permohonan yang dibuat setiap bulan selama satu tahun terakhir."
            :labels="summary.monthly_trend.map((row) => row.label)"
            :values="summary.monthly_trend.map((row) => row.total)"
          />
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-6 lg:col-span-2">
          <BreakdownChart
            title="Sebaran Status"
            description="Posisi seluruh permohonan pada tiap tahap proses."
            :rows="summary.status_breakdown.map((row) => ({ label: row.label, total: row.total }))"
          />
        </section>
      </div>

      <div v-if="secondaryBreakdown" class="mb-6 rounded-xl border border-slate-200 bg-white p-6">
        <BreakdownChart :title="secondaryBreakdown.title" :rows="secondaryBreakdown.rows" />
      </div>

      <div class="grid gap-6 lg:grid-cols-3">
        <section class="rounded-xl border border-slate-200 bg-white p-6 lg:col-span-2">
          <h2 class="mb-4 text-sm font-semibold text-slate-900">Permohonan Terbaru</h2>

          <ul v-if="summary.recent.length" class="divide-y divide-slate-100">
            <li v-for="item in summary.recent" :key="item.id" class="flex items-center gap-3 py-3">
              <div class="min-w-0 flex-1">
                <RouterLink
                  :to="{ name: 'applications.detail', params: { id: item.id } }"
                  class="truncate text-sm font-medium text-slate-900 hover:text-indigo-600"
                >
                  {{ item.title }}
                </RouterLink>
                <p class="font-mono text-xs text-slate-500">{{ item.code }}</p>
              </div>
              <StatusBadge :status="item.status as ApplicationStatus" :label="item.status_label" />
              <span class="hidden shrink-0 text-xs text-slate-400 sm:inline">
                {{ formatDate(item.created_at) }}
              </span>
            </li>
          </ul>

          <p v-else class="py-8 text-center text-sm text-slate-500">Belum ada permohonan.</p>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-6">
          <h2 class="mb-4 text-sm font-semibold text-slate-900">Rincian Status</h2>

          <ul class="space-y-2.5">
            <li
              v-for="row in summary.status_breakdown"
              :key="row.status"
              class="flex items-center justify-between gap-3"
            >
              <StatusBadge :status="row.status as ApplicationStatus" :label="row.label" />
              <span class="text-sm font-medium text-slate-700">{{ formatNumber(row.total) }}</span>
            </li>
          </ul>
        </section>
      </div>
    </template>
  </AppLayout>
</template>
