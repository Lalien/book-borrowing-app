<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import AppModal from './AppModal.vue'
import type { AddTarget } from './AddMenu.vue'
import { createBook, createClass, createStudent, ValidationError } from '../api/create'
import { fetchBooks, fetchClasses, type BookItem, type ClassItem } from '../api/lists'

const props = defineProps<{ target: AddTarget }>()
const emit = defineEmits<{ close: []; saved: [message: string] }>()

interface Field {
  key: string
  label: string
  type: 'text' | 'number' | 'datetime-local' | 'textarea' | 'classes' | 'books'
  required?: boolean
  min?: number
  max?: number
  options?: string[] // suggestions shown in a datalist
  placeholder?: string
  half?: boolean // shares a row with the next half-width field
}

interface FormConfig {
  title: string
  submit: string
  fields: Field[]
  defaults: () => Record<string, string>
  save: (v: Record<string, string>) => Promise<unknown>
  done: (v: Record<string, string>) => string
}

const orNull = (s: string) => s.trim() || null

const forms: Record<AddTarget, FormConfig> = {
  books: {
    title: 'Add a book',
    submit: 'Add book',
    fields: [
      { key: 'title', label: 'Title', type: 'text', required: true },
      { key: 'author', label: 'Author', type: 'text', placeholder: 'Optional' },
    ],
    defaults: () => ({ title: '', author: '' }),
    save: (v) =>
      createBook({
        title: v.title.trim(),
        author: orNull(v.author),
      }),
    done: (v) => `Added “${v.title.trim()}”`,
  },
  students: {
    title: 'Add a student',
    submit: 'Add student',
    fields: [
      { key: 'name', label: 'Full name', type: 'text', required: true },
      { key: 'notes', label: 'Notes', type: 'textarea', placeholder: 'Optional' },
      { key: 'class_ids', label: 'Classes', type: 'classes', required: true },
      { key: 'book_ids', label: 'Books to lend', type: 'books' },
    ],
    defaults: () => ({ name: '', notes: '', class_ids: '', book_ids: '' }),
    save: (v) => createStudent({
      name: v.name.trim(),
      notes: orNull(v.notes),
      class_ids: v.class_ids.split(',').filter(Boolean).map(Number),
      book_ids: v.book_ids.split(',').filter(Boolean).map(Number),
    }),
    done: (v) => `Added ${v.name.trim()}`,
  },
  classes: {
    title: 'Add a class',
    submit: 'Add class',
    fields: [
      { key: 'name', label: 'Class name', type: 'text', required: true },
      { key: 'description', label: 'Description', type: 'textarea', placeholder: 'Optional' },
    ],
    defaults: () => ({ name: '', description: '' }),
    save: (v) =>
      createClass({
        name: v.name.trim(),
        description: orNull(v.description),
      }),
    done: (v) => `Added ${v.name.trim()}`,
  },
}

const form = computed(() => forms[props.target])
const values = reactive<Record<string, string>>(form.value.defaults())
const errors = ref<Record<string, string>>({})
const formError = ref<string | null>(null)
const saving = ref(false)
const formEl = ref<HTMLFormElement | null>(null)
const classes = ref<ClassItem[]>([])
const books = ref<BookItem[]>([])
const classSearch = ref('')
const bookSearch = ref('')
const classesLoading = ref(false)
const booksLoading = ref(false)
const classPickerEl = ref<HTMLElement | null>(null)
const bookPickerEl = ref<HTMLElement | null>(null)
const classPickerOpen = ref(false)
const bookPickerOpen = ref(false)

const selectedClassIds = computed(() =>
  (values.class_ids || '').split(',').filter(Boolean).map(Number),
)
const selectedClasses = computed(() =>
  classes.value.filter((item) => selectedClassIds.value.includes(item.id)),
)
const filteredClasses = computed(() => {
  const query = classSearch.value.trim().toLowerCase()
  return classes.value
    .filter((item) => !selectedClassIds.value.includes(item.id))
    .filter((item) => !query || item.name.toLowerCase().includes(query))
    .slice(0, 8)
})
const selectedBookIds = computed(() =>
  (values.book_ids || '').split(',').filter(Boolean).map(Number),
)
const selectedBooks = computed(() =>
  books.value.filter((item) => selectedBookIds.value.includes(item.id)),
)
const filteredBooks = computed(() => {
  const query = bookSearch.value.trim().toLowerCase()
  return books.value
    .filter((item) => item.onLoan === 0)
    .filter((item) => !selectedBookIds.value.includes(item.id))
    .filter((item) => !query || item.title.toLowerCase().includes(query))
    .slice(0, 8)
})

onMounted(() => formEl.value?.querySelector<HTMLElement>('input, textarea')?.focus())
onMounted(() => document.addEventListener('click', closeClassPickerOnOutsideClick))
onBeforeUnmount(() => document.removeEventListener('click', closeClassPickerOnOutsideClick))

if (props.target === 'students') {
  classesLoading.value = true
  fetchClasses()
    .then((items) => { classes.value = items })
    .catch((e) => { formError.value = e instanceof Error ? e.message : 'Could not load classes' })
    .finally(() => { classesLoading.value = false })
  booksLoading.value = true
  fetchBooks()
    .then((items) => { books.value = items })
    .catch((e) => { formError.value = e instanceof Error ? e.message : 'Could not load books' })
    .finally(() => { booksLoading.value = false })
}

function selectClass(id: number) {
  values.class_ids = [...selectedClassIds.value, id].join(',')
  classSearch.value = ''
  classPickerOpen.value = false
  errors.value.class_ids = ''
}

function removeClass(id: number) {
  values.class_ids = selectedClassIds.value.filter((classId) => classId !== id).join(',')
}

function selectBook(id: number) {
  values.book_ids = [...selectedBookIds.value, id].join(',')
  bookSearch.value = ''
  bookPickerOpen.value = false
}

function removeBook(id: number) {
  values.book_ids = selectedBookIds.value.filter((bookId) => bookId !== id).join(',')
}

function closeClassPickerOnOutsideClick(event: MouseEvent) {
  const target = event.target as Node
  if (!classPickerEl.value?.contains(target)) classPickerOpen.value = false
  if (!bookPickerEl.value?.contains(target)) bookPickerOpen.value = false
}

function closeClassPickerOnFocusOut(event: FocusEvent) {
  const nextTarget = event.relatedTarget as Node | null
  if (!classPickerEl.value?.contains(nextTarget)) classPickerOpen.value = false
}

function closeBookPickerOnFocusOut(event: FocusEvent) {
  const nextTarget = event.relatedTarget as Node | null
  if (!bookPickerEl.value?.contains(nextTarget)) bookPickerOpen.value = false
}

if (props.target === 'students') {
  classesLoading.value = true
  fetchClasses()
    .then((items) => { classes.value = items })
    .catch((e) => { formError.value = e instanceof Error ? e.message : 'Could not load classes' })
    .finally(() => { classesLoading.value = false })
}

function selectClass(id: number) {
  values.class_ids = [...selectedClassIds.value, id].join(',')
  classSearch.value = ''
  errors.value.class_ids = ''
}

function removeClass(id: number) {
  values.class_ids = selectedClassIds.value.filter((classId) => classId !== id).join(',')
}

async function submit() {
  if (saving.value) return
  if (props.target === 'students' && selectedClassIds.value.length === 0) {
    errors.value = { class_ids: 'Select at least one class' }
    return
  }
  saving.value = true
  errors.value = {}
  formError.value = null
  try {
    await form.value.save(values)
    emit('saved', form.value.done(values))
  } catch (e) {
    if (e instanceof ValidationError) {
      errors.value = Object.fromEntries(Object.entries(e.fields).map(([k, m]) => [k, m[0]]))
      await nextTick()
      formEl.value?.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus()
    } else {
      formError.value = e instanceof Error ? e.message : 'Could not save'
    }
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <AppModal :title="form.title" @close="emit('close')">
    <form ref="formEl" class="form" @submit.prevent="submit">
      <div
        v-for="f in form.fields"
        :key="f.key"
        class="field"
        :class="{ 'field--half': f.half }"
      >
        <label :for="`add-${f.key}`">
          {{ f.label }}<span v-if="f.required" class="field__req" aria-hidden="true">*</span>
        </label>
        <textarea
          v-if="f.type === 'textarea'"
          :id="`add-${f.key}`"
          v-model="values[f.key]"
          rows="3"
          :placeholder="f.placeholder"
          :aria-invalid="!!errors[f.key]"
          :aria-describedby="errors[f.key] ? `add-${f.key}-error` : undefined"
        />
        <div
          v-else-if="f.type === 'classes'"
          ref="classPickerEl"
          class="class-picker"
          :class="{ 'class-picker--open': classPickerOpen }"
          @focusout="closeClassPickerOnFocusOut"
        >
          <div class="class-picker__selected" aria-live="polite">
            <span v-for="item in selectedClasses" :key="item.id" class="class-chip">
              {{ item.name }}
              <button type="button" :aria-label="`Remove ${item.name}`" @click="removeClass(item.id)">×</button>
            </span>
            <span v-if="!selectedClasses.length && !classesLoading" class="class-picker__empty">No classes selected</span>
          </div>
          <input
            :id="`add-${f.key}`"
            v-model="classSearch"
            type="text"
            role="combobox"
            aria-autocomplete="list"
            :aria-expanded="classPickerOpen && filteredClasses.length > 0"
            :aria-controls="`add-${f.key}-options`"
            :aria-invalid="!!errors[f.key]"
            :aria-describedby="errors[f.key] ? `add-${f.key}-error` : undefined"
            placeholder="Search classes by name"
            @click="classPickerOpen = true"
          />
          <div v-if="classPickerOpen && filteredClasses.length" :id="`add-${f.key}-options`" class="class-picker__options" role="listbox">
            <button
              v-for="item in filteredClasses"
              :key="item.id"
              type="button"
              role="option"
              @click="selectClass(item.id)"
            >{{ item.name }}</button>
          </div>
        </div>
        <div
          v-else-if="f.type === 'books'"
          ref="bookPickerEl"
          class="class-picker"
          :class="{ 'class-picker--open': bookPickerOpen }"
          @focusout="closeBookPickerOnFocusOut"
        >
          <div class="class-picker__selected" aria-live="polite">
            <span v-for="item in selectedBooks" :key="item.id" class="class-chip">
              {{ item.title }}
              <button type="button" :aria-label="`Remove ${item.title}`" @click="removeBook(item.id)">×</button>
            </span>
            <span v-if="!selectedBooks.length && !booksLoading" class="class-picker__empty">No books selected</span>
          </div>
          <input
            :id="`add-${f.key}`"
            v-model="bookSearch"
            type="text"
            role="combobox"
            aria-autocomplete="list"
            :aria-expanded="bookPickerOpen && filteredBooks.length > 0"
            :aria-controls="`add-${f.key}-options`"
            placeholder="Search books by title"
            @click="bookPickerOpen = true"
          />
          <div v-if="bookPickerOpen && filteredBooks.length" :id="`add-${f.key}-options`" class="class-picker__options" role="listbox">
            <button
              v-for="item in filteredBooks"
              :key="item.id"
              type="button"
              role="option"
              @click="selectBook(item.id)"
            >{{ item.title }}</button>
          </div>
        </div>
        <input
          v-else
          :id="`add-${f.key}`"
          v-model="values[f.key]"
          :type="f.type"
          :required="f.required"
          :min="f.min"
          :max="f.max"
          :list="f.options ? `add-${f.key}-options` : undefined"
          :placeholder="f.placeholder"
          :aria-invalid="!!errors[f.key]"
          :aria-describedby="errors[f.key] ? `add-${f.key}-error` : undefined"
        />
        <datalist v-if="f.options" :id="`add-${f.key}-options`">
          <option v-for="o in f.options" :key="o" :value="o" />
        </datalist>
        <p v-if="errors[f.key]" :id="`add-${f.key}-error`" class="field__error">{{ errors[f.key] }}</p>
      </div>

      <p v-if="formError" class="form__error" role="alert">{{ formError }}</p>

      <div class="form__actions">
        <button type="button" class="btn btn--ghost" @click="emit('close')">Cancel</button>
        <button type="submit" class="btn btn--primary" :disabled="saving">
          {{ saving ? 'Saving…' : form.submit }}
        </button>
      </div>
    </form>
  </AppModal>
</template>

<style scoped lang="scss">
@use '../styles/tokens' as *;

.form {
  display: flex;
  flex-wrap: wrap;
  gap: 0.85rem 0.75rem;

  &__error {
    flex-basis: 100%;
    margin: 0;
    color: #b3261e;
    font-size: 0.85rem;
  }

  &__actions {
    flex-basis: 100%;
    display: flex;
    justify-content: flex-end;
    gap: 0.5rem;
    margin-top: 0.4rem;
  }
}

.field {
  flex: 1 1 100%;
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
  min-width: 0;

  &--half {
    flex-basis: calc(50% - 0.375rem);
  }

  label {
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
  }

  &__req {
    margin-left: 0.15rem;
    color: #b3261e;
  }

  input,
  textarea {
    width: 100%;
    padding: 0.6rem 0.75rem;
    border: 2px solid $ink;
    border-radius: 12px;
    background: #fff;
    color: $ink;
    font: inherit;
    font-size: 0.95rem;

    &:focus-visible {
      outline: 3px solid $baby-blue;
      outline-offset: 1px;
    }

    &[aria-invalid='true'] {
      border-color: #b3261e;
    }
  }

  textarea {
    resize: vertical;
  }

  .class-picker {
    position: relative;

    &__selected {
      display: flex;
      flex-wrap: wrap;
      gap: 0.35rem;
      margin-bottom: 0.4rem;
    }

    &__empty {
      color: #666;
      font-size: 0.85rem;
    }

    &__options {
      position: absolute;
      z-index: 2;
      top: 100%;
      right: 0;
      left: 0;
      display: grid;
      max-height: min(18rem, calc(100vh - 10rem));
      overflow: hidden;
      overflow-y: auto;
      border: 2px solid $ink;
      border-top: 0;
      border-radius: 0 0 10px 10px;
      background: #fff;

      button {
        padding: 0.6rem 0.75rem;
        border: 0;
        background: #fff;
        color: $ink;
        font: inherit;
        text-align: left;

        &:hover,
        &:focus-visible {
          background: $baby-blue;
        }
      }
    }

    &--open > input {
      border-bottom-left-radius: 0;
      border-bottom-right-radius: 0;
    }
  }

  .class-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    padding: 0.25rem 0.55rem;
    border-radius: 999px;
    background: $baby-blue;
    font-size: 0.85rem;

    button {
      padding: 0;
      border: 0;
      background: transparent;
      color: $ink;
      cursor: pointer;
      font-size: 1rem;
      line-height: 1;
    }
  }

  &__error {
    margin: 0;
    color: #b3261e;
    font-size: 0.8rem;
  }
}

.btn {
  padding: 0.6rem 1.1rem;
  border: 2px solid $ink;
  border-radius: 999px;
  font-weight: 700;

  &--ghost {
    background: transparent;
    color: $ink;
  }

  &--primary {
    background: $yellow;
    color: $ink;

    &:disabled {
      opacity: 0.6;
      cursor: progress;
    }
  }

  &:focus-visible {
    outline: 3px solid $baby-blue;
    outline-offset: 2px;
  }
}
</style>
