<script setup lang="ts">
import { onMounted, ref, useId } from 'vue'

const props = defineProps<{ title: string; busy?: boolean }>()
const emit = defineEmits<{ close: [] }>()

const dialog = ref<HTMLDialogElement | null>(null)
const titleId = useId()

// A native <dialog> opened with showModal() traps focus, makes the page behind it
// inert and closes on Escape (which fires `close`).
onMounted(() => dialog.value?.showModal())

function onBackdrop(e: MouseEvent) {
  if (!props.busy && e.target === dialog.value) dialog.value?.close()
}
</script>

<template>
  <dialog ref="dialog" class="modal" :aria-labelledby="titleId" @close="emit('close')" @cancel="busy && $event.preventDefault()" @click="onBackdrop">
    <div class="modal__panel">
      <header class="modal__header">
        <h2 :id="titleId">{{ title }}</h2>
        <button type="button" class="modal__close" aria-label="Close" :disabled="busy" @click="dialog?.close()">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
               stroke-width="2.4" stroke-linecap="round" aria-hidden="true">
            <path d="M6 6l12 12M18 6 6 18" />
          </svg>
        </button>
      </header>
      <slot />
    </div>
  </dialog>
</template>

<style scoped lang="scss">
@use '../styles/tokens' as *;

.modal {
  width: min(28rem, calc(100% - 2rem));
  max-height: calc(100% - 2rem);
  overflow: visible;
  padding: 0;
  border: 2px solid $ink;
  border-radius: $radius;
  background: $paper;
  color: $ink;
  box-shadow: 0 12px 40px rgba(0, 0, 0, 0.45);

  &[open] {
    animation: modal-in 0.25s cubic-bezier(0.2, 0.8, 0.2, 1);
  }

  &::backdrop {
    background: rgba(0, 0, 0, 0.55);
  }

  &__panel {
    overflow: visible;
    padding: 1.25rem;
  }

  &__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 1rem;

    h2 {
      margin: 0;
      font-size: 1.2rem;
      font-weight: 800;
    }
  }

  &__close {
    display: grid;
    place-items: center;
    width: 2rem;
    height: 2rem;
    padding: 0;
    border: none;
    border-radius: 50%;
    background: transparent;
    color: $ink;

    &:hover {
      background: rgba($ink, 0.08);
    }
  }
}

@keyframes modal-in {
  from {
    opacity: 0;
    transform: translateY(12px) scale(0.97);
  }
}

@media (prefers-reduced-motion: reduce) {
  .modal[open] {
    animation: none;
  }
}
</style>
