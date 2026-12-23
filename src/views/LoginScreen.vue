<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { login, LoginError } from '../api/auth'

const username = ref('')
const password = ref('')
const error = ref<string | null>(null)
const submitting = ref(false)
const usernameInput = ref<HTMLInputElement | null>(null)

onMounted(() => usernameInput.value?.focus())

async function submit() {
  if (submitting.value) return
  error.value = null
  submitting.value = true
  try {
    await login(username.value.trim(), password.value)
    // App.vue swaps to the dashboard once the session is set.
  } catch (e) {
    error.value = e instanceof LoginError ? e.message : 'Could not log in'
    password.value = ''
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <main class="login">
    <form class="login__card" novalidate @submit.prevent="submit">
      <h1 class="login__brand">Shen's Assistant</h1>
      <p class="login__intro">Log in to continue</p>

      <div class="field">
        <label for="login-username">Username</label>
        <input
          id="login-username"
          ref="usernameInput"
          v-model="username"
          type="text"
          autocomplete="username"
          autocapitalize="none"
          spellcheck="false"
          required
          :aria-invalid="!!error"
        />
      </div>

      <div class="field">
        <label for="login-password">Password</label>
        <input
          id="login-password"
          v-model="password"
          type="password"
          autocomplete="current-password"
          required
          :aria-invalid="!!error"
        />
      </div>

      <p v-if="error" class="login__error" role="alert">{{ error }}</p>

      <button class="login__submit" type="submit" :disabled="submitting || !username || !password">
        {{ submitting ? 'Logging in…' : 'Log in' }}
      </button>
    </form>
  </main>
</template>

<style scoped lang="scss">
@use '../styles/tokens' as *;

.login {
  position: fixed;
  inset: 0;
  display: grid;
  place-items: center;
  padding: 1.5rem;
  background: $bg;
  overflow-y: auto;

  &__card {
    display: flex;
    flex-direction: column;
    gap: 1rem;
    width: 100%;
    max-width: 22rem;
    padding: 1.75rem 1.5rem;
    border: 2px solid $ink;
    border-radius: $radius;
    background: $yellow;
    color: $ink;
  }

  &__brand {
    margin: 0;
    font-size: 1.6rem;
    font-style: italic;
    font-weight: 800;
    letter-spacing: -0.01em;
    text-align: center;
  }

  &__intro {
    margin: -0.6rem 0 0.25rem;
    font-size: 0.85rem;
    text-align: center;
  }

  &__error {
    margin: 0;
    color: #b3261e;
    font-size: 0.85rem;
    font-weight: 700;
  }

  &__submit {
    margin-top: 0.25rem;
    padding: 0.7rem 1.1rem;
    border: 2px solid $ink;
    border-radius: 999px;
    background: $ink;
    color: $paper;
    font-weight: 800;

    &:disabled {
      opacity: 0.5;
      cursor: default;
    }

    &:focus-visible {
      outline: 3px solid $baby-blue;
      outline-offset: 2px;
    }
  }
}

.field {
  display: flex;
  flex-direction: column;
  gap: 0.3rem;

  label {
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
  }

  input {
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
}
</style>
