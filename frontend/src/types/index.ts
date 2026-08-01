/** Peran pengguna, harus sejalan dengan enum UserRole di backend. */
export type UserRole = 'pemohon' | 'penilai' | 'admin'

export interface User {
  id: number
  name: string
  email: string
  institution: string | null
  phone: string | null
  role: UserRole | null
  role_label: string | null
  permissions: string[]
  created_at: string
}

/** Bentuk balasan endpoint register dan login. */
export interface AuthPayload {
  message: string
  token: string
  data: User
}

/** Bentuk balasan endpoint yang mengembalikan satu sumber daya. */
export interface SingleResource<T> {
  data: T
}

/** Bentuk balasan Laravel saat validasi gagal (HTTP 422). */
export interface ValidationErrorPayload {
  message: string
  errors: Record<string, string[]>
}

export interface RegisterInput {
  name: string
  email: string
  password: string
  password_confirmation: string
  institution?: string
  phone?: string
}

export interface LoginInput {
  email: string
  password: string
}
