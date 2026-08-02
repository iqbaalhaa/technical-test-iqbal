/**
 * Penyimpanan token akses.
 *
 * Diletakkan pada modul tersendiri agar lapisan HTTP dan store Pinia
 * dapat sama-sama memakainya tanpa saling mengimpor.
 */
const STORAGE_KEY = 'sipd.token'

export function readToken(): string | null {
  return localStorage.getItem(STORAGE_KEY)
}

export function writeToken(token: string): void {
  localStorage.setItem(STORAGE_KEY, token)
}

export function clearToken(): void {
  localStorage.removeItem(STORAGE_KEY)
}
