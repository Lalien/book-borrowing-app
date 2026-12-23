// POST /api/login and /api/logout (api/app/Http/Controllers/AuthController.php).
import { apiFetch } from './base'
import { clearSession, setSession, type Session } from '../auth'

export class LoginError extends Error {}

export async function login(username: string, password: string): Promise<void> {
  let res: Response
  try {
    res = await apiFetch('/api/login', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ username, password }),
    })
  } catch {
    throw new LoginError('Can’t reach the server. Is the API running?')
  }
  if (res.status === 422) throw new LoginError('That username and password don’t match.')
  if (res.status === 429) throw new LoginError('Too many attempts. Wait a minute and try again.')
  if (!res.ok) throw new LoginError(`Could not log in (${res.status})`)
  setSession((await res.json()) as Session)
}

export async function logout(): Promise<void> {
  try {
    await apiFetch('/api/logout', { method: 'POST' }) // revoke the token on the server
  } catch {
    // Offline: still log out locally.
  }
  clearSession()
}
