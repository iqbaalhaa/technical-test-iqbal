import { http } from './http'
import type { SingleResource } from '@/types'

export interface DashboardCard {
  key: string
  label: string
  total: number
}

export interface DashboardSummary {
  role: string | null
  cards: DashboardCard[]
  status_breakdown: Array<{ status: string; label: string; total: number }>
  monthly_trend: Array<{ period: string; label: string; total: number }>
  my_decision_breakdown?: Array<{ decision: string; label: string; total: number }>
  users_by_role?: Array<{ role: string; label: string; total: number }>
  recent: Array<{
    id: number
    code: string
    title: string
    status: string
    status_label: string
    document_type: string | null
    created_at: string
  }>
}

export const dashboardApi = {
  async summary(): Promise<DashboardSummary> {
    const { data } = await http.get<SingleResource<DashboardSummary>>('/dashboard')

    return data.data
  },
}
