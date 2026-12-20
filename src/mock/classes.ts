// Mock class list for the expanded Classes view. Swap for an API call later.

export interface ClassItem {
  id: number
  name: string
  teacher: string
  students: number
}

export const mockClasses: ClassItem[] = [
  { id: 1, name: 'Creative Writing', teacher: 'Ms. Okafor', students: 9 },
  { id: 2, name: 'Story Time for Kids', teacher: 'Ms. Patel', students: 17 },
  { id: 3, name: 'Poetry Circle', teacher: 'Mr. Lindqvist', students: 7 },
  { id: 4, name: 'Research Skills 101', teacher: 'Dr. Chen', students: 11 },
  { id: 5, name: 'Book Club: Fiction', teacher: 'Mr. Reyes', students: 13 },
  { id: 6, name: 'Coding for Beginners', teacher: 'Mr. Adeyemi', students: 8 },
  { id: 7, name: 'Local History Talk', teacher: 'Mrs. Novak', students: 22 },
]
