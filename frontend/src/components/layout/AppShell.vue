<script setup>
import { ref } from 'vue'
import AppSidebar from './AppSidebar.vue'
import AppTopbar from './AppTopbar.vue'
import AppBreadcrumb from './AppBreadcrumb.vue'

defineProps({
  navItems: { type: Array, required: true },
  roleTitle: { type: String, required: true },
})

const mobileOpen = ref(false)
</script>

<template>
  <div class="app-shell">
    <AppSidebar
      :nav-items="navItems"
      :role-title="roleTitle"
      :mobile-open="mobileOpen"
      @close="mobileOpen = false"
    />
    <div class="app-main">
      <AppTopbar @toggle-menu="mobileOpen = !mobileOpen" />
      <main class="app-content">
        <AppBreadcrumb />
        <slot />
      </main>
    </div>
  </div>
</template>

<style scoped>
.app-shell {
  display: flex;
  min-height: 100vh;
}

.app-main {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
}

.app-content {
  flex: 1;
  padding: 24px;
  max-width: 1320px;
  width: 100%;
  margin: 0 auto;
}

@media (max-width: 640px) {
  .app-content {
    padding: 16px;
  }
}
</style>
