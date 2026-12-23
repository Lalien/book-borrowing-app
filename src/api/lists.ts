// GET helpers for the drill-down lists (api/routes/api.php).
import { apiFetch } from './base'

/** GET /api/classes (SchoolClassController@index). */
export interface ClassItem {
  id: number
  name: string
  description: string | null
  teacher: string | null
  startsAt: string | null // ISO 8601; null = not scheduled yet
  students: number
}

/** GET /api/classes/{id}/students (SchoolClassController@students). */
export interface Student {
  id: number
  name: string
  onLoan: number
}

export interface StudentDetail {
  id: number
  name: string
  email: string | null
  phone: string | null
  notes: string | null
  joinedOn: string
  classes: { id: number; name: string }[]
  loans: {
    id: number
    title: string
    author: string | null
    borrowedAt: string
    dueOn: string
    returnedAt: string | null
  }[]
}

/** GET /api/books (BookController@index). */
export interface BookItem {
  id: number
  title: string
  author: string | null
  onLoan: number
  loanedTo: string | null
}

export interface BookDetail extends BookItem {
  loans: {
    id: number
    student: string | null
    borrowedAt: string
    dueOn: string
    returnedAt: string | null
  }[]
}

async function getJson<T>(path: string, what: string): Promise<T> {
  const res = await apiFetch(path)
  if (!res.ok) throw new Error(`Could not load ${what} (${res.status})`)
  return res.json()
}

export const fetchClasses = () => getJson<ClassItem[]>('/api/classes', 'classes')
export const fetchStudents = (classId: number) =>
  getJson<Student[]>(`/api/classes/${classId}/students`, 'students')
export const fetchAllStudents = () => getJson<Student[]>('/api/members', 'students')
export const fetchStudent = (id: number) =>
  getJson<StudentDetail>(`/api/members/${id}`, 'student')
export const fetchBooks = () => getJson<BookItem[]>('/api/books', 'books')
export const fetchBook = (id: number) => getJson<BookDetail>(`/api/books/${id}`, 'book')
