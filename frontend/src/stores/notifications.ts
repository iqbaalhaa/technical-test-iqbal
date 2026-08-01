import { defineStore } from 'pinia'
import { computed, ref } from 'vue'

import { notificationApi, type AppNotification } from '@/services/notifications'

/**
 * Kotak masuk pemberitahuan.
 *
 * Disimpan pada store, bukan di dalam komponen loncengnya, supaya jumlah
 * yang belum dibaca dapat disegarkan dari mana pun setelah sebuah aksi
 * mengubah status permohonan.
 */
export const useNotificationStore = defineStore('notifications', () => {
  const items = ref<AppNotification[]>([])
  const unread = ref(0)
  const loading = ref(false)

  const hasUnread = computed(() => unread.value > 0)

  async function refresh(): Promise<void> {
    loading.value = true

    try {
      const page = await notificationApi.list()
      items.value = page.data
      unread.value = page.meta.unread_total
    } catch {
      // Kegagalan memuat pemberitahuan tidak boleh mengganggu halaman yang
      // sedang dibuka pengguna.
    } finally {
      loading.value = false
    }
  }

  async function markAsRead(id: string): Promise<void> {
    await notificationApi.markAsRead(id)
    await refresh()
  }

  async function markAllAsRead(): Promise<void> {
    await notificationApi.markAllAsRead()
    await refresh()
  }

  function reset(): void {
    items.value = []
    unread.value = 0
  }

  return { items, unread, loading, hasUnread, refresh, markAsRead, markAllAsRead, reset }
})
