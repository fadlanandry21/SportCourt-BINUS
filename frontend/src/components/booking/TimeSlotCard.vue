<script setup>
import { Clock } from 'lucide-vue-next'
import StatusBadge from '@/components/common/StatusBadge.vue'

defineProps({
  slotItem: { type: Object, required: true },
  selected: { type: Boolean, default: false },
  selectable: { type: Boolean, default: true },
})

defineEmits(['select'])
</script>

<template>
  <button
    type="button"
    class="slot-card"
    :class="[
      `slot-${slotItem.status}`,
      { 'slot-selected': selected, 'slot-disabled': !slotItem.is_bookable || !selectable },
    ]"
    :disabled="selectable && !slotItem.is_bookable"
    @click="$emit('select', slotItem)"
  >
    <div class="slot-head">
      <span class="slot-time">
        <Clock :size="14" aria-hidden="true" />
        {{ slotItem.start_time }} – {{ slotItem.end_time }}
      </span>
      <StatusBadge :status="slotItem.status" :label="slotItem.status_label" />
    </div>
    <div class="slot-meta">
      <span v-if="slotItem.status === 'blocked' && slotItem.block_reason" class="text-xs text-muted">
        Alasan: {{ slotItem.block_reason }}
      </span>
      <span v-else-if="slotItem.is_past && slotItem.status === 'available'" class="text-xs text-muted">
        Waktu sudah berlalu
      </span>
      <span v-else-if="slotItem.active_reservation" class="text-xs text-muted">
        {{ slotItem.active_reservation.sport_name }} • {{ slotItem.active_reservation.user_name }}
      </span>
      <span v-else-if="slotItem.is_bookable" class="text-xs text-muted">
        Klik untuk memilih slot
      </span>
    </div>
  </button>
</template>

<style scoped>
.slot-card {
  width: 100%;
  text-align: left;
  background-color: var(--color-surface);
  border: 1.5px solid var(--color-border);
  border-radius: var(--radius-md);
  padding: 14px;
  cursor: pointer;
  display: flex;
  flex-direction: column;
  gap: 8px;
  color: var(--color-text);
  transition: border-color 0.15s ease, transform 0.1s ease, box-shadow 0.15s ease;
}

.slot-card:hover:not(:disabled) {
  border-color: var(--color-primary);
  box-shadow: var(--shadow-sm);
  transform: translateY(-1px);
}

.slot-selected {
  border-color: var(--color-accent) !important;
  box-shadow: 0 0 0 3px rgba(255, 215, 88, 0.35);
}

.slot-disabled {
  opacity: 0.72;
  cursor: not-allowed;
}

.slot-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  flex-wrap: wrap;
}

.slot-time {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-weight: 600;
  font-size: 14px;
}

.slot-meta {
  min-height: 18px;
}
</style>
