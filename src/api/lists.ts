// GET helpers for the drill-down lists (api/routes/api.php).
import { apiUrl } from './base'

/** GET /api/classes (SchoolClassController@index). */
export interface ClassItem {
  id: number
  name: string
  teacher: string | null
  startsAt: string | null // ISO 8601; null = not scheduled yet
  students: number
}

/** GET /api/classes/{id}/students (SchoolClassController@students). */
export interface Student {
  id: number
  name: string
}

/** GET /api/books (BookController@index). */
export interface BookItem {
  id: number
  title: string
  author: string
  genre: string
  copies: number
  onLoan: number
}

async function getJson<T>(path: string, what: string): Promise<T> {
  const res = await fetch(apiUrl(path), { headers: { Accept: 'application/json' } })
  if (!res.ok) throw new Error(`Could not load ${what} (${res.status})`)
  return res.json()
}

export const fetchClasses = () => getJson<ClassItem[]>('/api/classes', 'classes')
export const fetchStudents = (classId: number) =>
  getJson<Student[]>(`/api/classes/${classId}/students`, 'students')
export const fetchBooks = () => getJson<BookItem[]>('/api/books', 'books')
