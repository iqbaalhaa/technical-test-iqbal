<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import {
  BadgeCheck,
  CircleDashed,
  CirclePlus,
  CircleX,
  ClipboardCheck,
  Clock,
  FilePenLine,
  FileStack,
  FileText,
  Gauge,
  Inbox,
  ListTodo,
  ScanEye,
  Tags,
  TriangleAlert,
  UserCheck,
  Users,
  type LucideIcon,
} from '@lucide/vue'

import AlertMessage from '@/components/AlertMessage.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BreakdownChart, { type BreakdownRow } from '@/components/charts/BreakdownChart.vue'
import CardSkeleton from '@/components/ui/CardSkeleton.vue'
import DataPanel from '@/components/ui/DataPanel.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import StatCard from '@/components/ui/StatCard.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import TrendChart from '@/components/charts/TrendChart.vue'
import { decisionColors, statusColors } from '@/components/charts/chartSetup'
import { dashboardApi, type DashboardSummary } from '@/services/dashboard'
import { readErrorMessage } from '@/services/http'
import { useAuthStore } from '@/stores/auth'
import { formatDate, formatDateTime } from '@/utils/format'
import type { ApplicationStatus } from '@/types'

const auth = useAuthStore()
const summary = ref<DashboardSummary | null>(null)
const loading = ref(true)
const error = ref('')

const headings: Record<string, { title: string; description: string }> = {
  pemohon: {
    title: 'Dashboard Pemohon',
    description: 'Pantau perkembangan permohonan Anda dan tindak lanjuti berkas yang menunggu perbaikan.',
  },
  penilai: {
    title: 'Dashboard Penilai',
    description: 'Kelola beban kerja penilaian: antrean yang tersedia, berkas di meja Anda, dan keputusan terakhir.',
  },
  admin: {
    title: 'Dashboard Administrator',
    description: 'Pantau kondisi sistem secara menyeluruh: volume permohonan, sebaran jenis dokumen, dan beban penilai.',
  },
}

/*
 * Ikon dan warna aksen tiap kartu dipetakan dari kuncinya, sehingga kartu
 * yang sama selalu tampil serupa di mana pun ia muncul.
 *
 * Aksennya mengikuti makna, bukan urutan: hijau kelembagaan untuk angka pokok
 * dan hasil yang positif, kuning sampai jingga untuk yang menunggu tindakan,
 * merah hanya untuk penolakan, dan abu untuk data acuan yang netral. Warnanya
 * dijaga sama dengan lencana status agar satu makna tidak pernah tampil dalam
 * dua warna berbeda.
 */
const cardStyles: Record<string, { icon: LucideIcon; accent: string }> = {
  total: { icon: FileStack, accent: 'brand' },
  draft: { icon: CircleDashed, accent: 'gray' },
  in_progress: { icon: ScanEye, accent: 'blue' },
  needs_revision: { icon: FilePenLine, accent: 'orange' },
  approved: { icon: BadgeCheck, accent: 'brand' },
  rejected: { icon: CircleX, accent: 'red' },
  open_queue: { icon: Inbox, accent: 'amber' },
  on_my_desk: { icon: ClipboardCheck, accent: 'blue' },
  awaiting_revision: { icon: Clock, accent: 'orange' },
  my_decisions: { icon: Gauge, accent: 'brand' },
  total_applications: { icon: FileStack, accent: 'brand' },
  total_users: { icon: Users, accent: 'blue' },
  document_types: { icon: Tags, accent: 'gray' },
  // Berkas yang tertahan pada penilai tidak aktif menunggu tindakan
  // administrator, jadi diperlakukan sebagai peringatan, bukan kegagalan.
  stalled: { icon: TriangleAlert, accent: 'amber' },
}

const statusRows = computed<BreakdownRow[]>(
  () =>
    summary.value?.status_breakdown.map((row) => ({
      label: row.label,
      total: row.total,
      color: statusColors[row.status],
    })) ?? [],
)

const decisionRows = computed<BreakdownRow[]>(
  () =>
    summary.value?.my_decision_breakdown?.map((row) => ({
      label: row.label,
      total: row.total,
      color: decisionColors[row.decision],
    })) ?? [],
)

const documentTypeRows = computed<BreakdownRow[]>(
  () => summary.value?.document_type_distribution?.map((row) => ({ ...row })) ?? [],
)

const reviewerRows = computed<BreakdownRow[]>(
  () => summary.value?.top_reviewers?.map((row) => ({ label: row.name, total: row.total })) ?? [],
)

const decisionTone: Record<string, string> = {
  approved: 'text-brand-700 bg-brand-50 border-brand-200',
  revision_requested: 'text-orange-700 bg-orange-50 border-orange-200',
  rejected: 'text-red-700 bg-red-50 border-red-200',
}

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
  <AppLayout
    :title="headings[auth.role ?? '']?.title ?? 'Dashboard'"
    :description="headings[auth.role ?? '']?.description"
  >
    <template #actions>
      <RouterLink v-if="auth.can('applications.create')" :to="{ name: 'applications.create' }">
        <BaseButton variant="primary" size="sm">
          <template #icon><CirclePlus :size="16" /></template>
          <span class="hidden sm:inline">Buat Permohonan</span>
          <span class="sm:hidden">Buat</span>
        </BaseButton>
      </RouterLink>
      <RouterLink v-else-if="auth.can('reviews.claim')" :to="{ name: 'reviews.queue' }">
        <BaseButton variant="primary" size="sm">
          <template #icon><ListTodo :size="16" /></template>
          <span class="hidden sm:inline">Buka Antrean</span>
          <span class="sm:hidden">Antrean</span>
        </BaseButton>
      </RouterLink>
    </template>

    <AlertMessage v-if="error" class="mb-6">{{ error }}</AlertMessage>

    <CardSkeleton v-if="loading" />

    <template v-else-if="summary">
      <!--
        Kartu pertama dibuat lebih besar agar ringkasan punya titik masuk yang
        jelas, tidak sekadar deretan kotak berukuran sama.
      -->
      <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard
          v-for="(card, index) in summary.cards"
          :key="card.key"
          :label="card.label"
          :value="card.total"
          :icon="cardStyles[card.key]?.icon ?? FileText"
          :accent="(cardStyles[card.key]?.accent ?? 'gray') as never"
          :emphasis="index === 0"
          :trend="index === 0 ? (summary.trend_delta ?? null) : null"
          :hint="index === 0 && summary.trend_delta !== null ? 'dibanding bulan lalu' : undefined"
        />
      </section>

      <!-- Pemohon: berkas yang menunggu tindakan ditaruh paling atas. -->
      <section
        v-if="auth.role === 'pemohon' && summary.needs_action?.length"
        class="mt-6 overflow-hidden rounded-xl border border-orange-200 bg-orange-50/50"
      >
        <header class="flex items-center gap-2.5 border-b border-orange-200/70 px-5 py-3.5">
          <span class="flex size-8 items-center justify-center rounded-lg bg-orange-500 text-white">
            <FilePenLine :size="17" aria-hidden="true" />
          </span>
          <div>
            <h2 class="text-[15px] font-semibold text-orange-900">Menunggu Tindakan Anda</h2>
            <p class="text-xs text-orange-700">Berkas berikut masih berupa draf atau perlu diperbaiki.</p>
          </div>
        </header>

        <ul class="divide-y divide-orange-200/60">
          <li v-for="item in summary.needs_action" :key="item.id" class="flex items-center gap-3 px-5 py-3">
            <div class="min-w-0 flex-1">
              <RouterLink
                :to="{ name: 'applications.detail', params: { id: item.id } }"
                class="block truncate text-sm font-medium text-gray-900 transition hover:text-brand-700"
              >
                {{ item.title }}
              </RouterLink>
              <p class="font-mono text-xs text-gray-500">{{ item.code }}</p>
            </div>
            <StatusBadge :status="item.status as ApplicationStatus" :label="item.status_label" />
          </li>
        </ul>
      </section>

      <!-- Penilai: berkas yang sedang dipegang. -->
      <section v-if="auth.role === 'penilai'" class="mt-6">
        <DataPanel
          title="Berkas di Meja Anda"
          description="Permohonan yang sedang Anda pegang dan menunggu keputusan."
          flush
        >
          <template #actions>
            <RouterLink :to="{ name: 'reviews.queue' }">
              <BaseButton variant="ghost" size="sm">
                <template #icon><ListTodo :size="16" /></template>
                Lihat antrean
              </BaseButton>
            </RouterLink>
          </template>

          <ul v-if="summary.my_desk?.length" class="divide-y divide-gray-100">
            <li
              v-for="item in summary.my_desk"
              :key="item.id"
              class="flex items-center gap-3 px-5 py-3.5 transition hover:bg-brand-50/40"
            >
              <div class="min-w-0 flex-1">
                <RouterLink
                  :to="{ name: 'applications.detail', params: { id: item.id } }"
                  class="block truncate text-sm font-medium text-gray-900 transition hover:text-brand-700"
                >
                  {{ item.title }}
                </RouterLink>
                <p class="font-mono text-xs text-gray-500">{{ item.code }}</p>
              </div>
              <span class="hidden text-xs text-gray-400 sm:block tabular">{{ formatDate(item.created_at) }}</span>
              <StatusBadge :status="item.status as ApplicationStatus" :label="item.status_label" />
            </li>
          </ul>

          <EmptyState
            v-else
            :icon="Inbox"
            title="Tidak ada berkas di meja Anda"
            description="Ambil permohonan dari antrean bersama untuk mulai menilai."
          >
            <RouterLink :to="{ name: 'reviews.queue' }">
              <BaseButton variant="primary" size="sm">
                <template #icon><ListTodo :size="16" /></template>
                Buka antrean penilaian
              </BaseButton>
            </RouterLink>
          </EmptyState>
        </DataPanel>
      </section>

      <!-- Grafik: tren selalu tampil, pendamping menyesuaikan peran. -->
      <section class="mt-6 grid gap-6 lg:grid-cols-5">
        <div class="rounded-xl border border-gray-200/80 bg-white px-6 py-5 shadow-card lg:col-span-3">
          <TrendChart
            title="Tren Permohonan"
            :description="
              auth.role === 'pemohon'
                ? 'Jumlah permohonan yang Anda buat setiap bulan.'
                : 'Volume permohonan masuk setiap bulan selama satu tahun terakhir.'
            "
            :labels="summary.monthly_trend.map((row) => row.label)"
            :values="summary.monthly_trend.map((row) => row.total)"
          />
        </div>

        <div class="rounded-xl border border-gray-200/80 bg-white px-6 py-5 shadow-card lg:col-span-2">
          <BreakdownChart
            title="Sebaran Status"
            :description="
              auth.role === 'pemohon'
                ? 'Posisi permohonan Anda pada tiap tahap.'
                : 'Posisi seluruh permohonan pada tiap tahap proses.'
            "
            :rows="statusRows"
          />
        </div>
      </section>

      <!-- Penilai: rekapitulasi keputusan dan riwayat terakhir. -->
      <section v-if="auth.role === 'penilai'" class="mt-6 grid gap-6 lg:grid-cols-5">
        <div class="rounded-xl border border-gray-200/80 bg-white px-6 py-5 shadow-card lg:col-span-2">
          <BreakdownChart
            title="Rekapitulasi Keputusan Saya"
            description="Sebaran putusan yang pernah Anda tetapkan."
            :rows="decisionRows"
            unit="keputusan"
          />
        </div>

        <DataPanel
          title="Penilaian Terakhir"
          description="Lima keputusan terbaru yang Anda tetapkan."
          class="lg:col-span-3"
          flush
        >
          <ul v-if="summary.recently_reviewed?.length" class="divide-y divide-gray-100">
            <li
              v-for="item in summary.recently_reviewed"
              :key="item.id"
              class="flex items-center gap-3 px-5 py-3.5 transition hover:bg-gray-50/70"
            >
              <span
                class="inline-flex shrink-0 items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                :class="decisionTone[item.decision ?? ''] ?? 'border-gray-200 bg-gray-50 text-gray-700'"
              >
                {{ item.decision_label }}
              </span>
              <div class="min-w-0 flex-1">
                <RouterLink
                  :to="{ name: 'applications.detail', params: { id: item.application_id } }"
                  class="block truncate text-sm text-gray-800 transition hover:text-brand-700"
                >
                  {{ item.title }}
                </RouterLink>
                <p class="font-mono text-xs text-gray-500">{{ item.code }}</p>
              </div>
              <span class="hidden text-xs whitespace-nowrap text-gray-400 sm:block tabular">
                {{ formatDateTime(item.created_at) }}
              </span>
            </li>
          </ul>

          <EmptyState
            v-else
            :icon="ClipboardCheck"
            title="Belum ada keputusan"
            description="Keputusan yang Anda tetapkan akan terangkum di sini."
          />
        </DataPanel>
      </section>

      <!-- Administrator: sebaran jenis dokumen dan beban penilai. -->
      <section v-if="auth.role === 'admin'" class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-gray-200/80 bg-white px-6 py-5 shadow-card">
          <BreakdownChart
            title="Sebaran Jenis Dokumen"
            description="Jenis dokumen yang paling banyak dimohonkan."
            :rows="documentTypeRows"
          />
        </div>

        <div class="rounded-xl border border-gray-200/80 bg-white px-6 py-5 shadow-card">
          <BreakdownChart
            v-if="reviewerRows.length"
            title="Penilai Paling Aktif"
            description="Jumlah keputusan yang telah ditetapkan tiap penilai."
            :rows="reviewerRows"
            unit="keputusan"
          />
          <EmptyState
            v-else
            :icon="UserCheck"
            title="Belum ada keputusan penilaian"
            description="Beban kerja penilai akan terlihat di sini setelah proses penilaian berjalan."
          />
        </div>
      </section>

      <!-- Permohonan terbaru: berlaku untuk seluruh peran. -->
      <section class="mt-6">
        <DataPanel
          :title="auth.role === 'penilai' ? 'Antrean Terbaru' : 'Permohonan Terbaru'"
          :description="
            auth.role === 'penilai'
              ? 'Berkas yang baru masuk dan belum dipegang penilai mana pun.'
              : 'Permohonan yang paling baru tercatat pada sistem.'
          "
          flush
        >
          <template #actions>
            <RouterLink :to="{ name: 'applications.index' }">
              <BaseButton variant="ghost" size="sm">
                <template #icon><FileText :size="16" /></template>
                Lihat semua
              </BaseButton>
            </RouterLink>
          </template>

          <ul v-if="summary.recent.length" class="divide-y divide-gray-100">
            <li
              v-for="item in summary.recent"
              :key="item.id"
              class="flex items-center gap-3 px-5 py-3.5 transition hover:bg-brand-50/40"
            >
              <div class="min-w-0 flex-1">
                <RouterLink
                  :to="{ name: 'applications.detail', params: { id: item.id } }"
                  class="block truncate text-sm font-medium text-gray-900 transition hover:text-brand-700"
                >
                  {{ item.title }}
                </RouterLink>
                <p class="mt-0.5 flex items-center gap-2 text-xs text-gray-500">
                  <span class="font-mono">{{ item.code }}</span>
                  <span v-if="item.document_type" class="hidden sm:inline">· {{ item.document_type }}</span>
                </p>
              </div>
              <span class="hidden text-xs whitespace-nowrap text-gray-400 sm:block tabular">
                {{ formatDate(item.created_at) }}
              </span>
              <StatusBadge :status="item.status as ApplicationStatus" :label="item.status_label" />
            </li>
          </ul>

          <EmptyState
            v-else
            :icon="FileText"
            title="Belum ada permohonan"
            :description="
              auth.can('applications.create')
                ? 'Mulai dengan membuat permohonan dokumen kelayakan pertama Anda.'
                : 'Permohonan yang masuk akan tampil di sini.'
            "
          >
            <RouterLink v-if="auth.can('applications.create')" :to="{ name: 'applications.create' }">
              <BaseButton variant="primary" size="sm">
                <template #icon><CirclePlus :size="16" /></template>
                Buat permohonan
              </BaseButton>
            </RouterLink>
          </EmptyState>
        </DataPanel>
      </section>
    </template>
  </AppLayout>
</template>
