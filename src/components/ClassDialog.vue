<script setup lang="ts">
import { onMounted, ref } from 'vue'
import AppModal from './AppModal.vue'
import { deleteClass, updateClass, ValidationError } from '../api/create'
import type { ClassItem } from '../api/lists'

const props = defineProps<{ schoolClass: ClassItem; mode: 'edit' | 'delete' }>()
const emit = defineEmits<{
  close: []
  updated: [values: { name: string; description: string | null }]
  deleted: []
}>()

const name = ref(props.schoolClass.name)
const description = ref(props.schoolClass.description ?? '')
const confirmation = ref('')
const saving = ref(false)
const error = ref<string | null>(null)
const fieldErrors = ref<Record<string, string>>({})
const firstInput = ref<HTMLInputElement | null>(null)

onMounted(() => firstInput.value?.focus())

async function submit() {
  if (saving.value) return
  if (props.mode === 'delete' && confirmation.value !== props.schoolClass.name) return
  saving.value = true
  error.value = null
  fieldErrors.value = {}
  try {
    if (props.mode === 'edit') {
      const values = { name: name.value.trim(), description: description.value.trim() || null }
      await updateClass(props.schoolClass.id, values)
      emit('updated', values)
    } else {
      await deleteClass(props.schoolClass.id, confirmation.value)
      emit('deleted')
    }
  } catch (e) {
    if (e instanceof ValidationError) {
      fieldErrors.value = Object.fromEntries(Object.entries(e.fields).map(([key, messages]) => [key, messages[0]]))
      error.value = e.message
    } else {
      error.value = e instanceof Error ? e.message : 'Could not save class'
    }
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <AppModal :title="mode === 'edit' ? 'Edit class' : 'Delete class'" :busy="saving" @close="emit('close')">
    <form class="form" @submit.prevent="submit">
      <template v-if="mode === 'edit'">
        <label for="class-name">Class name</label>
        <input
          id="class-name"
          ref="firstInput"
          v-model="name"
          required
          maxlength="255"
          :aria-invalid="!!fieldErrors.name"
          :aria-describedby="fieldErrors.name ? 'class-name-error' : undefined"
        />
        <p v-if="fieldErrors.name" id="class-name-error" class="error">{{ fieldErrors.name }}</p>
        <label for="class-description">Description</label>
        <textarea
          id="class-description"
          v-model="description"
          rows="3"
          maxlength="2000"
          :aria-invalid="!!fieldErrors.description"
          :aria-describedby="fieldErrors.description ? 'class-description-error' : undefined"
        />
        <p v-if="fieldErrors.description" id="class-description-error" class="error">{{ fieldErrors.description }}</p>
      </template>
      <template v-else>
        <p>Deleting this class removes its enrollments, but keeps the students.</p>
        <label for="class-confirmation">Type "{{ schoolClass.name }}" to confirm</label>
        <input id="class-confirmation" ref="firstInput" v-model="confirmation" autocomplete="off" />
      </template>
      <p v-if="error" class="error" role="alert">{{ error }}</p>
      <div class="actions">
        <button type="button" :disabled="saving" @click="emit('close')">Cancel</button>
        <button
          type="submit"
          class="primary"
          :disabled="saving || (mode === 'delete' && confirmation !== schoolClass.name)"
        >
          {{ saving ? 'Saving…' : mode === 'edit' ? 'Save changes' : 'Delete class' }}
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

  p {
    margin: 0 0 0.35rem;
  }

  label {
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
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
}

.error {
  color: #b3261e;
  font-size: 0.85rem;
}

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

    &:focus-visible {
      outline: 3px solid $baby-blue;
      outline-offset: 2px;
    }

    &:disabled {
      opacity: 0.6;
      cursor: not-allowed;
    }
  }

  .primary {
    background: $yellow;
  }
}
</style>
