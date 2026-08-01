import { http } from './http'
import type { DocumentType, MutationResult, Paginated, SingleResource, User, UserRole } from '@/types'

export interface UserInput {
  name: string
  email: string
  password: string
  password_confirmation: string
  role: UserRole | ''
  institution: string
  phone: string
}

export interface DocumentTypeInput {
  code: string
  name: string
  description: string
  is_active: boolean
}

export interface UserFilters {
  role?: string
  q?: string
  page?: number
  per_page?: number
}

export interface DocumentTypeFilters {
  q?: string
  is_active?: string | boolean
  page?: number
  per_page?: number
}

/**
 * Pengelolaan master data. Seluruh endpoint di bawah dibatasi hak akses
 * `users.manage` dan `document-types.manage` di sisi server.
 */
export const masterDataApi = {
  async users(filters: UserFilters = {}): Promise<Paginated<User>> {
    const { data } = await http.get<Paginated<User>>('/master/users', { params: filters })

    return data
  },

  async findUser(id: number): Promise<User> {
    const { data } = await http.get<SingleResource<User>>(`/master/users/${id}`)

    return data.data
  },

  async createUser(input: UserInput): Promise<MutationResult<User>> {
    const { data } = await http.post<MutationResult<User>>('/master/users', input)

    return data
  },

  async updateUser(id: number, input: UserInput): Promise<MutationResult<User>> {
    const { data } = await http.put<MutationResult<User>>(`/master/users/${id}`, input)

    return data
  },

  async removeUser(id: number): Promise<void> {
    await http.delete(`/master/users/${id}`)
  },

  async documentTypes(filters: DocumentTypeFilters = {}): Promise<Paginated<DocumentType>> {
    const { data } = await http.get<Paginated<DocumentType>>('/master/document-types', { params: filters })

    return data
  },

  async createDocumentType(input: DocumentTypeInput): Promise<MutationResult<DocumentType>> {
    const { data } = await http.post<MutationResult<DocumentType>>('/master/document-types', input)

    return data
  },

  async updateDocumentType(id: number, input: DocumentTypeInput): Promise<MutationResult<DocumentType>> {
    const { data } = await http.put<MutationResult<DocumentType>>(`/master/document-types/${id}`, input)

    return data
  },

  async removeDocumentType(id: number): Promise<void> {
    await http.delete(`/master/document-types/${id}`)
  },
}
