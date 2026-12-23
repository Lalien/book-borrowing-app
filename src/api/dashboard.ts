// Shape of GET /api/dashboard (api/app/Http/Controllers/DashboardController.php).

import { apiUrl } from './base'

export interface ClassSummary {
  name: string
  teacher: string | null
  startsAt: string // ISO 8601
}

export interface DashboardData {
  today: {
    booksBorrowed: number
    booksReturned: number
    classes: number
    classesUpcoming: number
    nextClass: ClassSummary | null
    topBook: string | null
  }
  week: {
    booksBorrowed: number
    changePct: number | null
    classes: number
    attendancePct: number | null
    topGenre: string | null
  }
  books: { titles: number; copies: number; onLoan: number; onShelves: number }
  overdue: { count: number; byGenre: { genre: string; count: number }[] }
}

export async function fetchDashboard(): Promise<DashboardData> {
  const res = await fetch(apiUrl('/api/dashboard'), { headers: { Accept: 'application/json' } })
  if (!res.ok) throw new Error(`Dashboard request failed (${res.status})`)
  return res.json()
}
