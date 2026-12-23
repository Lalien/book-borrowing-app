// Login state. The token is kept in localStorage so a page reload stays logged in.
import { ref } from 'vue'

export interface Session {
  token: string
  user: { name: string; username: string }
}

const KEY = 'session'

function readStored(): Session | null {
  try {
    const raw = localStorage.getItem(KEY)
    return raw ? (JSON.parse(raw) as Session) : null
  } catch {
    return null
  }
}

export const session = ref<Session | null>(readStored())

export function setSession(s: Session) {
  session.value = s
  localStorage.setItem(KEY, JSON.stringify(s))
}

export function clearSession() {
  session.value = null
  localStorage.removeItem(KEY)
}
