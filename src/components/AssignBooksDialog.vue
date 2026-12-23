<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import AppModal from './AppModal.vue'
import { assignStudentBooks, ValidationError } from '../api/create'
import { fetchBooks, type BookItem, type StudentDetail } from '../api/lists'

const props = defineProps<{ student: StudentDetail }>()
const emit = defineEmits<{ close: []; assigned: [student: StudentDetail] }>()

const books = ref<BookItem[]>([])
const selectedIds = ref<number[]>([])
const search = ref('')
const loading = ref(true)
const saving = ref(false)
const error = ref<string | null>(null)

const availableBooks = computed(() =>
  books.value
    .filter((book) => book.onLoan === 0)
    .filter((book) => !search.value.trim() || book.title.toLowerCase().includes(search.value.trim().toLowerCase())),
)

onMounted(async () => {
  try {
    books.value = await fetchBooks()
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'Could not load books'
  } finally {
    loading.value = false
  }
})

function toggleBook(id: number) {
  selectedIds.value = selectedIds.value.includes(id)
    ? selectedIds.value.filter((selectedId) => selectedId !== id)
    : [...selectedIds.value, id]
}

async function submit() {
  if (saving.value || selectedIds.value.length === 0) return
  saving.value = true
  error.value = null
  try {
    const student = await assignStudentBooks(props.student.id, selectedIds.value)
    emit('assigned', student)
  } catch (e) {
    error.value = e instanceof ValidationError
      ? e.fields.book_ids?.[0] ?? e.message
      : e instanceof Error ? e.message : 'Could not assign books'
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <AppModal title="Assign books" :busy="saving" @close="emit('close')">
    <form class="form" @submit.prevent="submit">
      <label for="book-search">Search available books</label>
      <input id="book-search" v-model="search" type="search" placeholder="Search by title" :disabled="loading" />

      <div v-if="loading" class="status">Loading books…</div>
      <div v-else class="book-options" aria-label="Available books">
        <label v-for="book in availableBooks" :key="book.id" class="book-option">
          <input
            type="checkbox"
            :checked="selectedIds.includes(book.id)"
            @change="toggleBook(book.id)"
          />
          <span>
            <strong>{{ book.title }}</strong>
            <small>{{ book.author || 'Author not specified' }}</small>
          </span>
        </label>
        <p v-if="availableBooks.length === 0" class="empty">No available books found</p>
      </div>

      <p v-if="error" class="error" role="alert">{{ error }}</p>
      <div class="actions">
        <button type="button" :disabled="saving" @click="emit('close')">Cancel</button>
        <button type="submit" class="primary" :disabled="saving || selectedIds.length === 0">
          {{ saving ? 'Assigning…' : 'Assign books' }}
        </button>
      </div>
    </form>
  </AppModal>
</template>

<style scoped lang="scss">
@use '../styles/tokens' as *;

.form { display: flex; flex-direction: column; gap: 0.5rem; }
label { font-size: 0.75rem; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; }
input[type='search'] {
  width: 100%;
  padding: 0.6rem 0.75rem;
  border: 2px solid $ink;
  border-radius: 12px;
  background: #fff;
  color: $ink;
  font: inherit;
}
.book-options {
  display: grid;
  max-height: 18rem;
  overflow-y: auto;
  border: 2px solid $ink;
  border-radius: 12px;
}
.book-option {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  padding: 0.65rem 0.75rem;
  border-bottom: 1px solid #ddd;
  text-transform: none;
  cursor: pointer;
  &:last-child { border-bottom: 0; }
  input { width: 1.1rem; height: 1.1rem; accent-color: $ink; }
  span { display: grid; }
  small { color: #666; }
}
.status, .empty { margin: 0.5rem; color: #666; }
.error { color: #b3261e; font-size: 0.85rem; }
.actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.5rem;
  margin-top: 0.5rem;
  button {
    padding: 0.6rem 1.1rem;
    border: 2px solid $ink;
    border-radius: 999px;
    background: transparent;
    color: $ink;
    font-weight: 700;
  }
  .primary { background: $yellow; }
  button:disabled { opacity: 0.6; cursor: not-allowed; }
}
</style>
