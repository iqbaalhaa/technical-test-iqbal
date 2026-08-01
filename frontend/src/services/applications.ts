import { http } from './http'
import type {
  Application,
  ApplicationDocument,
  ApplicationFilters,
  ApplicationInput,
  ApplicationLog,
  ApplicationRevision,
  ApplicationReview,
  MutationResult,
  Paginated,
  SingleResource,
} from '@/types'

/**
 * Seluruh pemanggilan API permohonan dikumpulkan di sini agar komponen
 * tidak pernah menyusun alamat endpoint maupun memanggil axios sendiri.
 */
export const applicationApi = {
  async list(filters: ApplicationFilters = {}): Promise<Paginated<Application>> {
    const { data } = await http.get<Paginated<Application>>('/applications', { params: filters })

    return data
  },

  async find(id: number): Promise<Application> {
    const { data } = await http.get<SingleResource<Application>>(`/applications/${id}`)

    return data.data
  },

  async create(input: ApplicationInput): Promise<MutationResult<Application>> {
    const { data } = await http.post<MutationResult<Application>>('/applications', input)

    return data
  },

  async update(id: number, input: ApplicationInput): Promise<MutationResult<Application>> {
    const { data } = await http.put<MutationResult<Application>>(`/applications/${id}`, input)

    return data
  },

  async remove(id: number): Promise<void> {
    await http.delete(`/applications/${id}`)
  },

  async submit(id: number): Promise<MutationResult<Application>> {
    const { data } = await http.post<MutationResult<Application>>(`/applications/${id}/submit`)

    return data
  },

  async uploadDocument(
    id: number,
    file: File,
    onProgress?: (percent: number) => void,
  ): Promise<ApplicationDocument> {
    const body = new FormData()
    body.append('file', file)

    const { data } = await http.post<MutationResult<ApplicationDocument>>(
      `/applications/${id}/documents`,
      body,
      {
        onUploadProgress: (event) => {
          if (onProgress && event.total) {
            onProgress(Math.round((event.loaded / event.total) * 100))
          }
        },
      },
    )

    return data.data
  },

  async removeDocument(applicationId: number, documentId: number): Promise<void> {
    await http.delete(`/applications/${applicationId}/documents/${documentId}`)
  },

  async timeline(id: number): Promise<ApplicationLog[]> {
    const { data } = await http.get<SingleResource<ApplicationLog[]>>(`/applications/${id}/timeline`)

    return data.data
  },

  async reviews(id: number): Promise<ApplicationReview[]> {
    const { data } = await http.get<SingleResource<ApplicationReview[]>>(`/applications/${id}/reviews`)

    return data.data
  },

  async revisions(id: number): Promise<ApplicationRevision[]> {
    const { data } = await http.get<SingleResource<ApplicationRevision[]>>(`/applications/${id}/revisions`)

    return data.data
  },

  /**
   * Mengunduh berkas melalui lapisan HTTP agar token ikut terkirim; berkas
   * disimpan pada disk privat sehingga tidak dapat dibuka lewat tautan biasa.
   */
  async downloadDocument(applicationId: number, documentId: number): Promise<Blob> {
    const { data } = await http.get<Blob>(
      `/applications/${applicationId}/documents/${documentId}/download`,
      { responseType: 'blob' },
    )

    return data
  },

  async downloadPdf(id: number): Promise<Blob> {
    const { data } = await http.get<Blob>(`/applications/${id}/pdf`, { responseType: 'blob' })

    return data
  },
}
