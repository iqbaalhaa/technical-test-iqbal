<script setup lang="ts">
import { computed } from 'vue'
import {
  BadgeCheck,
  CircleDashed,
  CircleX,
  Clock,
  FilePenLine,
  ScanEye,
  type LucideIcon,
} from '@lucide/vue'

import type { ApplicationStatus } from '@/types'

const props = withDefaults(
  defineProps<{ status: ApplicationStatus; label: string; size?: 'sm' | 'md' }>(),
  { size: 'sm' },
)

/*
 * Warna mengikuti makna status, bukan sekadar pembeda. Setiap lencana juga
 * membawa ikon dan tulisan, sehingga maknanya tetap tersampaikan tanpa
 * bergantung pada kemampuan membedakan warna.
 */
const styles: Record<ApplicationStatus, { classes: string; icon: LucideIcon }> = {
  draft: { classes: 'border-gray-200 bg-gray-50 text-gray-700', icon: CircleDashed },
  submitted: { classes: 'border-amber-200 bg-amber-50 text-amber-800', icon: Clock },
  under_review: { classes: 'border-blue-200 bg-blue-50 text-blue-800', icon: ScanEye },
  revision_requested: { classes: 'border-orange-200 bg-orange-50 text-orange-800', icon: FilePenLine },
  // Disetujui memakai hijau kelembagaan, bukan emerald bawaan Tailwind, agar
  // hanya ada satu hijau di seluruh antarmuka: yang sama dengan sidebar,
  // tombol utama, dan kartu statistik.
  approved: { classes: 'border-brand-200 bg-brand-50 text-brand-800', icon: BadgeCheck },
  rejected: { classes: 'border-red-200 bg-red-50 text-red-800', icon: CircleX },
}

const style = computed(() => styles[props.status] ?? styles.draft)
const iconSize = computed(() => (props.size === 'md' ? 15 : 13))
</script>

<template>
  <span
    class="inline-flex items-center gap-1.5 rounded-full border font-medium whitespace-nowrap"
    :class="[style.classes, size === 'md' ? 'px-3 py-1 text-[13px]' : 'px-2.5 py-0.5 text-xs']"
  >
    <component :is="style.icon" :size="iconSize" aria-hidden="true" />
    {{ label }}
  </span>
</template>
