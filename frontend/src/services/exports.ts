import { http } from './http'
import type { MutationResult, Paginated, SingleResource } from '@/types'

export interface ExportRequest {
  id: number
  status: 'pending' | 'processing' | 'completed' | 'failed'
  status_label: string
  filters: Record<string, unknown> | null
  file_name: string | null
  row_count: number | null
  error_message: string | null
  is_downloadable: boolean
  completed_at: string | null
  created_at: string
}

export const exportApi = {
  async request(filters: Record<string, unknown> = {}): Promise<MutationResult<ExportRequest>> {
    const { data } = await http.post<MutationResult<ExportRequest>>('/exports', filters)

    return data
  },

  async list(): Promise<Paginated<ExportRequest>> {
    const { data } = await http.get<Paginated<ExportRequest>>('/exports')

    return data
  },

  async find(id: number): Promise<ExportRequest> {
    const { data } = await http.get<SingleResource<ExportRequest>>(`/exports/${id}`)

    return data.data
  },

  async download(id: number): Promise<Blob> {
    const { data } = await http.get<Blob>(`/exports/${id}/download`, { responseType: 'blob' })

    return data
  },
}
