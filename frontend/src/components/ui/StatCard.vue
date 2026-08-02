<script setup lang="ts">
import { computed } from 'vue'
import { TrendingDown, TrendingUp, type LucideIcon } from '@lucide/vue'

/*
 * Aksen kartu memakai bahasa warna yang sama dengan lencana status, sehingga
 * satu makna hanya punya satu warna di seluruh antarmuka. Emerald sengaja
 * tidak lagi tersedia: hijaunya bertabrakan dengan hijau kelembagaan, dan
 * "disetujui" kini memakai brand.
 */
type Accent = 'brand' | 'amber' | 'blue' | 'orange' | 'red' | 'gray'

const props = withDefaults(
  defineProps<{
    label: string
    value: number
    icon: LucideIcon
    accent?: Accent
    hint?: string
    trend?: number | null
    /** Kartu utama ditampilkan lebih besar agar tidak semua kartu setara. */
    emphasis?: boolean
  }>(),
  { accent: 'gray', trend: null, emphasis: false },
)

const accents: Record<Accent, string> = {
  brand: 'bg-brand-50 text-brand-700',
  amber: 'bg-amber-50 text-amber-700',
  blue: 'bg-blue-50 text-blue-700',
  orange: 'bg-orange-50 text-orange-700',
  red: 'bg-red-50 text-red-700',
  gray: 'bg-gray-100 text-gray-600',
}

const formatted = computed(() => props.value.toLocaleString('id-ID'))
const hasTrend = computed(() => props.trend !== null && props.trend !== undefined)
const rising = computed(() => (props.trend ?? 0) >= 0)
</script>

<template>
  <article
    class="group rounded-xl border border-gray-200/80 bg-white shadow-card transition duration-200 hover:-translate-y-0.5 hover:border-gray-300 hover:shadow-raised"
    :class="emphasis ? 'p-6' : 'p-5'"
  >
    <div class="flex items-start justify-between gap-3">
      <span
        class="inline-flex items-center justify-center rounded-lg transition-transform duration-200 group-hover:scale-105"
        :class="[accents[accent], emphasis ? 'size-11' : 'size-10']"
      >
        <component :is="icon" :size="emphasis ? 24 : 20" aria-hidden="true" />
      </span>

      <span
        v-if="hasTrend"
        class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium tabular"
        :class="rising ? 'bg-brand-50 text-brand-700' : 'bg-red-50 text-red-700'"
      >
        <component :is="rising ? TrendingUp : TrendingDown" :size="13" aria-hidden="true" />
        {{ rising ? '+' : '' }}{{ trend }}%
      </span>
    </div>

    <p class="mt-4 font-semibold tracking-tight text-gray-900 tabular" :class="emphasis ? 'text-display' : 'text-3xl'">
      {{ formatted }}
    </p>
    <p class="mt-1 text-sm font-medium text-gray-600">{{ label }}</p>
    <p v-if="hint" class="mt-0.5 text-xs text-gray-400">{{ hint }}</p>
  </article>
</template>
