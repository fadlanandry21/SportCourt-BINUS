<script setup>
import { onMounted, ref } from 'vue'
import FacilitatorLayout from '@/layouts/FacilitatorLayout.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import LoadingSkeleton from '@/components/common/LoadingSkeleton.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import PaginationBar from '@/components/common/PaginationBar.vue'
import { reportService } from '@/services/report'
import { extractErrorMessage, formatDate, formatDateTime } from '@/utils/formatters'

const loading = ref(true)
const error = ref('')
const histories = ref([])
const auditLogs = ref([])
const meta = ref({ current_page: 1, last_page: 1, total: 0 })
const page = ref(1)

async function load() {
  loading.value = true
  error.value = ''
  try {
    const res = await reportService.activity({ page: page.value })
    histories.value = res.data?.status_histories || []
    auditLogs.value = res.data?.audit_logs || []
    meta.value = res.meta || { current_page: 1, last_page: 1, total: auditLogs.value.length }
  } catch (err) {
    error.value = extractErrorMessage(err, 'Gagal memuat riwayat aktivitas.')
  } finally {
    loading.value = false
  }
}

onMounted(load)

function changePage(nextPage) {
  page.value = nextPage
  load()
}
</script>

<template>
  <FacilitatorLayout>
    <h1 class="page-title">Activity &amp; Status History</h1>
    <p class="text-muted" style="margin: 4px 0 18px">
      Catatan perubahan status booking serta aktivitas operasional fasilitas.
    </p>

    <LoadingSkeleton v-if="loading" :rows="6" height="28px" />
    <ErrorState v-else-if="error" :message="error" @retry="load" />

    <div v-else class="grid-2">
      <section class="card">
        <h2 class="section-title" style="margin-bottom: 14px">Perubahan Status Booking</h2>
        <EmptyState v-if="!histories.length" title="Belum ada perubahan status" />
        <div v-else class="feed-list">
          <div v-for="h in histories" :key="h.id" class="feed-item">
            <div class="feed-top">
              <strong>{{ h.booking_code }} • {{ h.sport_name }}</strong>
              <StatusBadge :status="h.new_status" :label="h.new_status_label" />
            </div>
            <div class="text-xs text-muted" style="margin-top: 4px">
              {{ h.requester_name }} • {{ formatDate(h.slot_date) }} ({{ h.start_time }})
            </div>
            <div v-if="h.notes" class="text-sm" style="margin-top: 6px">{{ h.notes }}</div>
            <div class="text-xs text-muted" style="margin-top: 4px">
              {{ formatDateTime(h.created_at) }}
              <span v-if="h.changed_by"> • oleh {{ h.changed_by.name }}</span>
            </div>
          </div>
        </div>
      </section>

      <section class="card">
        <h2 class="section-title" style="margin-bottom: 14px">Log Aktivitas Operasional</h2>
        <EmptyState v-if="!auditLogs.length" title="Belum ada log aktivitas" />
        <template v-else>
          <div class="feed-list">
            <div v-for="log in auditLogs" :key="log.id" class="feed-item">
              <div class="feed-top">
                <code>{{ log.action }}</code>
                <span class="text-xs text-muted">{{ formatDateTime(log.created_at) }}</span>
              </div>
              <div class="text-sm" style="margin-top: 4px">
                {{ log.entity_type }} #{{ log.entity_id }}
                <span v-if="log.user"> • oleh {{ log.user.name }}</span>
                <span v-else> • oleh System Scheduler</span>
              </div>
            </div>
          </div>
          <PaginationBar :meta="meta" @change="changePage" />
        </template>
      </section>
    </div>
  </FacilitatorLayout>
</template>

<style scoped>
.feed-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.feed-item {
  padding: 12px;
  border-radius: var(--radius-sm);
  background-color: var(--color-surface-muted);
}

.feed-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
</style>
