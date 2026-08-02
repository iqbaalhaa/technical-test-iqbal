import { http } from './http'
import type { SingleResource } from '@/types'

export interface DashboardCard {
  key: string
  label: string
  total: number
}

export interface DashboardApplication {
  id: number
  code: string
  title: string
  status: string
  status_label: string
  document_type: string | null
  created_at: string
}

export interface DashboardDecision {
  id: number
  application_id: number
  code: string | null
  title: string | null
  decision: string | null
  decision_label: string | null
  created_at: string
}

export interface DashboardSummary {
  role: string | null
  cards: DashboardCard[]
  status_breakdown: Array<{ status: string; label: string; total: number }>
  monthly_trend: Array<{ period: string; label: string; total: number }>
  recent: DashboardApplication[]
  trend_delta?: number | null

  /** Pemohon: berkas yang menunggu tindakannya. */
  needs_action?: DashboardApplication[]

  /** Penilai: berkas yang sedang dipegang dan keputusan terakhirnya. */
  my_desk?: DashboardApplication[]
  recently_reviewed?: DashboardDecision[]
  my_decision_breakdown?: Array<{ decision: string; label: string; total: number }>

  /** Administrator: sebaran pengguna, jenis dokumen, dan beban penilai. */
  users_by_role?: Array<{ role: string; label: string; total: number }>
  document_type_distribution?: Array<{ label: string; total: number }>
  top_reviewers?: Array<{ name: string; total: number }>
}

export const dashboardApi = {
  async summary(): Promise<DashboardSummary> {
    const { data } = await http.get<SingleResource<DashboardSummary>>('/dashboard')

    return data.data
  },
}
