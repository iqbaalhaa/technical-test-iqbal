import { http } from './http'
import type { DocumentType, SingleResource } from '@/types'

export interface UploadRules {
  max_size_kb: number
  max_per_revision: number
  allowed_extensions: string[]
}

export const referenceApi = {
  async documentTypes(): Promise<DocumentType[]> {
    const { data } = await http.get<SingleResource<DocumentType[]>>('/references/document-types')

    return data.data
  },

  /**
   * Aturan unggahan diambil dari server, tidak disalin ke sisi klien, agar
   * pemeriksaan di kedua sisi mustahil berbeda.
   */
  async uploadRules(): Promise<UploadRules> {
    const { data } = await http.get<SingleResource<UploadRules>>('/references/upload-rules')

    return data.data
  },
}
