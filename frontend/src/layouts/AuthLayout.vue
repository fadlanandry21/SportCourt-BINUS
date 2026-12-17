<script setup>
import { Moon, Sun } from 'lucide-vue-next'
import { useThemeStore } from '@/stores/theme'

const theme = useThemeStore()
</script>

<template>
  <div class="auth-layout">
    <div class="auth-topbar">
      <button
        type="button"
        class="theme-toggle"
        :aria-label="theme.isDark ? 'Aktifkan Light Mode' : 'Aktifkan Dark Mode'"
        @click="theme.toggle()"
      >
        <Sun v-if="theme.isDark" :size="17" />
        <Moon v-else :size="17" />
        <span>{{ theme.isDark ? 'Light Mode' : 'Dark Mode' }}</span>
      </button>
    </div>
    <main class="auth-main">
      <slot />
    </main>
  </div>
</template>

<style scoped>
.auth-layout {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  background-color: var(--color-page);
}

.auth-topbar {
  display: flex;
  justify-content: flex-end;
  padding: 16px 24px 0;
}

.theme-toggle {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 8px 14px;
  border-radius: 12px;
  border: 1px solid var(--color-border);
  background-color: var(--color-surface);
  color: var(--color-text);
  cursor: pointer;
  font-size: 13px;
  font-weight: 500;
}

.auth-main {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
}
</style>
