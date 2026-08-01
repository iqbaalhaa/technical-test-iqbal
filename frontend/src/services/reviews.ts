import { http } from './http'
import type {
  Application,
  ApplicationReview,
  MutationResult,
  Paginated,
  ReviewDecision,
} from '@/types'

export interface ReviewHistoryFilters {
  decision?: string
  reviewer_id?: number
  application_id?: number
  from?: string
  to?: string
  q?: string
  page?: number
  per_page?: number
}

export const reviewApi = {
  async claim(id: number): Promise<MutationResult<Application>> {
    const { data } = await http.post<MutationResult<Application>>(`/applications/${id}/claim`)

    return data
  },

  async release(id: number): Promise<MutationResult<Application>> {
    const { data } = await http.post<MutationResult<Application>>(`/applications/${id}/release`)

    return data
  },

  async forceRelease(id: number): Promise<MutationResult<Application>> {
    const { data } = await http.post<MutationResult<Application>>(`/applications/${id}/force-release`)

    return data
  },

  async addNote(id: number, note: string): Promise<MutationResult<ApplicationReview>> {
    const { data } = await http.post<MutationResult<ApplicationReview>>(`/applications/${id}/notes`, { note })

    return data
  },

  async decide(id: number, decision: ReviewDecision, note: string): Promise<MutationResult<Application>> {
    const { data } = await http.post<MutationResult<Application>>(`/applications/${id}/decision`, {
      decision,
      note,
    })

    return data
  },

  async history(filters: ReviewHistoryFilters = {}): Promise<Paginated<ApplicationReview>> {
    const { data } = await http.get<Paginated<ApplicationReview>>('/reviews/history', { params: filters })

    return data
  },
}
