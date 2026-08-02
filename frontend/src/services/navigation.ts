import { http } from './http'
import type { SingleResource } from '@/types'

export interface NavigationCounter {
  /** Jumlah berkas yang menunggu tindakan pengguna pada menu tersebut. */
  total: number

  /** Penjelasan singkat arti angkanya, dipakai sebagai keterangan penanda. */
  label: string
}

/**
 * Penanda hanya dikirim untuk menu yang relevan bagi peran pengguna,
 * sehingga kuncinya tidak selalu ada.
 */
export type NavigationCounters = Partial<Record<'applications' | 'review_queue', NavigationCounter>>

export const navigationApi = {
  async counters(): Promise<NavigationCounters> {
    const { data } = await http.get<SingleResource<NavigationCounters>>('/navigation/counters')

    return data.data
  },
}
