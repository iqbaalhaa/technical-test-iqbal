<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Table2 } from '@lucide/vue'

import { Chart, baseFont, chartPalette, tooltipStyle } from './chartSetup'

export interface BreakdownRow {
  key?: string
  label: string
  total: number
  color?: string
}

const props = defineProps<{
  rows: BreakdownRow[]
  title: string
  description?: string
  unit?: string
}>()

const canvas = ref<HTMLCanvasElement | null>(null)
let chart: Chart | null = null

/*
 * Batang mendatar dipilih karena nama kategorinya panjang; dengan begitu
 * labelnya selalu terbaca penuh tanpa perlu dimiringkan.
 */
const height = computed(() => `${Math.max(150, props.rows.length * 34 + 16)}px`)
const total = computed(() => props.rows.reduce((sum, row) => sum + row.total, 0))

function render(): void {
  if (!canvas.value) {
    return
  }

  chart?.destroy()

  chart = new Chart(canvas.value, {
    type: 'bar',
    data: {
      labels: props.rows.map((row) => row.label),
      datasets: [
        {
          data: props.rows.map((row) => row.total),
          backgroundColor: props.rows.map((row) => row.color ?? chartPalette.brand),
          borderRadius: 4,
          borderSkipped: false,
          barThickness: 16,
        },
      ],
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      layout: { padding: { right: 8 } },
      plugins: {
        tooltip: {
          ...tooltipStyle,
          callbacks: {
            label: (item) =>
              `${Number(item.parsed.x ?? 0).toLocaleString('id-ID')} ${props.unit ?? 'permohonan'}`,
          },
        },
      },
      scales: {
        x: {
          beginAtZero: true,
          grid: { color: chartPalette.grid },
          border: { display: false },
          ticks: { color: chartPalette.axis, font: baseFont, precision: 0, maxTicksLimit: 4, padding: 6 },
        },
        y: {
          grid: { display: false },
          border: { display: false },
          ticks: { color: chartPalette.axis, font: baseFont, padding: 6 },
        },
      },
    },
  })
}

onMounted(render)
watch(() => props.rows, render, { deep: true })
onBeforeUnmount(() => chart?.destroy())
</script>

<template>
  <figure class="m-0">
    <figcaption class="mb-4">
      <h2 class="text-[15px] font-semibold text-gray-900">{{ title }}</h2>
      <p v-if="description" class="mt-0.5 text-sm text-gray-500">{{ description }}</p>
    </figcaption>

    <div class="relative" :style="{ height }">
      <canvas ref="canvas" role="img" :aria-label="title" />
    </div>

    <details class="group mt-3 border-t border-gray-100 pt-3">
      <summary
        class="inline-flex cursor-pointer list-none items-center gap-1.5 rounded text-xs font-medium text-gray-500 transition hover:text-gray-800"
      >
        <Table2 :size="14" aria-hidden="true" />
        Lihat sebagai tabel
      </summary>
      <table class="mt-3 w-full text-xs">
        <thead class="text-left text-gray-500">
          <tr>
            <th scope="col" class="pb-1.5 font-medium">Kategori</th>
            <th scope="col" class="pb-1.5 text-right font-medium">Jumlah</th>
            <th scope="col" class="pb-1.5 text-right font-medium">Porsi</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in rows" :key="row.label" class="border-t border-gray-100">
            <td class="py-1.5">
              <span class="inline-flex items-center gap-2 text-gray-600">
                <span
                  class="size-2 shrink-0 rounded-full"
                  :style="{ backgroundColor: row.color ?? chartPalette.brand }"
                  aria-hidden="true"
                />
                {{ row.label }}
              </span>
            </td>
            <td class="py-1.5 text-right text-gray-800 tabular">{{ row.total.toLocaleString('id-ID') }}</td>
            <td class="py-1.5 text-right text-gray-500 tabular">
              {{ total ? Math.round((row.total / total) * 100) : 0 }}%
            </td>
          </tr>
        </tbody>
      </table>
    </details>
  </figure>
</template>
