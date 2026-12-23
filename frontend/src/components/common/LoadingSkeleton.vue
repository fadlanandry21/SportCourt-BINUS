<script setup>
defineProps({
  rows: {
    type: Number,
    default: 4,
  },
  height: {
    type: String,
    default: '22px',
  },
})
</script>

<template>
  <div class="skeleton-wrap" role="status" aria-label="Memuat data">
    <div
      v-for="idx in rows"
      :key="idx"
      class="skeleton-line"
      :style="{
        height,
        width: idx === 1 ? '60%' : idx % 2 === 0 ? '88%' : '100%',
        animationDelay: `${idx * 60}ms`,
      }"
    />
  </div>
</template>

<style scoped>
.skeleton-wrap {
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 4px 0;
}

.skeleton-line {
  position: relative;
  overflow: hidden;
  border-radius: 10px;
  background-color: var(--color-surface-muted);
  border: 1px solid var(--color-border);
}

.skeleton-line::after {
  content: '';
  position: absolute;
  inset: 0;
  transform: translateX(-100%);
  background: linear-gradient(
    90deg,
    transparent 0%,
    rgba(255, 255, 255, 0.55) 50%,
    transparent 100%
  );
  animation: skeleton-wave 1.35s cubic-bezier(0.4, 0, 0.2, 1) infinite;
}

.dark .skeleton-line::after {
  background: linear-gradient(
    90deg,
    transparent 0%,
    rgba(141, 183, 227, 0.18) 50%,
    transparent 100%
  );
}

@keyframes skeleton-wave {
  0% {
    transform: translateX(-100%);
  }
  100% {
    transform: translateX(100%);
  }
}
</style>
