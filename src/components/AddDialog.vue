<script setup lang="ts">
import { computed, nextTick, onMounted, reactive, ref } from 'vue'
import AppModal from './AppModal.vue'
import type { AddTarget } from './AddMenu.vue'
import { createBook, createClass, createStudent, ValidationError } from '../api/create'

const props = defineProps<{ target: AddTarget }>()
const emit = defineEmits<{ close: []; saved: [message: string] }>()

interface Field {
  key: string
  label: string
  type: 'text' | 'number' | 'datetime-local' | 'textarea'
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

const pad = (n: number) => String(n).padStart(2, '0')
const localDate = (d: Date) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
const nextHour = () => {
  const d = new Date()
  d.setHours(d.getHours() + 1, 0, 0, 0)
  return `${localDate(d)}T${pad(d.getHours())}:00`
}
const orNull = (s: string) => s.trim() || null

const GENRES = ['Biography', 'Children', 'Fiction', 'History', 'Poetry', 'Science', 'Self-help']

const forms: Record<AddTarget, FormConfig> = {
  books: {
    title: 'Add a book',
    submit: 'Add book',
    fields: [
      { key: 'title', label: 'Title', type: 'text', required: true },
      { key: 'author', label: 'Author', type: 'text', required: true },
      { key: 'genre', label: 'Genre', type: 'text', required: true, options: GENRES, half: true },
      { key: 'total_copies', label: 'Copies', type: 'number', required: true, min: 1, max: 999, half: true },
    ],
    defaults: () => ({ title: '', author: '', genre: '', total_copies: '1' }),
    save: (v) =>
      createBook({
        title: v.title.trim(),
        author: v.author.trim(),
        genre: v.genre.trim(),
        total_copies: Number(v.total_copies),
      }),
    done: (v) => `Added “${v.title.trim()}”`,
  },
  students: {
    title: 'Add a student',
    submit: 'Add student',
    fields: [
      { key: 'name', label: 'Full name', type: 'text', required: true },
    ],
    defaults: () => ({ name: '' }),
    save: (v) => createStudent({ name: v.name.trim() }),
    done: (v) => `Added ${v.name.trim()}`,
  },
  classes: {
    title: 'Add a class',
    submit: 'Add class',
    fields: [
      { key: 'name', label: 'Class name', type: 'text', required: true },
      { key: 'teacher', label: 'Teacher', type: 'text', required: true },
      { key: 'starts_at', label: 'Starts at', type: 'datetime-local', required: true },
      { key: 'duration_minutes', label: 'Length (minutes)', type: 'number', required: true, min: 5, max: 600, half: true },
      { key: 'capacity', label: 'Capacity', type: 'number', required: true, min: 1, max: 500, half: true },
      { key: 'description', label: 'Description', type: 'textarea', placeholder: 'Optional' },
    ],
    defaults: () => ({
      name: '',
      teacher: '',
      starts_at: nextHour(),
      duration_minutes: '60',
      capacity: '15',
      description: '',
    }),
    save: (v) =>
      createClass({
        name: v.name.trim(),
        teacher: v.teacher.trim(),
        description: orNull(v.description),
        // datetime-local has no timezone: read it as local time and send it with one.
        starts_at: new Date(v.starts_at).toISOString(),
        duration_minutes: Number(v.duration_minutes),
        capacity: Number(v.capacity),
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

onMounted(() => formEl.value?.querySelector<HTMLElement>('input, textarea')?.focus())

async function submit() {
  if (saving.value) return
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
