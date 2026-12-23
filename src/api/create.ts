// POST helpers for the add forms (api/routes/api.php).

import { apiFetch } from './base'

export interface NewBook {
  title: string
  author: string
  genre: string
  total_copies: number
}

export interface NewStudent {
  name: string
  class_ids: number[]
}

export interface NewClass {
  name: string
  description: string | null
}

/** A 422 from Laravel: field name → messages. */
export class ValidationError extends Error {
  fields: Record<string, string[]>

  constructor(message: string, fields: Record<string, string[]>) {
    super(message)
    this.fields = fields
  }
}

async function post<T>(url: string, body: unknown): Promise<T> {
  const res = await apiFetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(body),
  })
  if (res.status === 422) {
    const json = await res.json()
    throw new ValidationError(json.message ?? 'Please check the form', json.errors ?? {})
  }
  if (!res.ok) throw new Error(`Could not save (${res.status})`)
  return res.json()
}

export const createBook = (b: NewBook) => post('/api/books', b)
export const createStudent = (s: NewStudent) => post('/api/members', s)
export const createClass = (c: NewClass) => post('/api/classes', c)
