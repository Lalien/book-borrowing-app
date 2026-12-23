<script setup lang="ts">
import { onMounted, ref } from 'vue'
import AppModal from './AppModal.vue'
import { deleteBook, updateBook, ValidationError } from '../api/create'
import type { BookItem } from '../api/lists'

const props = defineProps<{ book: BookItem; mode: 'edit' | 'delete'; hasLoanHistory: boolean }>()
const emit = defineEmits<{ close: []; updated: [values: { title: string; author: string | null }]; deleted: [] }>()

const title = ref(props.book.title)
const author = ref(props.book.author ?? '')
const confirmation = ref('')
const saving = ref(false)
const error = ref<string | null>(null)
const fieldErrors = ref<Record<string, string>>({})
const firstInput = ref<HTMLInputElement | null>(null)

onMounted(() => firstInput.value?.focus())

async function submit() {
  if (saving.value || (props.mode === 'delete' && confirmation.value !== props.book.title)) return
  saving.value = true
  error.value = null
  fieldErrors.value = {}
  try {
    if (props.mode === 'edit') {
      const values = { title: title.value.trim(), author: author.value.trim() || null }
      await updateBook(props.book.id, values)
      emit('updated', values)
    } else {
      await deleteBook(props.book.id, confirmation.value)
      emit('deleted')
    }
  } catch (e) {
    if (e instanceof ValidationError) {
      fieldErrors.value = Object.fromEntries(Object.entries(e.fields).map(([key, messages]) => [key, messages[0]]))
      error.value = e.message
    } else {
      error.value = e instanceof Error ? e.message : 'Could not save book'
    }
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <AppModal :title="mode === 'edit' ? 'Edit book' : 'Delete book'" :busy="saving" @close="emit('close')">
    <form class="form" @submit.prevent="submit">
      <template v-if="mode === 'edit'">
        <label for="book-title">Title</label>
        <input
          id="book-title"
          ref="firstInput"
          v-model="title"
          required
          maxlength="255"
          :aria-invalid="!!fieldErrors.title"
          :aria-describedby="fieldErrors.title ? 'book-title-error' : undefined"
        />
        <p v-if="fieldErrors.title" id="book-title-error" class="error">{{ fieldErrors.title }}</p>
        <label for="book-author">Author <span class="optional">(optional)</span></label>
        <input
          id="book-author"
          v-model="author"
          maxlength="255"
          :aria-invalid="!!fieldErrors.author"
          :aria-describedby="fieldErrors.author ? 'book-author-error' : undefined"
        />
        <p v-if="fieldErrors.author" id="book-author-error" class="error">{{ fieldErrors.author }}</p>
      </template>
      <template v-else>
        <p v-if="hasLoanHistory">Books with loan history cannot be deleted.</p>
        <p v-else>Deleting this book cannot be undone.</p>
        <label for="book-confirmation">Type "{{ book.title }}" to confirm</label>
        <input id="book-confirmation" ref="firstInput" v-model="confirmation" autocomplete="off" />
      </template>
      <p v-if="error" class="error" role="alert">{{ error }}</p>
      <div class="actions">
        <button type="button" :disabled="saving" @click="emit('close')">Cancel</button>
        <button
          type="submit"
          class="primary"
          :disabled="saving || (mode === 'delete' && (hasLoanHistory || confirmation !== book.title))"
        >
          {{ saving ? 'Saving…' : mode === 'edit' ? 'Save changes' : 'Delete book' }}
        </button>
      </div>
    </form>
  </AppModal>
</template>

<style scoped lang="scss">
@use '../styles/tokens' as *;

.form {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;

  p { margin: 0 0 0.35rem; }
  label { font-size: 0.75rem; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; }
  input {
    width: 100%;
    padding: 0.6rem 0.75rem;
    border: 2px solid $ink;
    border-radius: 12px;
    background: #fff;
    color: $ink;
    font: inherit;
    &:focus-visible { outline: 3px solid $baby-blue; outline-offset: 1px; }
    &[aria-invalid='true'] { border-color: #b3261e; }
  }
  .optional { color: #666; font-weight: 400; text-transform: none; }
}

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
    &:focus-visible { outline: 3px solid $baby-blue; outline-offset: 2px; }
    &:disabled { opacity: 0.6; cursor: not-allowed; }
  }
  .primary { background: $yellow; }
}
</style>
