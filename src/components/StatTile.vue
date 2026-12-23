<script setup lang="ts">
import AppIcon, { type IconName } from './AppIcon.vue'

export type TileColor = 'yellow' | 'pink' | 'green' | 'lime' | 'blue'

defineProps<{
  label: string
  color: TileColor
  icon?: IconName
  value?: string
  cornerIcon?: IconName
}>()
</script>

<template>
  <article class="tile" :class="`tile--${color}`">
    <header class="tile__label">
      <span>{{ label }}</span>
      <AppIcon v-if="cornerIcon" :name="cornerIcon" :size="16" />
    </header>

    <div v-if="value || icon" class="tile__stat">
      <AppIcon v-if="icon" :name="icon" :size="34" />
      <span v-if="value" class="tile__value">{{ value }}</span>
    </div>

    <div class="tile__body">
      <slot />
    </div>
  </article>
</template>

<style scoped lang="scss">
@use '../styles/tokens' as *;

.tile {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  padding: 1rem;
  border: 2px solid $ink;
  border-radius: $radius;
  color: $ink;
  min-height: 9.5rem;
  transition: transform 0.15s ease;

  &:hover {
    transform: translateY(-2px);
  }

  @each $name, $bg in $tile-colors {
    &--#{$name} {
      background: $bg;
    }
  }

  &__label {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 0.7rem;
    font-weight: 600;
    letter-spacing: 0.06em;
    text-transform: uppercase;
  }

  &__stat {
    display: flex;
    align-items: center;
    gap: 0.6rem;
  }

  &__value {
    font-size: 2rem;
    font-weight: 500;
    line-height: 1;
  }

  &__body {
    font-size: 0.8rem;
    line-height: 1.4;

    :deep(p) {
      margin: 0;
    }
  }
}
</style>
