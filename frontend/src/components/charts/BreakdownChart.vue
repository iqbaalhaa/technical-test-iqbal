<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'

import { Chart, baseFont, chartPalette } from './chartSetup'

const props = defineProps<{
  rows: Array<{ label: string; total: number }>
  title: string
  description?: string
}>()

const canvas = ref<HTMLCanvasElement | null>(null)
let chart: Chart | null = null

// Batang mendatar dipilih karena nama statusnya panjang; dengan begitu
// labelnya selalu terbaca penuh tanpa perlu dimiringkan.
const height = computed(() => `${Math.max(160, props.rows.length * 34 + 24)}px`)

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
          backgroundColor: chartPalette.series,
          borderRadius: 4,
          // Sela setipis permukaan antar batang yang bersebelahan.
          borderSkipped: false,
          barThickness: 18,
        },
      ],
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        tooltip: {
          backgroundColor: '#0f172a',
          padding: 10,
          displayColors: false,
          callbacks: {
            label: (item) => `${Number(item.parsed.x).toLocaleString('id-ID')} permohonan`,
          },
        },
      },
      scales: {
        x: {
          beginAtZero: true,
          grid: { color: chartPalette.grid },
          border: { display: false },
          ticks: { color: chartPalette.axis, font: baseFont, precision: 0, maxTicksLimit: 5 },
        },
        y: {
          grid: { display: false },
          border: { color: chartPalette.grid },
          ticks: { color: chartPalette.axis, font: baseFont },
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
    <figcaption class="mb-1">
      <h2 class="text-sm font-semibold text-slate-900">{{ title }}</h2>
      <p v-if="description" class="text-xs text-slate-500">{{ description }}</p>
    </figcaption>

    <div class="relative" :style="{ height }">
      <canvas ref="canvas" role="img" :aria-label="title" />
    </div>

    <details class="mt-2">
      <summary class="cursor-pointer text-xs text-slate-500 hover:text-slate-700">Lihat sebagai tabel</summary>
      <table class="mt-2 w-full text-xs">
        <thead class="text-left text-slate-500">
          <tr><th class="py-1 font-medium">Kategori</th><th class="py-1 font-medium">Jumlah</th></tr>
        </thead>
        <tbody>
          <tr v-for="row in rows" :key="row.label" class="border-t border-slate-100">
            <td class="py-1 text-slate-600">{{ row.label }}</td>
            <td class="py-1 text-slate-800">{{ row.total.toLocaleString('id-ID') }}</td>
          </tr>
        </tbody>
      </table>
    </details>
  </figure>
</template>
