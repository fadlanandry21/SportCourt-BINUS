<script setup>
import { Inbox } from 'lucide-vue-next'

defineProps({
  title: {
    type: String,
    default: 'Belum ada data',
  },
  description: {
    type: String,
    default: 'Data yang Anda cari belum tersedia saat ini.',
  },
})
</script>

<template>
  <div class="state-box">
    <div class="state-icon">
      <Inbox :size="26" />
    </div>
    <h3 class="state-title">{{ title }}</h3>
    <p class="state-desc">{{ description }}</p>
    <div v-if="$slots.action" class="state-action">
      <slot name="action" />
    </div>
  </div>
</template>

<style scoped>
.state-box {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  padding: 36px 20px;
  border-radius: var(--radius-md);
  border: 1px dashed var(--color-border);
  background-color: var(--color-surface);
}

.state-icon {
  width: 52px;
  height: 52px;
  border-radius: 14px;
  display: grid;
  place-items: center;
  background-color: var(--color-surface-muted);
  color: var(--color-primary);
  margin-bottom: 12px;
}

.state-title {
  margin: 0 0 6px;
  font-size: 16px;
  font-weight: 600;
}

.state-desc {
  margin: 0;
  font-size: 13.5px;
  color: var(--color-text-muted);
  max-width: 420px;
}

.state-action {
  margin-top: 16px;
}
</style>
