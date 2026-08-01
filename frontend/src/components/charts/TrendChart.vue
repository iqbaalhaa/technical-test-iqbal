<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Table2 } from '@lucide/vue'

import { Chart, baseFont, chartPalette, tooltipStyle } from './chartSetup'

const props = defineProps<{ labels: string[]; values: number[]; title: string; description?: string }>()

const canvas = ref<HTMLCanvasElement | null>(null)
let chart: Chart | null = null

function render(): void {
  if (!canvas.value) {
    return
  }

  chart?.destroy()

  const context = canvas.value.getContext('2d')
  const gradient = context?.createLinearGradient(0, 0, 0, 240)
  gradient?.addColorStop(0, 'rgba(46, 125, 50, 0.16)')
  gradient?.addColorStop(1, 'rgba(46, 125, 50, 0)')

  chart = new Chart(canvas.value, {
    type: 'line',
    data: {
      labels: props.labels,
      datasets: [
        {
          // Satu deret saja, sehingga judul di atas grafik sudah cukup
          // menamainya dan kotak legenda tidak diperlukan.
          data: props.values,
          borderColor: chartPalette.brand,
          backgroundColor: gradient ?? chartPalette.brandSoft,
          borderWidth: 2,
          fill: true,
          tension: 0.35,
          pointRadius: 0,
          pointHoverRadius: 5,
          pointBackgroundColor: chartPalette.brand,
          pointBorderColor: chartPalette.surface,
          pointBorderWidth: 2,
          pointHitRadius: 18,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      layout: { padding: { top: 8 } },
      interaction: { mode: 'index', intersect: false },
      plugins: {
        tooltip: {
          ...tooltipStyle,
          callbacks: { label: (item) => `${Number(item.parsed.y ?? 0).toLocaleString('id-ID')} permohonan` },
        },
      },
      scales: {
        x: {
          grid: { display: false },
          border: { display: false },
          ticks: { color: chartPalette.axis, font: baseFont, maxRotation: 0, autoSkipPadding: 12 },
        },
        y: {
          beginAtZero: true,
          grid: { color: chartPalette.grid },
          border: { display: false },
          ticks: { color: chartPalette.axis, font: baseFont, precision: 0, maxTicksLimit: 5, padding: 8 },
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
    <figcaption class="mb-4">
      <h2 class="text-[15px] font-semibold text-gray-900">{{ title }}</h2>
      <p v-if="description" class="mt-0.5 text-sm text-gray-500">{{ description }}</p>
    </figcaption>

    <div class="relative h-60">
      <canvas ref="canvas" role="img" :aria-label="title" />
    </div>

    <!--
      Padanan berupa tabel, agar angkanya tetap terbaca tanpa bergantung pada
      tampilan grafik maupun kemampuan membedakan warna.
    -->
    <details class="group mt-3 border-t border-gray-100 pt-3">
      <summary
        class="inline-flex cursor-pointer list-none items-center gap-1.5 rounded text-xs font-medium text-gray-500 transition hover:text-gray-800"
      >
        <Table2 :size="14" aria-hidden="true" />
        Lihat sebagai tabel
      </summary>
      <div class="mt-3 max-h-56 overflow-y-auto">
        <table class="w-full text-xs">
          <thead class="sticky top-0 bg-white text-left text-gray-500">
            <tr>
              <th scope="col" class="pb-1.5 font-medium">Periode</th>
              <th scope="col" class="pb-1.5 text-right font-medium">Jumlah</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(label, index) in labels" :key="label" class="border-t border-gray-100">
              <td class="py-1.5 text-gray-600">{{ label }}</td>
              <td class="py-1.5 text-right text-gray-800 tabular">
                {{ (values[index] ?? 0).toLocaleString('id-ID') }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </details>
  </figure>
</template>
