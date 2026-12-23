<script setup>
import { useGlobalLoading } from '@/composables/useGlobalLoading'

const { isLoading } = useGlobalLoading()
</script>

<template>
  <Transition name="fade-loader">
    <div v-if="isLoading" class="global-loader-wrap" aria-live="polite" aria-label="Memuat data">
      <div class="top-progress-bar">
        <div class="top-progress-fill" />
      </div>
      <div class="loader-pill">
        <span class="spinner-ring" aria-hidden="true" />
        <span>Memuat data...</span>
      </div>
    </div>
  </Transition>
</template>

<style scoped>
.global-loader-wrap {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  z-index: 90;
  pointer-events: none;
}

.top-progress-bar {
  width: 100%;
  height: 3px;
  background-color: rgba(18, 52, 88, 0.12);
  overflow: hidden;
}

.top-progress-fill {
  height: 100%;
  width: 40%;
  background: linear-gradient(90deg, #123458, #FFD758, #123458);
  border-radius: 999px;
  animation: indeterminate-bar 1.1s ease-in-out infinite;
}

.loader-pill {
  position: fixed;
  bottom: 20px;
  right: 20px;
  display: inline-flex;
  align-items: center;
  gap: 10px;
  padding: 9px 14px;
  border-radius: 999px;
  background-color: var(--color-surface);
  border: 1px solid var(--color-border);
  box-shadow: var(--shadow-md);
  font-size: 12.5px;
  font-weight: 600;
  color: var(--color-text);
}

.spinner-ring {
  width: 16px;
  height: 16px;
  border-radius: 50%;
  border: 2.5px solid var(--color-surface-muted);
  border-top-color: var(--color-accent);
  border-right-color: var(--color-primary);
  animation: spin-smooth 0.7s linear infinite;
}

@keyframes indeterminate-bar {
  0% {
    transform: translateX(-100%);
  }
  100% {
    transform: translateX(300%);
  }
}

@keyframes spin-smooth {
  to {
    transform: rotate(360deg);
  }
}

.fade-loader-enter-active,
.fade-loader-leave-active {
  transition: opacity 0.2s ease;
}

.fade-loader-enter-from,
.fade-loader-leave-to {
  opacity: 0;
}
</style>
