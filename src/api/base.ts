// Base URL for the Laravel API, from VITE_API_ROUTE in .env (no trailing slash).
// Empty means same-origin, so the Vite dev proxy in vite.config.ts handles /api.
import { clearSession, session } from '../auth'

export const API_BASE: string = (import.meta.env.VITE_API_ROUTE ?? '').replace(/\/+$/, '')

/** Build a full API URL from a path such as '/api/books'. */
export const apiUrl = (path: string): string => `${API_BASE}${path}`

/**
 * fetch() for the API: adds the JSON Accept header and the login token.
 * A 401 means the token is missing, expired or revoked, so the session is
 * cleared and the app goes back to the login screen.
 */
export async function apiFetch(path: string, init: RequestInit = {}): Promise<Response> {
  const headers = new Headers(init.headers)
  headers.set('Accept', 'application/json')
  if (session.value) headers.set('Authorization', `Bearer ${session.value.token}`)

  const res = await fetch(apiUrl(path), { ...init, headers })
  if (res.status === 401 && session.value) clearSession()
  return res
}
