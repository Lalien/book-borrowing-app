<script setup lang="ts">
import { computed, nextTick, onMounted, ref, type ComponentPublicInstance } from 'vue'
import AppIcon from '../components/AppIcon.vue'
import StatTile from '../components/StatTile.vue'
import AddMenu, { type AddTarget } from '../components/AddMenu.vue'
import AddDialog from '../components/AddDialog.vue'
import ClassDialog from '../components/ClassDialog.vue'
import StudentDialog from '../components/StudentDialog.vue'
import BookDialog from '../components/BookDialog.vue'
import AssignBooksDialog from '../components/AssignBooksDialog.vue'
import { returnBook } from '../api/create'
import { logout } from '../api/auth'
import { session } from '../auth'
import { fetchDashboard, type ClassSummary, type DashboardData } from '../api/dashboard'
import {
  fetchBooks,
  fetchBook,
  fetchClasses,
  fetchAllStudents,
  fetchStudents,
  fetchStudent,
  type BookItem,
  type BookDetail,
  type ClassItem,
  type Student,
  type StudentDetail,
} from '../api/lists'

const data = ref<DashboardData | null>(null)
const error = ref<string | null>(null)
const slide = ref(0)

async function load() {
  error.value = null
  try {
    data.value = await fetchDashboard()
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'Could not load the dashboard'
  }
}
onMounted(load)

// ---- Add menu → form modal ----------------------------------------------
const addTarget = ref<AddTarget | null>(null)
const toast = ref<string | null>(null)
let toastTimer: number | undefined

function onSaved(message: string) {
  addTarget.value = null
  toast.value = message
  window.clearTimeout(toastTimer)
  toastTimer = window.setTimeout(() => (toast.value = null), 3000)
  load() // counts on the dashboard may have changed
  if (phase.value === 'open' && openPanel.value) loadPanel(openPanel.value) // so may an open list
  if (selected.value) loadStudents(selected.value.id)
}

const compact = new Intl.NumberFormat('en', { notation: 'compact', maximumFractionDigits: 1 })
const fmt = (n: number) => compact.format(n)
const plural = (n: number, word: string) => `${n} ${word}${n === 1 ? '' : 's'}`
const time = (c: ClassSummary) =>
  new Date(c.startsAt).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' })
const errorText = (e: unknown, fallback: string) => (e instanceof Error ? e.message : fallback)

const greeting = computed(() => {
  const d = data.value
  if (!d) return ''
  const weekday = new Date().toLocaleDateString([], { weekday: 'long' })
  const next = d.today.nextClass
  const nextClass = next ? ` ${next.name} starts at ${time(next)}.` : ''
  return `Hi ${session.value?.user.name ?? 'there'}, it's ${weekday}.${nextClass}`
})

const highlights = computed(() => {
  const d = data.value
  if (!d) return []
  const change = d.week.changePct
  return [
    {
      label: "Today's borrowing",
      books: d.today.booksBorrowed,
      booksNote: `${d.today.booksReturned} returned so far`,
      footer: d.today.topBook
        ? `“${d.today.topBook}” is the most borrowed book today`
        : 'No books borrowed yet today',
    },
    {
      label: 'Last 7 days',
      books: d.week.booksBorrowed,
      booksNote:
        change === null
          ? 'No loans the week before'
          : `${change >= 0 ? 'Up' : 'Down'} ${Math.abs(change)}% on the week before`,
      footer: d.week.booksBorrowed > 0
        ? `${d.week.booksBorrowed} books borrowed this week`
        : 'No loans this week',
    },
  ]
})

// ---- Classes / Books drill-down ------------------------------------------
// closed: normal dashboard · fading: other tiles transparent · open: only the chosen tile + its list
type Panel = 'classes' | 'books' | 'students'
type Phase = 'closed' | 'fading' | 'open'
const openPanel = ref<Panel | null>(null)
const phase = ref<Phase>('closed')
const showList = ref(false)
const busy = ref(false)
const classesTile = ref<ComponentPublicInstance | null>(null)
const booksTile = ref<ComponentPublicInstance | null>(null)
const studentsTile = ref<ComponentPublicInstance | null>(null)

// Live list data, fetched each time a tile opens.
const classes = ref<ClassItem[]>([])
const books = ref<BookItem[]>([])
const allStudents = ref<Student[]>([])
const studentSearch = ref('')
const bookSearch = ref('')
const listLoading = ref(false)
const listError = ref<string | null>(null)
let listToken = 0 // bumped on every load/close so a slow, stale response is ignored

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
const FADE_MS = reduceMotion ? 0 : 250
const SLIDE_MS = reduceMotion ? 0 : 450
const LIST_LEAVE_MS = reduceMotion ? 0 : 200
const wait = (ms: number) => new Promise((resolve) => setTimeout(resolve, ms))

const tileEl = (p: Panel) =>
  ((p === 'classes' ? classesTile : p === 'books' ? booksTile : studentsTile).value?.$el as HTMLElement | undefined)

/** Hidden while another tile is open. */
const isHidden = (p?: Panel) => phase.value === 'open' && openPanel.value !== p
/** Transparent while another tile is opening, open or closing. */
const isFaded = (p?: Panel) => phase.value !== 'closed' && openPanel.value !== p

/** Fetch a panel's list. Resolves true if it loaded and is still wanted. */
async function loadPanel(p: Panel): Promise<boolean> {
  const token = ++listToken
  listLoading.value = true
  listError.value = null
  try {
    if (p === 'classes') {
      const rows = await fetchClasses()
      if (token === listToken) classes.value = rows
    } else if (p === 'books') {
      const rows = await fetchBooks()
      if (token === listToken) books.value = rows
    } else {
      const rows = await fetchAllStudents()
      if (token === listToken) allStudents.value = rows
    }
    return token === listToken
  } catch (e) {
    if (token === listToken) listError.value = errorText(e, `Could not load ${p}`)
    return false
  } finally {
    if (token === listToken) listLoading.value = false
  }
}

/** Apply a layout change and animate `el` from its old box to its new one. */
async function slideInto(el: HTMLElement | undefined, change: () => void) {
  const first = el?.getBoundingClientRect()
  change()
  await nextTick()
  if (!el || !first || !SLIDE_MS) return
  const last = el.getBoundingClientRect()
  await el.animate(
    [
      {
        transform: `translate(${first.left - last.left}px, ${first.top - last.top}px)`,
        width: `${first.width}px`,
        height: `${first.height}px`,
      },
      { transform: 'none', width: `${last.width}px`, height: `${last.height}px` },
    ],
    { duration: SLIDE_MS, easing: 'cubic-bezier(0.2, 0.8, 0.2, 1)' },
  ).finished
}

async function togglePanel(p: Panel) {
  if (busy.value) return
  if (phase.value === 'closed') {
    busy.value = true
    openPanel.value = p
    const loaded = loadPanel(p) // fetch while the tiles animate
    try {
      phase.value = 'fading'
      await wait(FADE_MS)
      await slideInto(tileEl(p), () => (phase.value = 'open'))
    } finally {
      busy.value = false
    }
    if ((await loaded) && openPanel.value === p && (phase.value as Phase) === 'open') showList.value = true
  } else if (openPanel.value === p) {
    busy.value = true
    listToken++ // drop any response still on its way
    listLoading.value = false
    listError.value = null
    try {
      showList.value = false
      await wait(LIST_LEAVE_MS)
      await slideInto(tileEl(p), () => (phase.value = 'fading'))
      phase.value = 'closed' // other tiles fade back in
      await wait(FADE_MS)
      openPanel.value = null
      if (p === 'students') studentSearch.value = ''
      if (p === 'books') bookSearch.value = ''
    } finally {
      busy.value = false
    }
  }
}

function tileHint(p: Panel) {
  if (openPanel.value !== p || phase.value === 'closed') return `Tap to see ${p}`
  if (listLoading.value) return 'Loading…'
  if (listError.value) return `${listError.value}. Tap to close`
  return 'Tap to close'
}

// ---- Selecting a class --------------------------------------------------
// list: all classes · fading: everything but the chosen class transparent · selected: chosen class + students
type ClassPhase = 'list' | 'fading' | 'selected'
const classPhase = ref<ClassPhase>('list')
const selected = ref<ClassItem | null>(null)
const classDialog = ref<'edit' | 'delete' | null>(null)
const showStudents = ref(false)
const students = ref<Student[]>([])
const studentsError = ref<string | null>(null)
let studentsToken = 0
const rowEls = new Map<number, HTMLElement>()

const isOther = (c: ClassItem) => selected.value !== null && c.id !== selected.value.id

async function loadStudents(classId: number): Promise<void> {
  const token = ++studentsToken
  studentsError.value = null
  try {
    const rows = await fetchStudents(classId)
    if (token === studentsToken) students.value = rows
  } catch (e) {
    if (token === studentsToken) studentsError.value = errorText(e, 'Could not load students')
  }
}

async function toggleClass(c: ClassItem) {
  if (busy.value || studentPhase.value !== 'list') return
  busy.value = true
  try {
    if (classPhase.value === 'list') {
      selected.value = c
      students.value = []
      const loaded = loadStudents(c.id) // fetch while the rows animate
      classPhase.value = 'fading'
      await wait(FADE_MS)
      await slideInto(rowEls.get(c.id), () => (classPhase.value = 'selected'))
      await loaded
      showStudents.value = true
    } else if (selected.value?.id === c.id) {
      studentsToken++
      showStudents.value = false
      await wait(LIST_LEAVE_MS)
      await slideInto(rowEls.get(c.id), () => (classPhase.value = 'fading'))
      classPhase.value = 'list' // everything else fades back in
      await wait(FADE_MS)
      selected.value = null
    }
  } finally {
    busy.value = false
  }
}

async function goHome() {
  if (busy.value || !openPanel.value) return
  if (selectedStudent.value) await toggleStudent(selectedStudent.value)
  if (selected.value) await toggleClass(selected.value)
  if (selectedBook.value) await toggleBook(selectedBook.value)
  await togglePanel(openPanel.value)
}

function onClassUpdated(values: { name: string; description: string | null }) {
  if (!selected.value) return
  Object.assign(selected.value, values)
  classDialog.value = null
}

async function onClassDeleted() {
  classDialog.value = null
  if (!selected.value) return
  const deletedId = selected.value.id
  await toggleClass(selected.value)
  classes.value = classes.value.filter((c) => c.id !== deletedId)
  load()
}

// ---- Selecting a student ------------------------------------------------
type StudentPhase = 'list' | 'fading' | 'selected'
const studentPhase = ref<StudentPhase>('list')
const selectedStudent = ref<Student | null>(null)
const studentDetail = ref<StudentDetail | null>(null)
const studentError = ref<string | null>(null)
const studentDialog = ref<'edit' | 'delete' | null>(null)
const assignBooksDialog = ref(false)
const showStudentDetail = ref(false)
const studentRowEls = new Map<number, HTMLElement>()
let studentToken = 0

const visibleStudents = computed(() => {
  if (openPanel.value !== 'students') return showStudents.value ? students.value : []
  if (!showList.value) return []
  const query = studentSearch.value.trim().toLocaleLowerCase()
  return allStudents.value.filter((student) =>
    student.id === selectedStudent.value?.id || student.name.toLocaleLowerCase().includes(query),
  )
})

const visibleBooks = computed(() => {
  if (openPanel.value !== 'books' || !showList.value) return []
  const query = bookSearch.value.trim().toLocaleLowerCase()
  return books.value.filter((book) =>
    book.id === selectedBook.value?.id || book.title.toLocaleLowerCase().includes(query),
  )
})

async function toggleStudent(student: Student) {
  if (busy.value) return
  busy.value = true
  try {
    if (studentPhase.value === 'list') {
      selectedStudent.value = student
      studentDetail.value = null
      studentError.value = null
      const token = ++studentToken
      const loaded = fetchStudent(student.id).then(
        (detail) => { if (token === studentToken) studentDetail.value = detail },
        (e: unknown) => { if (token === studentToken) studentError.value = errorText(e, 'Could not load student') },
      )
      studentPhase.value = 'fading'
      await wait(FADE_MS)
      await slideInto(studentRowEls.get(student.id), () => (studentPhase.value = 'selected'))
      await loaded
      showStudentDetail.value = true
    } else if (selectedStudent.value?.id === student.id) {
      studentToken++
      showStudentDetail.value = false
      await wait(LIST_LEAVE_MS)
      await slideInto(studentRowEls.get(student.id), () => (studentPhase.value = 'fading'))
      studentPhase.value = 'list'
      await wait(FADE_MS)
      selectedStudent.value = null
      studentDetail.value = null
    }
  } finally {
    busy.value = false
  }
}

function onStudentUpdated(detail: StudentDetail) {
  studentDetail.value = detail
  if (selectedStudent.value) selectedStudent.value.name = detail.name
  const row = students.value.find((student) => student.id === detail.id)
  if (row) row.name = detail.name
  const allRow = allStudents.value.find((student) => student.id === detail.id)
  if (allRow) allRow.name = detail.name
  studentDialog.value = null
}

function onStudentBooksAssigned(detail: StudentDetail) {
  studentDetail.value = detail
  assignBooksDialog.value = false
  if (selectedStudent.value) selectedStudent.value.onLoan = detail.loans.filter((loan) => !loan.returnedAt).length
  toast.value = 'Books assigned'
  window.clearTimeout(toastTimer)
  toastTimer = window.setTimeout(() => (toast.value = null), 3000)
  load()
}

async function onStudentDeleted() {
  studentDialog.value = null
  if (!selectedStudent.value) return
  const deletedId = selectedStudent.value.id
  await toggleStudent(selectedStudent.value)
  students.value = students.value.filter((student) => student.id !== deletedId)
  allStudents.value = allStudents.value.filter((student) => student.id !== deletedId)
  if (selected.value) selected.value.students--
  load()
}

// ---- Selecting a book ---------------------------------------------------
type BookPhase = 'list' | 'fading' | 'selected'
const bookPhase = ref<BookPhase>('list')
const selectedBook = ref<BookItem | null>(null)
const bookDetail = ref<BookDetail | null>(null)
const bookError = ref<string | null>(null)
const showBookDetail = ref(false)
const bookDialog = ref<'edit' | 'delete' | null>(null)
const returningLoanId = ref<number | null>(null)
const bookReturnError = ref<string | null>(null)
const bookRowEls = new Map<number, HTMLElement>()
let bookToken = 0

function onBookUpdated(values: { title: string; author: string | null }) {
  if (!selectedBook.value) return
  Object.assign(selectedBook.value, values)
  if (bookDetail.value) Object.assign(bookDetail.value, values)
  books.value.sort((a, b) => a.title.localeCompare(b.title))
  bookDialog.value = null
}

async function onBookDeleted() {
  bookDialog.value = null
  if (!selectedBook.value) return
  const deletedId = selectedBook.value.id
  await toggleBook(selectedBook.value)
  books.value = books.value.filter((book) => book.id !== deletedId)
  toast.value = 'Book deleted'
  window.clearTimeout(toastTimer)
  toastTimer = window.setTimeout(() => (toast.value = null), 3000)
  load()
}

async function returnBookLoan(loanId: number) {
  if (!selectedBook.value || returningLoanId.value !== null) return
  returningLoanId.value = loanId
  bookReturnError.value = null
  try {
    const detail = await returnBook(selectedBook.value.id, loanId)
    bookDetail.value = detail
    Object.assign(selectedBook.value, {
      onLoan: detail.onLoan,
      loanedTo: detail.loanedTo,
    })
    const row = books.value.find((book) => book.id === detail.id)
    if (row) Object.assign(row, { onLoan: detail.onLoan, loanedTo: detail.loanedTo })
    toast.value = 'Book returned'
    window.clearTimeout(toastTimer)
    toastTimer = window.setTimeout(() => (toast.value = null), 3000)
    load()
  } catch (e) {
    bookReturnError.value = errorText(e, 'Could not return book')
  } finally {
    returningLoanId.value = null
  }
}

async function toggleBook(book: BookItem) {
  if (busy.value) return
  busy.value = true
  try {
    if (bookPhase.value === 'list') {
      selectedBook.value = book
      bookDetail.value = null
      bookError.value = null
      bookReturnError.value = null
      const token = ++bookToken
      const loaded = fetchBook(book.id).then(
        (detail) => { if (token === bookToken) bookDetail.value = detail },
        (e: unknown) => { if (token === bookToken) bookError.value = errorText(e, 'Could not load book') },
      )
      bookPhase.value = 'fading'
      await wait(FADE_MS)
      await slideInto(bookRowEls.get(book.id), () => (bookPhase.value = 'selected'))
      await loaded
      showBookDetail.value = true
    } else if (selectedBook.value?.id === book.id) {
      bookToken++
      showBookDetail.value = false
      await wait(LIST_LEAVE_MS)
      await slideInto(bookRowEls.get(book.id), () => (bookPhase.value = 'fading'))
      bookPhase.value = 'list'
      await wait(FADE_MS)
      selectedBook.value = null
      bookDetail.value = null
    }
  } finally {
    busy.value = false
  }
}

const date = (value: string) => new Date(`${value.slice(0, 10)}T00:00:00`).toLocaleDateString()
</script>

<template>
  <div class="dashboard">
    <header class="topbar">
      <h1 class="brand">Shen's Assistant</h1>
      <button class="topbar__logout" @click="logout">Log out</button>
    </header>

    <p v-if="error" class="greeting status">
      {{ error }}. Is the API running (<code>php artisan serve</code> in <code>api/</code>)?
      <button class="status__retry" @click="load">Try again</button>
    </p>
    <p v-else-if="!data" class="greeting">Loading…</p>

    <template v-else>
      <p class="greeting">{{ greeting }}</p>

      <Transition name="home-bar">
        <button
          v-if="phase !== 'closed'"
          class="home-bar"
          type="button"
          :disabled="busy"
          @click="goHome"
        >
          <AppIcon name="arrow-left" :size="18" />
          <AppIcon name="home" :size="18" />
          <span>Go to Home</span>
        </button>
      </Transition>

      <main class="grid">
        <StatTile
          v-if="!isHidden()"
          class="grid__wide hero fadeable"
          :class="{ 'is-faded': isFaded() }"
          color="yellow"
          :label="highlights[slide].label"
        >
          <div class="hero__stats">
            <div class="hero__stat">
              <div class="hero__value">
                <AppIcon name="books" :size="34" />
                <span>{{ fmt(highlights[slide].books) }}</span>
              </div>
              <p>Books borrowed<br />{{ highlights[slide].booksNote }}</p>
            </div>
          </div>
          <p class="hero__footer">{{ highlights[slide].footer }}</p>
          <div class="dots" role="tablist">
            <button
              v-for="(h, i) in highlights"
              :key="h.label"
              class="dots__dot"
              :class="{ 'dots__dot--active': i === slide }"
              role="tab"
              :aria-selected="i === slide"
              :aria-label="h.label"
              @click="slide = i"
            />
          </div>
        </StatTile>

        <StatTile
          v-if="!isHidden('books')"
          ref="booksTile"
          class="clickable fadeable"
          :class="{
            grid__full: phase === 'open' && openPanel === 'books',
            'is-faded': isFaded('books') || bookPhase !== 'list',
            'is-gone': bookPhase === 'selected',
          }"
          color="green"
          label="Books"
          icon="book"
          :value="fmt(data.books.titles)"
          :corner-icon="phase === 'open' && openPanel === 'books' ? 'close' : 'chevron'"
          role="button"
          tabindex="0"
          :aria-expanded="phase === 'open' && openPanel === 'books'"
          @click="togglePanel('books')"
          @keydown.enter.prevent="togglePanel('books')"
          @keydown.space.prevent="togglePanel('books')"
        >
          <p>{{ fmt(data.books.onLoan) }} on loan</p>
          <p>{{ tileHint('books') }}</p>
        </StatTile>

        <StatTile
          v-if="!isHidden('classes')"
          ref="classesTile"
          class="clickable fadeable"
          :class="{
            grid__full: phase === 'open' && openPanel === 'classes',
            'is-faded': isFaded('classes') || classPhase !== 'list',
            'is-gone': classPhase === 'selected',
          }"
          color="lime"
          label="Classes"
          icon="class"
          :corner-icon="phase === 'open' && openPanel === 'classes' ? 'close' : 'chevron'"
          role="button"
          tabindex="0"
          :aria-expanded="phase === 'open' && openPanel === 'classes'"
          @click="togglePanel('classes')"
          @keydown.enter.prevent="togglePanel('classes')"
          @keydown.space.prevent="togglePanel('classes')"
        >
          <p>{{ tileHint('classes') }}</p>
        </StatTile>

        <StatTile
          v-if="!isHidden('students')"
          ref="studentsTile"
          class="clickable fadeable"
          :class="{
            grid__full: phase === 'open' && openPanel === 'students',
            'is-faded': isFaded('students') || studentPhase !== 'list',
            'is-gone': studentPhase === 'selected',
          }"
          color="blue"
          label="Students"
          icon="members"
          :corner-icon="phase === 'open' && openPanel === 'students' ? 'close' : 'chevron'"
          role="button"
          tabindex="0"
          :aria-expanded="phase === 'open' && openPanel === 'students'"
          @click="togglePanel('students')"
          @keydown.enter.prevent="togglePanel('students')"
          @keydown.space.prevent="togglePanel('students')"
        >
          <p>{{ tileHint('students') }}</p>
        </StatTile>
      </main>

      <div v-if="classPhase === 'selected' && studentPhase === 'list'" class="class-actions">
        <button type="button" :disabled="busy" @click="classDialog = 'edit'">Edit class</button>
        <button type="button" :disabled="busy" @click="classDialog = 'delete'">Delete class</button>
      </div>

      <TransitionGroup tag="ul" name="row" class="class-list" aria-label="Classes">
        <li v-if="showList && openPanel === 'classes' && classes.length === 0" key="empty" class="student-row">
          No classes yet
        </li>
        <li
          v-for="(c, i) in showList && openPanel === 'classes' ? classes : []"
          :key="c.id"
          :ref="(el) => (el ? rowEls.set(c.id, el as HTMLElement) : rowEls.delete(c.id))"
          class="class-row clickable fadeable"
          :class="{
            'is-faded': classPhase !== 'list' && isOther(c),
            'is-gone': (classPhase === 'selected' && isOther(c)) || studentPhase === 'selected',
            'student-faded': studentPhase !== 'list',
          }"
          :style="{ '--i': i }"
          role="button"
          tabindex="0"
          :aria-expanded="classPhase === 'selected' && selected?.id === c.id"
          @click="toggleClass(c)"
          @keydown.enter.prevent="toggleClass(c)"
          @keydown.space.prevent="toggleClass(c)"
        >
          <AppIcon name="class" :size="28" />
          <div class="class-row__main">
            <strong>{{ c.name }}</strong>
          </div>
          <div class="class-row__meta">
            <span>{{ plural(c.students, 'student') }}</span>
          </div>
          <AppIcon
            :name="classPhase === 'selected' && selected?.id === c.id ? 'close' : 'chevron'"
            :size="18"
          />
        </li>
      </TransitionGroup>

      <label v-if="showList && openPanel === 'students' && studentPhase === 'list'" class="list-search">
        <span>Search students by name</span>
        <input v-model="studentSearch" type="search" placeholder="Search students by name" />
      </label>

      <TransitionGroup
        tag="ul"
        name="row"
        class="class-list"
        :aria-label="openPanel === 'students' ? 'Students' : selected ? `Students in ${selected.name}` : undefined"
      >
        <li v-if="showStudents && (studentsError || students.length === 0)" key="note" class="student-row">
          {{ studentsError ?? 'No students enrolled yet' }}
        </li>
        <li v-else-if="showList && openPanel === 'students' && visibleStudents.length === 0" key="all-note" class="student-row">
          {{ studentSearch.trim() ? 'No students match your search' : 'No students yet' }}
        </li>
        <li
          v-for="(s, i) in visibleStudents"
          :key="s.id"
          :ref="(el) => (el ? studentRowEls.set(s.id, el as HTMLElement) : studentRowEls.delete(s.id))"
          class="student-row clickable fadeable"
          :class="{
            'is-faded': studentPhase !== 'list' && selectedStudent?.id !== s.id,
            'is-gone': studentPhase === 'selected' && selectedStudent?.id !== s.id,
          }"
          :style="{ '--i': Math.min(i, 10) }"
          role="button"
          tabindex="0"
          :aria-expanded="studentPhase === 'selected' && selectedStudent?.id === s.id"
          @click="toggleStudent(s)"
          @keydown.enter.prevent="toggleStudent(s)"
          @keydown.space.prevent="toggleStudent(s)"
        >
          <AppIcon name="members" :size="22" />
          <span class="student-row__name">{{ s.name }}</span>
          <span
            v-if="s.onLoan > 0"
            class="student-row__loans"
            role="img"
            :aria-label="`${plural(s.onLoan, 'book')} on loan`"
            :title="`${plural(s.onLoan, 'book')} on loan`"
          >
            <span aria-hidden="true">{{ s.onLoan }}</span>
            <AppIcon name="book" :size="20" />
          </span>
          <AppIcon :name="studentPhase === 'selected' && selectedStudent?.id === s.id ? 'close' : 'chevron'" :size="18" />
        </li>
      </TransitionGroup>

      <Transition name="row">
        <section v-if="showStudentDetail" class="student-detail" aria-label="Student details">
          <p v-if="studentError" class="student-row" role="alert">{{ studentError }}</p>
          <template v-else-if="studentDetail">
            <div class="class-actions">
              <button type="button" :disabled="busy" @click="studentDialog = 'edit'">Edit student</button>
              <button type="button" :disabled="busy" @click="assignBooksDialog = true">Assign books</button>
              <button type="button" :disabled="busy" @click="studentDialog = 'delete'">Delete student</button>
            </div>
            <div class="student-info">
              <h2>Student information</h2>
              <p><strong>Notes:</strong> {{ studentDetail.notes || 'None' }}</p>
              <p><strong>Classes:</strong> {{ studentDetail.classes.map((c) => c.name).join(', ') || 'None' }}</p>
            </div>
            <h2 class="history-heading">Borrowing history</h2>
            <ul class="class-list" aria-label="Borrowing history">
              <li v-if="studentDetail.loans.length === 0" class="student-row">No borrowing history yet</li>
              <li v-for="loan in studentDetail.loans" :key="loan.id" class="class-row class-row--book">
                <AppIcon name="book" :size="28" />
                <div class="class-row__main">
                  <strong>{{ loan.title }}</strong>
                  <span>{{ loan.author || 'Author not specified' }}</span>
                  <span>Borrowed {{ date(loan.borrowedAt) }} · Due {{ date(loan.dueOn) }}</span>
                  <span>{{ loan.returnedAt ? `Returned ${date(loan.returnedAt)}` : 'On loan' }}</span>
                </div>
              </li>
            </ul>
          </template>
        </section>
      </Transition>

      <label v-if="showList && openPanel === 'books' && bookPhase === 'list'" class="list-search">
        <span>Search books by name</span>
        <input v-model="bookSearch" type="search" placeholder="Search books by name" />
      </label>

      <TransitionGroup tag="ul" name="row" class="class-list" aria-label="Books">
        <li v-if="showList && openPanel === 'books' && visibleBooks.length === 0" key="empty" class="student-row">
          {{ bookSearch.trim() ? 'No books match your search' : 'No books yet' }}
        </li>
        <li
          v-for="(b, i) in visibleBooks"
          :key="b.id"
          :ref="(el) => (el ? bookRowEls.set(b.id, el as HTMLElement) : bookRowEls.delete(b.id))"
          class="class-row class-row--book clickable fadeable"
          :class="{
            'is-faded': bookPhase !== 'list' && selectedBook?.id !== b.id,
            'is-gone': bookPhase === 'selected' && selectedBook?.id !== b.id,
          }"
          :style="{ '--i': Math.min(i, 10) }"
          role="button"
          tabindex="0"
          :aria-expanded="bookPhase === 'selected' && selectedBook?.id === b.id"
          @click="toggleBook(b)"
          @keydown.enter.prevent="toggleBook(b)"
          @keydown.space.prevent="toggleBook(b)"
        >
          <AppIcon name="book" :size="28" />
          <div class="class-row__main">
            <strong>{{ b.title }}</strong>
            <span>{{ b.author || 'Author not specified' }}</span>
          </div>
          <div class="class-row__meta">
            <span>{{ b.onLoan ? `Loaned to ${b.loanedTo || 'unknown borrower'}` : 'Available' }}</span>
          </div>
          <AppIcon :name="bookPhase === 'selected' && selectedBook?.id === b.id ? 'close' : 'chevron'" :size="18" />
        </li>
      </TransitionGroup>

      <Transition name="row">
        <section v-if="showBookDetail" class="student-detail" aria-label="Book details">
          <p v-if="bookError" class="student-row" role="alert">{{ bookError }}</p>
          <template v-else-if="bookDetail">
            <div class="class-actions">
              <button type="button" :disabled="busy" @click="bookDialog = 'edit'">Edit book</button>
              <button
                type="button"
                :disabled="busy || bookDetail.loans.length > 0"
                :title="bookDetail.loans.length > 0 ? 'Books with loan history cannot be deleted' : undefined"
                @click="bookDialog = 'delete'"
              >Delete book</button>
            </div>
            <div class="student-info">
              <h2>Book information</h2>
              <p><strong>Status:</strong> {{ bookDetail.onLoan ? `Loaned to ${bookDetail.loanedTo || 'unknown borrower'}` : 'Available' }}</p>
            </div>
            <h2 class="history-heading">Loan history</h2>
            <p v-if="bookReturnError" class="student-row" role="alert">{{ bookReturnError }}</p>
            <ul class="class-list" aria-label="Loan history">
              <li v-if="bookDetail.loans.length === 0" class="student-row">No loan history yet</li>
              <li v-for="loan in bookDetail.loans" :key="loan.id" class="class-row class-row--book">
                <AppIcon name="members" :size="28" />
                <div class="class-row__main">
                  <strong>{{ loan.student ?? 'Deleted student' }}</strong>
                  <span>Borrowed {{ date(loan.borrowedAt) }} · Due {{ date(loan.dueOn) }}</span>
                  <span>{{ loan.returnedAt ? `Returned ${date(loan.returnedAt)}` : 'On loan' }}</span>
                </div>
                <button
                  v-if="!loan.returnedAt"
                  type="button"
                  class="loan-return"
                  :disabled="returningLoanId !== null"
                  :aria-label="`Mark ${loan.student ?? 'this loan'} as returned`"
                  @click="returnBookLoan(loan.id)"
                >
                  <span aria-hidden="true">✓</span>
                  {{ returningLoanId === loan.id ? 'Returning…' : 'Return' }}
                </button>
              </li>
            </ul>
          </template>
        </section>
      </Transition>
    </template>

    <AddMenu @select="addTarget = $event" />
    <AddDialog
      v-if="addTarget"
      :key="addTarget"
      :target="addTarget"
      @close="addTarget = null"
      @saved="onSaved"
    />
    <ClassDialog
      v-if="classDialog && selected"
      :key="`${selected.id}-${classDialog}`"
      :school-class="selected"
      :mode="classDialog"
      @close="classDialog = null"
      @updated="onClassUpdated"
      @deleted="onClassDeleted"
    />
    <StudentDialog
      v-if="studentDialog && studentDetail"
      :key="`${studentDetail.id}-${studentDialog}`"
      :student="studentDetail"
      :mode="studentDialog"
      @close="studentDialog = null"
      @updated="onStudentUpdated"
      @deleted="onStudentDeleted"
    />
    <BookDialog
      v-if="bookDialog && selectedBook && bookDetail"
      :key="`${selectedBook.id}-${bookDialog}`"
      :book="selectedBook"
      :mode="bookDialog"
      :has-loan-history="bookDetail.loans.length > 0"
      @close="bookDialog = null"
      @updated="onBookUpdated"
      @deleted="onBookDeleted"
    />
    <AssignBooksDialog
      v-if="assignBooksDialog && studentDetail"
      :student="studentDetail"
      @close="assignBooksDialog = false"
      @assigned="onStudentBooksAssigned"
    />
    <Transition name="toast">
      <p v-if="toast" class="toast" role="status">{{ toast }}</p>
    </Transition>
  </div>
</template>

<style scoped lang="scss">
@use '../styles/tokens' as *;

.dashboard {
  max-width: 30rem;
  margin: 0 auto;
  padding: 1.25rem 1rem 6rem; // room so the add button never covers the last tile

  @media (min-width: 900px) {
    max-width: 60rem;
  }
}

.topbar {
  // Title stays centred; the side columns keep it clear of the Log out button.
  display: grid;
  grid-template-columns: 1fr auto 1fr;
  align-items: center;
  gap: 0.5rem;

  .brand {
    grid-column: 2;
  }

  &__logout {
    grid-column: 3;
    justify-self: end;
    white-space: nowrap;
    padding: 0.3rem 0.8rem;
    border: 2px solid $paper;
    border-radius: 999px;
    background: transparent;
    color: $paper;
    font-size: 0.75rem;
    font-weight: 700;

    &:focus-visible {
      outline: 3px solid $paper;
      outline-offset: 2px;
    }
  }
}

.brand {
  margin: 0;
  font-size: 1.5rem;
  font-style: italic;
  font-weight: 800;
  color: $pink;
  letter-spacing: -0.01em;
}

.greeting {
  margin: 1rem 0 1.25rem;
  font-size: 0.85rem;
  line-height: 1.5;
  opacity: 0.9;
}

.status {
  color: $pink;

  &__retry {
    margin-left: 0.25rem;
    padding: 0.2rem 0.7rem;
    border: none;
    border-radius: 999px;
    background: $yellow;
    color: $ink;
    font-weight: 700;
  }
}

.home-bar {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  width: 100%;
  margin: 0 0 0.75rem;
  padding: 0.5rem 1rem;
  border: 2px solid $ink;
  border-radius: $radius;
  background: #fff;
  color: $ink;
  font-size: 0.9rem;
  font-weight: 700;

  &:focus-visible {
    outline: 3px solid $paper;
    outline-offset: 3px;
  }
}

.home-bar-enter-active,
.home-bar-leave-active {
  transition: opacity 0.25s ease, transform 0.25s ease;
}

.home-bar-enter-from,
.home-bar-leave-to {
  opacity: 0;
  transform: translateY(-12px);
}

.grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.75rem;

  @media (min-width: 900px) {
    grid-template-columns: repeat(4, 1fr);
  }

  &__wide {
    grid-column: span 2;
  }

  &__full {
    grid-column: 1 / -1;
  }
}

// ---- Classes drill-down ----

.fadeable {
  transition: opacity 0.25s ease, transform 0.15s ease;

  &.is-faded {
    opacity: 0;
    pointer-events: none;
  }

  // Taken out of the layout without a leave animation (it's already invisible).
  &.is-gone {
    display: none;
  }

  &.student-faded {
    opacity: 0;
    pointer-events: none;
  }
}

.student-row {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  width: 100%;
  padding: 0.75rem 1rem;
  border: 2px solid $ink;
  border-radius: $radius;
  background: #fff;
  color: #000;
  font-size: 0.9rem;
  font-weight: 600;

  &__name { flex: 1; }
  &__loans { display: flex; align-items: center; gap: 0.25rem; color: #285d38; }
}

.list-search {
  display: grid;
  gap: 0.35rem;
  margin-top: 0.75rem;
  font-size: 0.85rem;
  font-weight: 600;

  input {
    width: 100%;
    padding: 0.75rem 1rem;
    border: 2px solid $ink;
    border-radius: $radius;
    background: #fff;
    color: $ink;
    font: inherit;
  }
}

.student-info {
  margin-top: 0.75rem;
  padding: 1rem;
  border: 2px solid $ink;
  border-radius: $radius;
  background: #fff;
  color: $ink;

  h2 { margin: 0 0 0.5rem; font-size: 1rem; }
  p { margin: 0.25rem 0; font-size: 0.85rem; }
}

.history-heading { margin: 1rem 0 0; font-size: 1rem; }

.clickable {
  cursor: pointer;

  &:focus-visible {
    outline: 3px solid $paper;
    outline-offset: 3px;
  }
}

.class-list {
  display: grid;
  gap: 0.6rem;
  margin: 0.75rem 0 0;
  padding: 0;
  list-style: none;
}

.class-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.5rem;
  margin-top: 0.75rem;

  button {
    padding: 0.45rem 0.85rem;
    border: 2px solid $ink;
    border-radius: 999px;
    background: #fff;
    color: $ink;
    font-weight: 700;

    &:focus-visible {
      outline: 3px solid $paper;
      outline-offset: 3px;
    }

    &:disabled {
      opacity: 0.6;
      cursor: progress;
    }
  }
}

.class-row {
  display: flex;
  align-items: center;
  gap: 0.85rem;
  width: 100%;
  padding: 0.85rem 1rem;
  border: 2px solid $ink;
  border-radius: $radius;
  background: $baby-blue;
  color: #000;

  &__main,
  &__meta {
    display: flex;
    flex-direction: column;
    gap: 0.15rem;
    font-size: 0.8rem;
  }

  &__main {
    flex: 1;
    min-width: 0;

    strong {
      font-size: 0.95rem;
    }
  }

  &__meta {
    text-align: right;
    white-space: nowrap;
  }

  &--book {
    background: $green;
  }
}

.loan-return {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  padding: 0.4rem 0.7rem;
  border: 2px solid #1b5e20;
  border-radius: 999px;
  background: #2e7d32;
  color: #fff;
  font: inherit;
  font-size: 0.8rem;
  font-weight: 700;
  white-space: nowrap;

  span {
    font-size: 1.1rem;
    line-height: 1;
  }

  &:focus-visible {
    outline: 3px solid $ink;
    outline-offset: 2px;
  }

  &:disabled {
    opacity: 0.6;
    cursor: progress;
  }
}

// Rows slide down one after another; they leave together.
.row-enter-active {
  transition: opacity 0.35s ease, transform 0.35s cubic-bezier(0.2, 0.8, 0.2, 1);
  transition-delay: calc(var(--i) * 60ms);
}

.row-leave-active {
  transition: opacity 0.2s ease, transform 0.2s ease;
}

.row-enter-from,
.row-leave-to {
  opacity: 0;
  transform: translateY(-16px);
}

@media (prefers-reduced-motion: reduce) {
  .row-enter-active,
  .row-leave-active,
  .home-bar-enter-active,
  .home-bar-leave-active,
  .fadeable {
    transition: none;
  }
}

.hero {
  &__stats {
    display: grid;
    grid-template-columns: 1fr;
    gap: 0.75rem;
  }

  &__value {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 2rem;
    font-weight: 500;
    line-height: 1;
    margin-bottom: 0.4rem;
  }

  &__footer {
    margin-top: 0.75rem !important;
    font-weight: 600;
  }
}

.dots {
  display: flex;
  justify-content: center;
  gap: 0.35rem;
  margin-top: 0.75rem;

  &__dot {
    width: 0.45rem;
    height: 0.45rem;
    padding: 0;
    border: none;
    border-radius: 50%;
    background: rgba($ink, 0.3);

    &--active {
      background: $ink;
    }
  }
}

.toast {
  position: fixed;
  left: 50%;
  bottom: 1.6rem;
  z-index: 20;
  margin: 0;
  padding: 0.6rem 1.1rem;
  border: 2px solid $ink;
  border-radius: 999px;
  background: $green;
  color: $ink;
  font-size: 0.85rem;
  font-weight: 700;
  transform: translateX(-50%);
  box-shadow: 0 6px 16px rgba(0, 0, 0, 0.35);
}

.toast-enter-active,
.toast-leave-active {
  transition: opacity 0.2s ease, transform 0.2s ease;
}

.toast-enter-from,
.toast-leave-to {
  opacity: 0;
  transform: translate(-50%, 8px);
}
</style>
