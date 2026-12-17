<script setup>
defineProps({
  rows: {
    type: Number,
    default: 4,
  },
  height: {
    type: String,
    default: '20px',
  },
})
</script>

<template>
  <div class="skeleton-wrap" role="status" aria-label="Memuat data">
    <div
      v-for="idx in rows"
      :key="idx"
      class="skeleton-line"
      :style="{ height, width: idx % 2 === 0 ? '85%' : '100%' }"
    />
  </div>
</template>

<style scoped>
.skeleton-wrap {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.skeleton-line {
  border-radius: 10px;
  background: linear-gradient(
    90deg,
    var(--color-surface-muted) 25%,
    var(--color-border) 50%,
    var(--color-surface-muted) 75%
  );
  background-size: 200% 100%;
  animation: shimmer 1.4s infinite linear;
}

@keyframes shimmer {
  0% {
    background-position: 200% 0;
  }
  100% {
    background-position: -200% 0;
  }
}
</style>
