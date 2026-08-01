import { http } from './http'
import type { Paginated } from '@/types'

export interface AppNotification {
  id: string
  title: string | null
  body: string | null
  note: string | null
  application_id: number | null
  application_code: string | null
  status: string | null
  status_label: string | null
  is_read: boolean
  read_at: string | null
  created_at: string
}

export type NotificationPage = Paginated<AppNotification> & {
  meta: Paginated<AppNotification>['meta'] & { unread_total: number }
}

export const notificationApi = {
  async list(unreadOnly = false): Promise<NotificationPage> {
    const { data } = await http.get<NotificationPage>('/notifications', {
      params: { unread: unreadOnly ? 1 : undefined, per_page: 10 },
    })

    return data
  },

  async markAsRead(id: string): Promise<void> {
    await http.post(`/notifications/${id}/read`)
  },

  async markAllAsRead(): Promise<void> {
    await http.post('/notifications/read-all')
  },
}
