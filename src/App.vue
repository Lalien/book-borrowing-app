<script setup lang="ts">
import { session } from './auth'
import LoginScreen from './views/LoginScreen.vue'
import DashboardView from './views/DashboardView.vue'
</script>

<template>
  <!-- Nothing past the login screen renders (or calls the API) without a session. -->
  <DashboardView v-if="session" :key="session.token" />
  <LoginScreen v-else />
</template>
