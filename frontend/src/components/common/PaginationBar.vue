<script setup>
import { ChevronLeft, ChevronRight } from 'lucide-vue-next'

defineProps({
  meta: {
    type: Object,
    default: () => ({ current_page: 1, last_page: 1, total: 0 }),
  },
})

defineEmits(['change'])
</script>

<template>
  <div v-if="meta && meta.last_page > 1" class="pagination-bar">
    <span class="text-sm text-muted">
      Halaman {{ meta.current_page }} dari {{ meta.last_page }} (Total {{ meta.total }} data)
    </span>
    <div class="pagination-btns">
      <button
        type="button"
        class="btn btn-outline btn-sm"
        :disabled="meta.current_page <= 1"
        @click="$emit('change', meta.current_page - 1)"
      >
        <ChevronLeft :size="15" />
        <span>Sebelumnya</span>
      </button>
      <button
        type="button"
        class="btn btn-outline btn-sm"
        :disabled="meta.current_page >= meta.last_page"
        @click="$emit('change', meta.current_page + 1)"
      >
        <span>Berikutnya</span>
        <ChevronRight :size="15" />
      </button>
    </div>
  </div>
</template>

<style scoped>
.pagination-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-top: 16px;
  flex-wrap: wrap;
}

.pagination-btns {
  display: flex;
  gap: 8px;
}
</style>
