<script setup lang="ts">
export type IconName =
  | 'menu'
  | 'book'
  | 'books'
  | 'class'
  | 'members'
  | 'send'
  | 'plus'
  | 'sparkle'
  | 'chevron'
  | 'arrow-left'
  | 'home'
  | 'close'
  | 'add'

defineProps<{ name: IconName; size?: number; strokeWidth?: number }>()
</script>

<template>
  <svg
    class="icon"
    :width="size ?? 24"
    :height="size ?? 24"
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    :stroke-width="strokeWidth ?? 1.6"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
  >
    <template v-if="name === 'menu'">
      <path d="M4 6h16M4 12h16M4 18h16" />
    </template>

    <!-- Open book -->
    <template v-else-if="name === 'book'">
      <path d="M12 6.5C10.3 5.2 7.9 4.5 3 4.5v13c4.9 0 7.3.7 9 2 1.7-1.3 4.1-2 9-2v-13c-4.9 0-7.3.7-9 2Z" />
      <path d="M12 6.5v13" />
    </template>

    <!-- Stack of books on a shelf -->
    <template v-else-if="name === 'books'">
      <rect x="3" y="4" width="4" height="16" rx="1" />
      <rect x="8" y="7" width="4" height="13" rx="1" />
      <path d="m13.5 8.2 3.6-1 3.4 12.6-3.6 1Z" />
      <path d="M3 8h4M8 11h4M3 16h4" />
    </template>

    <!-- Mortarboard -->
    <template v-else-if="name === 'class'">
      <path d="m2 9 10-5 10 5-10 5Z" />
      <path d="M6 11v5c0 1.5 2.7 3 6 3s6-1.5 6-3v-5" />
      <path d="M22 9v6" />
    </template>

    <template v-else-if="name === 'members'">
      <circle cx="12" cy="8" r="4" />
      <path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7" />
    </template>

    <template v-else-if="name === 'send'">
      <path d="M21 3 10 14" />
      <path d="m21 3-7 18-4-7-7-4Z" />
    </template>

    <template v-else-if="name === 'plus'">
      <rect x="4" y="4" width="16" height="16" rx="3" />
      <path d="M12 8v8M8 12h8" />
    </template>

    <template v-else-if="name === 'chevron'">
      <path d="m6 9 6 6 6-6" />
    </template>

    <template v-else-if="name === 'arrow-left'">
      <path d="M19 12H5m7-7-7 7 7 7" />
    </template>

    <template v-else-if="name === 'home'">
      <path d="m3 10 9-7 9 7" />
      <path d="M5 9v11h14V9M9 20v-6h6v6" />
    </template>

    <template v-else-if="name === 'add'">
      <path d="M12 5v14M5 12h14" />
    </template>

    <template v-else-if="name === 'close'">
      <path d="M6 6l12 12M18 6 6 18" />
    </template>

    <template v-else-if="name === 'sparkle'">
      <path d="M12 3c.6 4.4 2.2 6 6.5 6.5-4.3.5-5.9 2.1-6.5 6.5-.6-4.4-2.2-6-6.5-6.5C9.8 9 11.4 7.4 12 3Z" />
      <path d="M18.5 15c.3 2 1 2.7 3 3-2 .3-2.7 1-3 3-.3-2-1-2.7-3-3 2-.3 2.7-1 3-3Z" />
    </template>
  </svg>
</template>

<style scoped lang="scss">
.icon {
  display: block;
  flex-shrink: 0;
}
</style>
