<script setup>
import { AlertCircle, RefreshCw } from 'lucide-vue-next'

defineProps({
  title: {
    type: String,
    default: 'Gagal memuat data',
  },
  message: {
    type: String,
    default: 'Terjadi gangguan saat mengambil data dari server.',
  },
  retryable: {
    type: Boolean,
    default: true,
  },
})

defineEmits(['retry'])
</script>

<template>
  <div class="error-box" role="alert">
    <div class="error-icon">
      <AlertCircle :size="24" />
    </div>
    <div class="error-body">
      <h3 class="error-title">{{ title }}</h3>
      <p class="error-msg">{{ message }}</p>
    </div>
    <button v-if="retryable" type="button" class="btn btn-outline btn-sm" @click="$emit('retry')">
      <RefreshCw :size="14" />
      <span>Coba Lagi</span>
    </button>
  </div>
</template>

<style scoped>
.error-box {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 16px 18px;
  border-radius: var(--radius-md);
  border: 1px solid var(--status-danger-border);
  background-color: var(--status-danger-bg);
  color: var(--status-danger-text);
  flex-wrap: wrap;
}

.error-icon {
  flex-shrink: 0;
  display: grid;
  place-items: center;
}

.error-body {
  flex: 1;
  min-width: 200px;
}

.error-title {
  margin: 0 0 2px;
  font-size: 14px;
  font-weight: 600;
}

.error-msg {
  margin: 0;
  font-size: 13px;
  opacity: 0.92;
}
</style>
