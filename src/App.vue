<script setup lang="ts">
const message: string = 'Hello World'
</script>

<template>
  <main class="app">
    <h1 class="app__title">{{ message }}</h1>
  </main>
</template>

<style scoped lang="scss">
$accent: #42b883;

.app {
  display: grid;
  place-items: center;
  min-height: 100vh;

  &__title {
    color: $accent;
    font-size: 3rem;
  }
}
</style>
