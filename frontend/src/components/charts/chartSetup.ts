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
 * Satu warna saja dipakai untuk seluruh batang dan garis. Tugas warna di sini
 * adalah menyampaikan besaran, bukan identitas — pembeda antar kategori sudah
 * dipikul label yang selalu terlihat pada sumbu. Dengan satu warna, tidak ada
 * pasangan warna yang bisa tertukar bagi pembaca dengan buta warna.
 */
export const chartPalette = {
  series: '#2a78d6',
  seriesSoft: 'rgba(42, 120, 214, 0.14)',
  grid: '#e2e8f0',
  axis: '#64748b',
  surface: '#ffffff',
} as const

export const baseFont = {
  family: "'Inter', ui-sans-serif, system-ui, sans-serif",
  size: 11,
}

export { Chart }
