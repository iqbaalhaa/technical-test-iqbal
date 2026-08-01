/** Peran pengguna, harus sejalan dengan enum UserRole di backend. */
export type UserRole = 'pemohon' | 'penilai' | 'admin'

/** Status permohonan, sejalan dengan enum ApplicationStatus di backend. */
export type ApplicationStatus =
  | 'draft'
  | 'submitted'
  | 'under_review'
  | 'revision_requested'
  | 'approved'
  | 'rejected'

/** Keputusan penilaian, sejalan dengan enum ReviewDecision di backend. */
export type ReviewDecision = 'approved' | 'revision_requested' | 'rejected'

export interface User {
  id: number
  name: string
  email: string
  institution: string | null
  phone: string | null
  role: UserRole | null
  role_label: string | null
  permissions?: string[]
  created_at: string
}

export interface DocumentType {
  id: number
  code: string
  name: string
  description: string | null
  is_active: boolean
}

export interface ApplicationDocument {
  id: number
  revision_no: number
  original_name: string
  mime_type: string
  size: number
  size_label: string
  download_url: string
  uploaded_by?: { id: number; name: string }
  created_at: string
}

export interface ApplicationAbilities {
  update: boolean
  delete: boolean
  submit: boolean
  manage_documents: boolean
  claim: boolean
  release: boolean
  force_release: boolean
  comment: boolean
  decide: boolean
}

export interface Application {
  id: number
  code: string
  title: string
  description: string | null
  status: ApplicationStatus
  status_label: string
  current_revision: number
  revision_label: string
  document_type?: DocumentType
  applicant?: { id: number; name: string; institution: string | null }
  reviewer?: { id: number; name: string } | null
  documents?: ApplicationDocument[]
  documents_count?: number
  claimed_at: string | null
  submitted_at: string | null
  decided_at: string | null
  created_at: string
  updated_at: string
  abilities?: ApplicationAbilities
}

export interface ApplicationReview {
  id: number
  application_id: number
  revision_no: number
  decision: ReviewDecision | null
  decision_label: string | null
  note: string
  reviewer?: { id: number; name: string }
  application?: { id: number; code: string; title: string }
  created_at: string
}

export interface ApplicationLog {
  id: number
  action: string
  action_label: string
  from_status: ApplicationStatus | null
  from_status_label: string | null
  to_status: ApplicationStatus | null
  to_status_label: string | null
  revision_no: number
  note: string | null
  actor: { id: number; name: string } | null
  created_at: string
}

export interface ApplicationRevision {
  revision_no: number
  label: string
  is_current: boolean
  documents: ApplicationDocument[]
  reviews: ApplicationReview[]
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

/** Bentuk balasan endpoint yang mengembalikan satu sumber daya beserta pesan. */
export interface MutationResult<T> {
  message: string
  data: T
}

/** Bentuk balasan daftar berhalaman dari Laravel. */
export interface Paginated<T> {
  data: T[]
  meta: {
    current_page: number
    from: number | null
    last_page: number
    per_page: number
    to: number | null
    total: number
  }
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

export interface ApplicationInput {
  document_type_id: number | null
  title: string
  description: string
}

export interface ApplicationFilters {
  status?: string
  document_type_id?: number | string
  q?: string
  queue?: 'open' | 'mine'
  page?: number
  per_page?: number
}
