<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import AppModal from './AppModal.vue'
import { deleteStudent, updateStudent, ValidationError } from '../api/create'
import { fetchClasses, type ClassItem, type StudentDetail } from '../api/lists'

const props = defineProps<{ student: StudentDetail; mode: 'edit' | 'delete' }>()
const emit = defineEmits<{ close: []; updated: [student: StudentDetail]; deleted: [] }>()

const name = ref(props.student.name)
const notes = ref(props.student.notes ?? '')
const classes = ref<ClassItem[]>([])
const classIds = ref(props.student.classes.map((item) => item.id))
const classSearch = ref('')
const classesLoading = ref(true)
const confirmation = ref('')
const saving = ref(false)
const error = ref<string | null>(null)
const fieldErrors = ref<Record<string, string>>({})
const firstInput = ref<HTMLInputElement | null>(null)

onMounted(async () => {
  firstInput.value?.focus()
  if (props.mode === 'edit') {
    try {
      classes.value = await fetchClasses()
    } catch (e) {
      error.value = e instanceof Error ? e.message : 'Could not load classes'
    } finally {
      classesLoading.value = false
    }
  }
})

const selectedClasses = computed(() =>
  classes.value.filter((item) => classIds.value.includes(item.id)),
)
const filteredClasses = computed(() => {
  const query = classSearch.value.trim().toLowerCase()
  return classes.value
    .filter((item) => !classIds.value.includes(item.id))
    .filter((item) => !query || item.name.toLowerCase().includes(query))
})

function selectClass(id: number) {
  classIds.value = [...classIds.value, id]
  classSearch.value = ''
  fieldErrors.value.class_ids = ''
}

function removeClass(id: number) {
  classIds.value = classIds.value.filter((classId) => classId !== id)
}

async function submit() {
  if (saving.value || (props.mode === 'delete' && confirmation.value !== props.student.name)) return
  if (props.mode === 'edit' && classIds.value.length === 0) {
    fieldErrors.value.class_ids = 'Select at least one class'
    return
  }
  saving.value = true
  error.value = null
  fieldErrors.value = {}
  try {
    if (props.mode === 'edit') {
      const student = await updateStudent(props.student.id, {
        name: name.value.trim(),
        notes: notes.value.trim() || null,
        class_ids: classIds.value,
      })
      emit('updated', student)
    } else {
      await deleteStudent(props.student.id, confirmation.value)
      emit('deleted')
    }
  } catch (e) {
    if (e instanceof ValidationError) {
      fieldErrors.value = Object.fromEntries(Object.entries(e.fields).map(([key, messages]) => [key, messages[0]]))
      error.value = e.message
    } else {
      error.value = e instanceof Error ? e.message : 'Could not save student'
    }
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <AppModal :title="mode === 'edit' ? 'Edit student' : 'Delete student'" :busy="saving" @close="emit('close')">
    <form class="form" @submit.prevent="submit">
      <template v-if="mode === 'edit'">
        <label for="student-name">Full name</label>
        <input id="student-name" ref="firstInput" v-model="name" required maxlength="255"
          :aria-invalid="!!fieldErrors.name" :aria-describedby="fieldErrors.name ? 'student-name-error' : undefined" />
        <p v-if="fieldErrors.name" id="student-name-error" class="error">{{ fieldErrors.name }}</p>
        <label>Classes</label>
        <div class="class-picker">
          <div class="class-picker__selected" aria-live="polite">
            <span v-for="item in selectedClasses" :key="item.id" class="class-chip">
              {{ item.name }}
              <button type="button" :aria-label="`Remove ${item.name}`" @click="removeClass(item.id)">×</button>
            </span>
            <span v-if="!selectedClasses.length && !classesLoading" class="class-picker__empty">No classes selected</span>
          </div>
          <input
            v-model="classSearch"
            type="text"
            role="combobox"
            aria-autocomplete="list"
            :aria-invalid="!!fieldErrors.class_ids"
            placeholder="Search classes by name"
          />
          <div v-if="classSearch.trim() && filteredClasses.length" class="class-picker__options" role="listbox">
            <button
              v-for="item in filteredClasses"
              :key="item.id"
              type="button"
              role="option"
              @click="selectClass(item.id)"
            >{{ item.name }}</button>
          </div>
        </div>
        <p v-if="fieldErrors.class_ids" class="error">{{ fieldErrors.class_ids }}</p>
        <label for="student-notes">Notes <span class="optional">(optional)</span></label>
        <textarea id="student-notes" v-model="notes" rows="4"
          :aria-invalid="!!fieldErrors.notes" :aria-describedby="fieldErrors.notes ? 'student-notes-error' : undefined"></textarea>
        <p v-if="fieldErrors.notes" id="student-notes-error" class="error">{{ fieldErrors.notes }}</p>
      </template>
      <template v-else>
        <p>Deleting this student removes their enrollments. Their borrowing history remains without their identity; outstanding loans remain outstanding.</p>
        <label for="student-confirmation">Type "{{ student.name }}" to confirm</label>
        <input id="student-confirmation" ref="firstInput" v-model="confirmation" autocomplete="off" />
      </template>
      <p v-if="error" class="error" role="alert">{{ error }}</p>
      <div class="actions">
        <button type="button" :disabled="saving" @click="emit('close')">Cancel</button>
        <button type="submit" class="primary" :disabled="saving || (mode === 'delete' && confirmation !== student.name)">
          {{ saving ? 'Saving…' : mode === 'edit' ? 'Save changes' : 'Delete student' }}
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
  input,
  textarea {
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
  textarea {
    resize: vertical;
    font: inherit;
  }
  .optional {
    color: #666;
    font-weight: 400;
    text-transform: none;
  }
  .class-picker {
    position: relative;
  }
  .class-picker__selected {
    display: flex;
    flex-wrap: wrap;
    gap: 0.35rem;
    margin-bottom: 0.4rem;
  }
  .class-picker__empty {
    color: #666;
    font-size: 0.85rem;
  }
  .class-picker__options {
    position: absolute;
    z-index: 2;
    right: 0;
    left: 0;
    display: grid;
    max-height: 18rem;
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
      text-align: left;
      &:hover,
      &:focus-visible { background: $baby-blue; }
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
