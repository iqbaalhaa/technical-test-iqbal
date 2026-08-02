import {
  BarController,
  BarElement,
  CategoryScale,
  Chart,
  Filler,
  LineController,
  LineElement,
  LinearScale,
  PointElement,
  Tooltip,
} from 'chart.js'

/**
 * Hanya bagian Chart.js yang benar-benar dipakai yang didaftarkan, supaya
 * berkas yang dikirim ke peramban tidak memuat jenis grafik yang tak terpakai.
 */
Chart.register(
  BarController,
  BarElement,
  CategoryScale,
  Filler,
  LineController,
  LineElement,
  LinearScale,
  PointElement,
  Tooltip,
)

/**
 * Warna grafik.
 *
 * Deret tunggal memakai hijau kelembagaan. Untuk sebaran status, warnanya
 * mengikuti makna masing-masing status dan selalu disertai label pada sumbu
 * serta padanan tabel, sehingga maknanya tidak bergantung pada warna saja.
 */
export const chartPalette = {
  brand: '#2e7d32',
  brandSoft: 'rgba(46, 125, 50, 0.12)',
  grid: '#eef1f4',
  axis: '#64748b',
  surface: '#ffffff',
  tooltip: '#111827',
} as const

/** Warna per status, sejalan dengan lencana status di seluruh aplikasi. */
export const statusColors: Record<string, string> = {
  draft: '#94a3b8',
  submitted: '#f59e0b',
  under_review: '#3b82f6',
  revision_requested: '#f97316',
  // Hijau kelembagaan, sama dengan lencana status dan kartu statistik.
  approved: '#2e7d32',
  rejected: '#ef4444',
}

/** Warna per keputusan penilaian. */
export const decisionColors: Record<string, string> = {
  // Hijau kelembagaan, sama dengan lencana status dan kartu statistik.
  approved: '#2e7d32',
  revision_requested: '#f97316',
  rejected: '#ef4444',
}

export const baseFont = {
  family: "ui-sans-serif, system-ui, 'Segoe UI', Roboto, sans-serif",
  size: 11,
}

export const tooltipStyle = {
  backgroundColor: chartPalette.tooltip,
  padding: 10,
  cornerRadius: 8,
  titleFont: { ...baseFont, size: 12, weight: 600 as const },
  bodyFont: baseFont,
  displayColors: false,
}

export { Chart }
