import { defineStore } from 'pinia'
import { ref } from 'vue'

import { navigationApi, type NavigationCounter, type NavigationCounters } from '@/services/navigation'

/**
 * Angka penanda pada menu samping.
 *
 * Disimpan pada store, bukan di dalam komponen sidebar, supaya aksi yang
 * mengubah keadaan berkas dapat menyegarkannya tanpa berpindah halaman.
 * Mengambil sebuah berkas dari antrean, misalnya, mengurangi antrean dan
 * menambah berkas di meja penilai sekaligus.
 */
export const useNavigationStore = defineStore('navigation', () => {
  const counters = ref<NavigationCounters>({})

  function counterFor(key: keyof NavigationCounters): NavigationCounter | null {
    const counter = counters.value[key]

    // Angka nol tidak ditampilkan: menu tanpa tunggakan lebih baik terlihat
    // bersih daripada memamerkan penanda yang tidak menuntut apa pun.
    return counter && counter.total > 0 ? counter : null
  }

  async function refresh(): Promise<void> {
    try {
      counters.value = await navigationApi.counters()
    } catch {
      // Penanda menu adalah pelengkap. Kegagalan memuatnya tidak boleh
      // mengganggu halaman yang sedang dibuka pengguna.
    }
  }

  function reset(): void {
    counters.value = {}
  }

  return { counters, counterFor, refresh, reset }
})
