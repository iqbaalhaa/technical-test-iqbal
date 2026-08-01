import { http } from './http'
import type { AuthPayload, LoginInput, RegisterInput, SingleResource, User } from '@/types'

/**
 * Seluruh pemanggilan API autentikasi dikumpulkan di sini agar komponen
 * tidak pernah memanggil axios secara langsung.
 */
export const authApi = {
  async register(input: RegisterInput): Promise<AuthPayload> {
    const { data } = await http.post<AuthPayload>('/auth/register', input)

    return data
  },

  async login(input: LoginInput): Promise<AuthPayload> {
    const { data } = await http.post<AuthPayload>('/auth/login', input)

    return data
  },

  async me(): Promise<User> {
    const { data } = await http.get<SingleResource<User>>('/auth/me')

    return data.data
  },

  async logout(): Promise<void> {
    await http.post('/auth/logout')
  },
}
