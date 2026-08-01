import { defineStore } from 'pinia'
import { computed, ref } from 'vue'

import { authApi } from '@/services/auth'
import { clearToken, readToken, writeToken } from '@/services/session'
import type { LoginInput, RegisterInput, User, UserRole } from '@/types'

export const useAuthStore = defineStore('auth', () => {
  const user = ref<User | null>(null)
  const token = ref<string | null>(readToken())
  const restoring = ref(false)

  const isAuthenticated = computed(() => user.value !== null)
  const role = computed<UserRole | null>(() => user.value?.role ?? null)

  /**
   * Memeriksa kepemilikan sebuah hak akses.
   *
   * Daftar hak akses hanya disertakan pada balasan yang memang memuatnya,
   * sehingga ketiadaannya diperlakukan sebagai tidak berwenang.
   */
  function can(permission: string): boolean {
    return user.value?.permissions?.includes(permission) ?? false
  }

  function setSession(nextToken: string, nextUser: User): void {
    token.value = nextToken
    user.value = nextUser
    writeToken(nextToken)
  }

  function clearSession(): void {
    token.value = null
    user.value = null
    clearToken()
  }

  async function login(input: LoginInput): Promise<void> {
    const payload = await authApi.login(input)
    setSession(payload.token, payload.data)
  }

  async function register(input: RegisterInput): Promise<void> {
    const payload = await authApi.register(input)
    setSession(payload.token, payload.data)
  }

  async function logout(): Promise<void> {
    try {
      await authApi.logout()
    } finally {
      // Sesi lokal tetap dibersihkan walaupun permintaan ke server gagal,
      // supaya pengguna tidak terjebak pada sesi yang tidak lagi sah.
      clearSession()
    }
  }

  /**
   * Memulihkan sesi dari token yang tersimpan saat aplikasi pertama dimuat.
   */
  async function restore(): Promise<void> {
    if (token.value === null || user.value !== null) {
      return
    }

    restoring.value = true

    try {
      user.value = await authApi.me()
    } catch {
      clearSession()
    } finally {
      restoring.value = false
    }
  }

  return { user, token, restoring, isAuthenticated, role, can, login, register, logout, restore, clearSession }
})
