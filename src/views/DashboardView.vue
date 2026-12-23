<script setup lang="ts">
import { computed, nextTick, onMounted, ref, type ComponentPublicInstance } from 'vue'
import AppIcon from '../components/AppIcon.vue'
import StatTile from '../components/StatTile.vue'
import AddMenu, { type AddTarget } from '../components/AddMenu.vue'
import AddDialog from '../components/AddDialog.vue'
import { logout } from '../api/auth'
import { session } from '../auth'
import { fetchDashboard, type ClassSummary, type DashboardData } from '../api/dashboard'
import {
  fetchBooks,
  fetchClasses,
  fetchStudents,
  type BookItem,
  type ClassItem,
  type Student,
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
}

const compact = new Intl.NumberFormat('en', { notation: 'compact', maximumFractionDigits: 1 })
const fmt = (n: number) => compact.format(n)
const plural = (n: number, word: string) => `${n} ${word}${n === 1 ? '' : 's'}`
const time = (c: ClassSummary) =>
  new Date(c.startsAt).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' })
const when = (iso: string | null) =>
  iso
    ? new Date(iso).toLocaleString([], { weekday: 'short', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' })
    : 'Not scheduled'
const errorText = (e: unknown, fallback: string) => (e instanceof Error ? e.message : fallback)

const greeting = computed(() => {
  const d = data.value
  if (!d) return ''
  const weekday = new Date().toLocaleDateString([], { weekday: 'long' })
  const overdue =
    d.overdue.count === 0
      ? 'No books are overdue'
      : `${plural(d.overdue.count, 'book')} ${d.overdue.count === 1 ? 'is' : 'are'} overdue`
  const next = d.today.nextClass
  const classes = next
    ? `${next.name} starts at ${time(next)}.`
    : 'No more classes today.'
  return `Hi ${session.value?.user.name ?? 'there'}, it's ${weekday}. ${overdue}. ${classes}`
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
      classes: d.today.classes,
      classesNote: `${d.today.classesUpcoming} still to start`,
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
      classes: d.week.classes,
      classesNote: d.week.attendancePct === null ? 'No attendance yet' : `${d.week.attendancePct}% attendance`,
      footer: d.week.topGenre
        ? `${d.week.topGenre} had the most loans this week`
        : 'No loans this week',
    },
  ]
})

// ---- Classes / Books drill-down ------------------------------------------
// closed: normal dashboard · fading: other tiles transparent · open: only the chosen tile + its list
type Panel = 'classes' | 'books'
type Phase = 'closed' | 'fading' | 'open'
const openPanel = ref<Panel | null>(null)
const phase = ref<Phase>('closed')
const showList = ref(false)
const busy = ref(false)
const classesTile = ref<ComponentPublicInstance | null>(null)
const booksTile = ref<ComponentPublicInstance | null>(null)

// Live list data, fetched each time a tile opens.
const classes = ref<ClassItem[]>([])
const books = ref<BookItem[]>([])
const listLoading = ref(false)
const listError = ref<string | null>(null)
let listToken = 0 // bumped on every load/close so a slow, stale response is ignored

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
const FADE_MS = reduceMotion ? 0 : 250
const SLIDE_MS = reduceMotion ? 0 : 450
const LIST_LEAVE_MS = reduceMotion ? 0 : 200
const wait = (ms: number) => new Promise((resolve) => setTimeout(resolve, ms))

const tileEl = (p: Panel) =>
  ((p === 'classes' ? classesTile : booksTile).value?.$el as HTMLElement | undefined)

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
    } else {
      const rows = await fetchBooks()
      if (token === listToken) books.value = rows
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
  if (busy.value) return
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
            <div class="hero__stat">
              <div class="hero__value">
                <AppIcon name="class" :size="34" />
                <span>{{ fmt(highlights[slide].classes) }}</span>
              </div>
              <p>Classes held<br />{{ highlights[slide].classesNote }}</p>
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
          :class="{ grid__full: phase === 'open' && openPanel === 'books', 'is-faded': isFaded('books') }"
          color="green"
          label="Books"
          icon="book"
          :value="fmt(data.books.copies)"
          :corner-icon="phase === 'open' && openPanel === 'books' ? 'close' : 'chevron'"
          role="button"
          tabindex="0"
          :aria-expanded="phase === 'open' && openPanel === 'books'"
          @click="togglePanel('books')"
          @keydown.enter.prevent="togglePanel('books')"
          @keydown.space.prevent="togglePanel('books')"
        >
          <p>{{ fmt(data.books.onLoan) }} on loan<br />{{ fmt(data.books.onShelves) }} on the shelves</p>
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
          v-if="!isHidden()"
          class="grid__full fadeable"
          :class="{ 'is-faded': isFaded() }"
          color="pink"
          label="Overdue alert"
          icon="overdue"
          :value="fmt(data.overdue.count)"
        >
          <p v-if="data.overdue.count === 0">All books are on time</p>
          <p v-else>
            <template v-for="g in data.overdue.byGenre" :key="g.genre">
              {{ plural(g.count, `${g.genre} book`) }}<br />
            </template>
          </p>
        </StatTile>
      </main>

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
            'is-gone': classPhase === 'selected' && isOther(c),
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
            <span>{{ c.teacher ?? 'No teacher yet' }}</span>
          </div>
          <div class="class-row__meta">
            <span>{{ when(c.startsAt) }}</span>
            <span>{{ plural(c.students, 'student') }}</span>
          </div>
          <AppIcon
            :name="classPhase === 'selected' && selected?.id === c.id ? 'close' : 'chevron'"
            :size="18"
          />
        </li>
      </TransitionGroup>

      <TransitionGroup
        tag="ul"
        name="row"
        class="class-list"
        :aria-label="selected ? `Students in ${selected.name}` : undefined"
      >
        <li v-if="showStudents && (studentsError || students.length === 0)" key="note" class="student-row">
          {{ studentsError ?? 'No students enrolled yet' }}
        </li>
        <li
          v-for="(s, i) in showStudents ? students : []"
          :key="s.id"
          class="student-row"
          :style="{ '--i': Math.min(i, 10) }"
        >
          <AppIcon name="members" :size="22" />
          <span>{{ s.name }}</span>
        </li>
      </TransitionGroup>

      <TransitionGroup tag="ul" name="row" class="class-list" aria-label="Books">
        <li v-if="showList && openPanel === 'books' && books.length === 0" key="empty" class="student-row">
          No books yet
        </li>
        <li
          v-for="(b, i) in showList && openPanel === 'books' ? books : []"
          :key="b.id"
          class="class-row class-row--book"
          :style="{ '--i': Math.min(i, 10) }"
        >
          <AppIcon name="book" :size="28" />
          <div class="class-row__main">
            <strong>{{ b.title }}</strong>
            <span>{{ b.author }} · {{ b.genre }}</span>
          </div>
          <div class="class-row__meta">
            <span>{{ b.copies - b.onLoan }} of {{ b.copies }} in</span>
            <span>{{ b.onLoan }} on loan</span>
          </div>
        </li>
      </TransitionGroup>
    </template>

    <AddMenu @select="addTarget = $event" />
    <AddDialog
      v-if="addTarget"
      :key="addTarget"
      :target="addTarget"
      @close="addTarget = null"
      @saved="onSaved"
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
}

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
  .fadeable {
    transition: none;
  }
}

.hero {
  &__stats {
    display: grid;
    grid-template-columns: 1fr 1fr;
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
