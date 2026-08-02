import { defineStore } from 'pinia'
import { ref } from 'vue'

export interface Toast {
  id: number
  message: string
  variant: 'success' | 'error' | 'info'
}

/**
 * Pesan singkat hasil sebuah aksi. Dipisahkan dari komponen agar aksi yang
 * dijalankan dari halaman mana pun dapat memberi kabar dengan cara yang sama.
 */
export const useToastStore = defineStore('toast', () => {
  const items = ref<Toast[]>([])
  let counter = 0

  function push(message: string, variant: Toast['variant'] = 'success'): void {
    const id = ++counter
    items.value.push({ id, message, variant })

    setTimeout(() => dismiss(id), 4500)
  }

  function dismiss(id: number): void {
    items.value = items.value.filter((toast) => toast.id !== id)
  }

  return {
    items,
    dismiss,
    success: (message: string) => push(message, 'success'),
    error: (message: string) => push(message, 'error'),
    info: (message: string) => push(message, 'info'),
  }
})
