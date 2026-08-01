import axios, { AxiosError, type AxiosInstance } from 'axios'

import { readToken } from './session'
import type { ValidationErrorPayload } from '@/types'

/**
 * Penanganan sesi yang berakhir.
 *
 * Didaftarkan dari luar agar modul ini tidak perlu mengimpor router
 * maupun store, sehingga tidak terjadi ketergantungan melingkar.
 */
let onUnauthorized: (() => void) | null = null

export function handleUnauthorized(handler: () => void): void {
  onUnauthorized = handler
}

export const http: AxiosInstance = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL ?? 'http://localhost:8000/api',
  headers: {
    Accept: 'application/json',
  },
})

http.interceptors.request.use((config) => {
  const token = readToken()

  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }

  return config
})

http.interceptors.response.use(
  (response) => response,
  (error: AxiosError) => {
    // Token kedaluwarsa atau sudah dicabut: bersihkan sesi dan kembalikan
    // pengguna ke halaman masuk.
    if (error.response?.status === 401) {
      onUnauthorized?.()
    }

    return Promise.reject(error)
  },
)

/** Mengambil pesan galat yang layak ditampilkan kepada pengguna. */
export function readErrorMessage(error: unknown, fallback = 'Terjadi kesalahan. Silakan coba lagi.'): string {
  if (error instanceof AxiosError) {
    if (error.response?.data && typeof error.response.data === 'object') {
      const message = (error.response.data as { message?: unknown }).message

      if (typeof message === 'string' && message !== '') {
        return message
      }
    }

    if (error.code === AxiosError.ERR_NETWORK) {
      return 'Tidak dapat menghubungi server. Pastikan backend sudah berjalan.'
    }
  }

  return fallback
}

/** Mengambil galat validasi per kolom dari balasan HTTP 422. */
export function readValidationErrors(error: unknown): Record<string, string[]> {
  if (error instanceof AxiosError && error.response?.status === 422) {
    const payload = error.response.data as ValidationErrorPayload

    return payload.errors ?? {}
  }

  return {}
}
