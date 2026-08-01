<script setup lang="ts">
import { computed } from 'vue'

import type { ApplicationStatus } from '@/types'

const props = defineProps<{ status: ApplicationStatus; label: string }>()

/**
 * Warna mengikuti makna status, bukan sekadar pembeda: kuning berarti
 * menunggu, biru sedang dikerjakan, jingga perlu tindakan pemohon, hijau
 * selesai baik, merah selesai gagal.
 */
const palette: Record<ApplicationStatus, string> = {
  draft: 'border-slate-200 bg-slate-100 text-slate-700',
  submitted: 'border-amber-200 bg-amber-50 text-amber-800',
  under_review: 'border-sky-200 bg-sky-50 text-sky-800',
  revision_requested: 'border-orange-200 bg-orange-50 text-orange-800',
  approved: 'border-emerald-200 bg-emerald-50 text-emerald-800',
  rejected: 'border-rose-200 bg-rose-50 text-rose-800',
}

const classes = computed(() => palette[props.status] ?? palette.draft)
</script>

<template>
  <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium" :class="classes">
    {{ label }}
  </span>
</template>
