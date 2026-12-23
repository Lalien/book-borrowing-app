// POST helpers for the add forms (api/routes/api.php).

import { apiFetch } from './base'
import type { BookDetail, StudentDetail } from './lists'

export interface NewBook {
  title: string
  author: string | null
}

export interface NewStudent {
  name: string
  notes: string | null
  class_ids: number[]
  book_ids: number[]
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

async function save<T>(url: string, body: unknown, method = 'POST'): Promise<T> {
  const res = await apiFetch(url, {
    method,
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

export const createBook = (b: NewBook) => save('/api/books', b)
export const updateBook = (id: number, book: NewBook) => save(`/api/books/${id}`, book, 'PUT')
export const returnBook = (bookId: number, loanId: number) =>
  save<BookDetail>(`/api/books/${bookId}/loans/${loanId}/return`, {})
export const createStudent = (s: NewStudent) => save('/api/members', s)
export const createClass = (c: NewClass) => save('/api/classes', c)
export const updateClass = (id: number, c: NewClass) => save(`/api/classes/${id}`, c, 'PUT')
export const updateStudent = (id: number, student: { name: string; notes: string | null; class_ids: number[] }) =>
  save<StudentDetail>(`/api/members/${id}`, student, 'PUT')
export const assignStudentBooks = (id: number, bookIds: number[]) =>
  save<StudentDetail>(`/api/members/${id}/loans`, { book_ids: bookIds })

export async function deleteStudent(id: number, name: string): Promise<void> {
  const res = await apiFetch(`/api/members/${id}`, {
    method: 'DELETE',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ name }),
  })
  if (!res.ok) {
    if (res.status === 422) {
      const json = await res.json()
      throw new ValidationError(json.message ?? 'Please check the form', json.errors ?? {})
    }
    throw new Error(`Could not delete student (${res.status})`)
  }
}

export async function deleteBook(id: number, title: string): Promise<void> {
  const res = await apiFetch(`/api/books/${id}`, {
    method: 'DELETE',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ title }),
  })
  if (!res.ok) {
    if (res.status === 422) {
      const json = await res.json()
      throw new ValidationError(json.message ?? 'Please check the form', json.errors ?? {})
    }
    throw new Error(`Could not delete book (${res.status})`)
  }
}

export async function deleteClass(id: number, name: string): Promise<void> {
  const res = await apiFetch(`/api/classes/${id}`, {
    method: 'DELETE',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ name }),
  })
  if (!res.ok) throw new Error(`Could not delete class (${res.status})`)
}
