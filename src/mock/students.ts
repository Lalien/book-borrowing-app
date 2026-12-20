// Mock students for the selected-class view. Swap for an API call later.
import type { ClassItem } from './classes'

export interface Student {
  id: number
  name: string
}

const NAMES = [
  'Amara Lee', 'Ben Ortiz', 'Chloe Ng', 'Daniel Kim', 'Ella Brooks', 'Farah Haddad',
  'George Mensah', 'Hana Sato', 'Isaac Cohen', 'Jade Wilson', 'Kofi Asante', 'Lena Fischer',
  'Mateo Rossi', 'Nadia Petrova', 'Oliver Grant', 'Priya Sharma', 'Quinn Walsh', 'Rosa Alvarez',
  'Samuel Okoro', 'Tara Murphy', 'Umar Siddiqui', 'Violet Chen', 'William Diaz', 'Yara Nasser',
  'Zoe Martin', 'Aiden Park', 'Bella Santos', 'Caleb Novak',
]

/** The same students every time for a given class. */
export function studentsFor(cls: ClassItem): Student[] {
  const start = (cls.id * 5) % NAMES.length
  return Array.from({ length: cls.students }, (_, i) => {
    const index = (start + i) % NAMES.length
    return { id: index + 1, name: NAMES[index] }
  }).sort((a, b) => a.name.localeCompare(b.name))
}
