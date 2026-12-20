<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue'
import AppIcon, { type IconName } from './AppIcon.vue'

export type AddTarget = 'students' | 'classes' | 'books'

const emit = defineEmits<{ select: [target: AddTarget] }>()

// Placed on a quarter circle around the button's centre, from straight up (90°) to straight left (180°).
const RADIUS_REM = 5.5
const items: { target: AddTarget; label: string; icon: IconName; angle: number }[] = [
  { target: 'students', label: 'Students', icon: 'members', angle: 90 },
  { target: 'classes', label: 'Classes', icon: 'class', angle: 135 },
  { target: 'books', label: 'Books', icon: 'book', angle: 180 },
]
const offset = (angle: number) => {
  const rad = (angle * Math.PI) / 180
  return {
    '--x': `${(Math.cos(rad) * RADIUS_REM).toFixed(3)}rem`,
    '--y': `${(-Math.sin(rad) * RADIUS_REM).toFixed(3)}rem`,
  }
}

const open = ref(false)
const root = ref<HTMLElement | null>(null)
const button = ref<HTMLButtonElement | null>(null)
let closeTimer: number | undefined
let lastPointer: string | null = null

// Mouse: opens on hover, closes shortly after the pointer leaves (the delay
// lets it cross the gap between the button and a bubble).
function onEnter(e: PointerEvent) {
  if (e.pointerType !== 'mouse') return
  window.clearTimeout(closeTimer)
  open.value = true
}
function onLeave(e: PointerEvent) {
  if (e.pointerType !== 'mouse') return
  closeTimer = window.setTimeout(() => (open.value = false), 300)
}

// Touch and keyboard: the button toggles. With a mouse, hover already opened it,
// so a click keeps it open rather than closing it again.
function onClick() {
  open.value = lastPointer === 'mouse' ? true : !open.value
  lastPointer = null
}

function choose(target: AddTarget) {
  open.value = false
  emit('select', target)
}

function onKeydown(e: KeyboardEvent) {
  if (e.key === 'Escape' && open.value) {
    open.value = false
    button.value?.focus()
  }
}
function onOutside(e: PointerEvent) {
  if (open.value && root.value && !root.value.contains(e.target as Node)) open.value = false
}

onMounted(() => document.addEventListener('pointerdown', onOutside))
onBeforeUnmount(() => {
  document.removeEventListener('pointerdown', onOutside)
  window.clearTimeout(closeTimer)
})
</script>

<template>
  <div
    ref="root"
    class="add-menu"
    :class="{ 'add-menu--open': open }"
    @pointerenter="onEnter"
    @pointerleave="onLeave"
    @keydown="onKeydown"
  >
    <button
      v-for="(item, i) in items"
      :key="item.target"
      class="bubble"
      :style="{ ...offset(item.angle), '--i': i }"
      :aria-label="`Add ${item.label.toLowerCase()}`"
      :title="item.label"
      :tabindex="open ? 0 : -1"
      :aria-hidden="!open"
      @click="choose(item.target)"
    >
      <AppIcon :name="item.icon" :size="22" />
    </button>

    <button
      ref="button"
      class="add-button"
      aria-label="Add"
      :aria-expanded="open"
      @pointerdown="lastPointer = $event.pointerType"
      @click="onClick"
    >
      <AppIcon name="add" :size="30" :stroke-width="3" />
    </button>
  </div>
</template>

<style scoped lang="scss">
@use '../styles/tokens' as *;

$button: 3.75rem;
$bubble: 3rem;

.add-menu {
  position: fixed;
  right: 1.25rem;
  bottom: 1.25rem;
  z-index: 10;
  width: $button;
  height: $button;
}

.add-button {
  position: relative;
  z-index: 1;
  display: grid;
  place-items: center;
  width: 100%;
  height: 100%;
  padding: 0;
  border: 2px solid $ink;
  border-radius: 50%;
  background: #fff;
  color: $baby-blue;
  box-shadow: 0 6px 16px rgba(0, 0, 0, 0.35);
  transition: transform 0.2s ease;

  &:hover {
    transform: scale(1.06);
  }

  &:active {
    transform: scale(0.96);
  }
}

.bubble {
  position: absolute;
  top: 50%;
  left: 50%;
  display: grid;
  place-items: center;
  width: $bubble;
  height: $bubble;
  margin: calc($bubble / -2) 0 0 calc($bubble / -2);
  padding: 0;
  border: 2px solid #fff;
  border-radius: 50%;
  background: #000;
  color: #fff;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.35);

  // Closed: tucked behind the button.
  opacity: 0;
  transform: translate(0, 0) scale(0.3);
  pointer-events: none;
  transition:
    transform 0.25s cubic-bezier(0.2, 0.8, 0.2, 1),
    opacity 0.2s ease;

  &:hover {
    background: #222;
  }
}

.add-menu--open .bubble {
  opacity: 1;
  transform: translate(var(--x), var(--y)) scale(1);
  pointer-events: auto;
  transition-delay: calc(var(--i) * 40ms);
}

.add-button:focus-visible,
.bubble:focus-visible {
  outline: 3px solid $baby-blue;
  outline-offset: 3px;
}

@media (prefers-reduced-motion: reduce) {
  .bubble,
  .add-button {
    transition: none;
  }
}
</style>
