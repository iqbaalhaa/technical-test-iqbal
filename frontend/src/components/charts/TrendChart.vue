<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'

import { Chart, baseFont, chartPalette } from './chartSetup'

const props = defineProps<{
  labels: string[]
  values: number[]
  title: string
  description?: string
}>()

const canvas = ref<HTMLCanvasElement | null>(null)
let chart: Chart | null = null

function render(): void {
  if (!canvas.value) {
    return
  }

  chart?.destroy()

  chart = new Chart(canvas.value, {
    type: 'line',
    data: {
      labels: props.labels,
      datasets: [
        {
          // Satu deret saja, sehingga judul di atas grafik sudah cukup
          // menamainya dan kotak legenda tidak diperlukan.
          data: props.values,
          borderColor: chartPalette.series,
          backgroundColor: chartPalette.seriesSoft,
          borderWidth: 2,
          fill: true,
          tension: 0.3,
          pointRadius: 4,
          pointHoverRadius: 6,
          pointBackgroundColor: chartPalette.series,
          // Cincin seukuran permukaan agar titik tetap terbaca saat
          // bertumpuk dengan garisnya.
          pointBorderColor: chartPalette.surface,
          pointBorderWidth: 2,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      plugins: {
        tooltip: {
          backgroundColor: '#0f172a',
          padding: 10,
          displayColors: false,
          callbacks: {
            label: (item) => `${Number(item.parsed.y ?? 0).toLocaleString('id-ID')} permohonan`,
          },
        },
      },
      scales: {
        x: {
          grid: { display: false },
          border: { color: chartPalette.grid },
          ticks: { color: chartPalette.axis, font: baseFont },
        },
        y: {
          beginAtZero: true,
          grid: { color: chartPalette.grid },
          border: { display: false },
          ticks: { color: chartPalette.axis, font: baseFont, precision: 0, maxTicksLimit: 5 },
        },
      },
    },
  })
}

onMounted(render)
watch(() => [props.labels, props.values], render, { deep: true })
onBeforeUnmount(() => chart?.destroy())
</script>

<template>
  <figure class="m-0">
    <figcaption class="mb-1">
      <h2 class="text-sm font-semibold text-slate-900">{{ title }}</h2>
      <p v-if="description" class="text-xs text-slate-500">{{ description }}</p>
    </figcaption>

    <div class="relative h-64">
      <canvas ref="canvas" role="img" :aria-label="title" />
    </div>

    <!-- Padanan berupa tabel, agar angkanya tetap terbaca tanpa bergantung
         pada tampilan grafik maupun kemampuan membedakan warna. -->
    <details class="mt-2">
      <summary class="cursor-pointer text-xs text-slate-500 hover:text-slate-700">Lihat sebagai tabel</summary>
      <table class="mt-2 w-full text-xs">
        <thead class="text-left text-slate-500">
          <tr><th class="py-1 font-medium">Periode</th><th class="py-1 font-medium">Jumlah</th></tr>
        </thead>
        <tbody>
          <tr v-for="(label, index) in labels" :key="label" class="border-t border-slate-100">
            <td class="py-1 text-slate-600">{{ label }}</td>
            <td class="py-1 text-slate-800">{{ (values[index] ?? 0).toLocaleString('id-ID') }}</td>
          </tr>
        </tbody>
      </table>
    </details>
  </figure>
</template>
