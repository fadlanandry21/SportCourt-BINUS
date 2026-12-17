<script setup>
import { computed } from 'vue'
import {
  CheckCircle2,
  Clock,
  XCircle,
  Ban,
  AlertTriangle,
  CalendarCheck2,
  UserX,
} from 'lucide-vue-next'
import { getStatusLabel, getStatusTone } from '@/utils/formatters'

const props = defineProps({
  status: {
    type: String,
    required: true,
  },
  label: {
    type: String,
    default: '',
  },
})

const tone = computed(() => getStatusTone(props.status))
const displayLabel = computed(() => props.label || getStatusLabel(props.status))

const iconComponent = computed(() => {
  switch (props.status) {
    case 'available':
    case 'completed':
      return CheckCircle2
    case 'pending':
      return Clock
    case 'confirmed':
    case 'booked':
      return CalendarCheck2
    case 'rejected':
      return XCircle
    case 'blocked':
      return Ban
    case 'no_show':
      return UserX
    case 'expired':
    case 'cancelled':
    default:
      return AlertTriangle
  }
})
</script>

<template>
  <span class="status-badge" :class="`tone-${tone}`">
    <component :is="iconComponent" :size="14" aria-hidden="true" />
    <span>{{ displayLabel }}</span>
  </span>
</template>

<style scoped>
.status-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 10px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 600;
  line-height: 1.2;
  border: 1px solid transparent;
  white-space: nowrap;
}

.tone-available {
  background-color: var(--status-available-bg);
  color: var(--status-available-text);
  border-color: var(--status-available-border);
}

.tone-pending {
  background-color: var(--status-pending-bg);
  color: var(--status-pending-text);
  border-color: var(--status-pending-border);
}

.tone-confirmed {
  background-color: var(--status-confirmed-bg);
  color: var(--status-confirmed-text);
  border-color: var(--status-confirmed-border);
}

.tone-danger {
  background-color: var(--status-danger-bg);
  color: var(--status-danger-text);
  border-color: var(--status-danger-border);
}

.tone-muted {
  background-color: var(--status-muted-bg);
  color: var(--status-muted-text);
  border-color: var(--status-muted-border);
}
</style>
