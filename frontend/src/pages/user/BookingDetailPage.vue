<script setup>
import { onMounted, ref } from 'vue'
import { useRoute, RouterLink } from 'vue-router'
import { ArrowLeft, Clock, AlertTriangle, XCircle } from 'lucide-vue-next'
import UserLayout from '@/layouts/UserLayout.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import LoadingSkeleton from '@/components/common/LoadingSkeleton.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import ConfirmDialog from '@/components/common/ConfirmDialog.vue'
import { bookingService } from '@/services/booking'
import { useToast } from '@/composables/useToast'
import { extractErrorMessage, formatDate, formatDateTime, formatTimeRange } from '@/utils/formatters'

const route = useRoute()
const toast = useToast()

const loading = ref(true)
const error = ref('')
const booking = ref(null)
const cancelOpen = ref(false)
const cancelling = ref(false)

async function load() {
  loading.value = true
  error.value = ''
  try {
    const res = await bookingService.detail(route.params.id)
    booking.value = res.data
  } catch (err) {
    error.value = extractErrorMessage(err, 'Gagal memuat detail booking.')
  } finally {
    loading.value = false
  }
}

onMounted(load)

async function handleCancel() {
  cancelling.value = true
  try {
    const res = await bookingService.cancel(booking.value.id)
    booking.value = res.data
    cancelOpen.value = false
    toast.success('Booking berhasil dibatalkan dan slot telah dilepas.')
  } catch (err) {
    toast.error(extractErrorMessage(err, 'Gagal membatalkan booking.'))
  } finally {
    cancelling.value = false
  }
}
</script>

<template>
  <UserLayout>
    <div style="margin-bottom: 14px">
      <RouterLink to="/user/bookings" class="btn btn-outline btn-sm">
        <ArrowLeft :size="15" />
        <span>Kembali ke My Bookings</span>
      </RouterLink>
    </div>

    <LoadingSkeleton v-if="loading" :rows="6" height="24px" />
    <ErrorState v-else-if="error" :message="error" @retry="load" />

    <template v-else-if="booking">
      <div class="card">
        <div class="detail-head">
          <div>
            <div class="text-xs text-muted">Kode Booking</div>
            <h1 class="page-title">{{ booking.booking_code }}</h1>
          </div>
          <div class="head-right">
            <StatusBadge :status="booking.status" :label="booking.status_label" />
            <button
              v-if="booking.can_cancel"
              type="button"
              class="btn btn-danger btn-sm"
              @click="cancelOpen = true"
            >
              Batalkan Booking
            </button>
          </div>
        </div>

        <div class="info-grid">
          <div class="info-item">
            <span class="info-label">Fasilitas</span>
            <strong>{{ booking.facility?.name }}</strong>
          </div>
          <div class="info-item">
            <span class="info-label">Olahraga</span>
            <strong>{{ booking.sport?.name }}</strong>
          </div>
          <div class="info-item">
            <span class="info-label">Tanggal Slot</span>
            <strong>{{ formatDate(booking.slot?.slot_date) }}</strong>
          </div>
          <div class="info-item">
            <span class="info-label">Jam Slot</span>
            <strong>{{ formatTimeRange(booking.slot?.start_time, booking.slot?.end_time) }}</strong>
          </div>
          <div class="info-item">
            <span class="info-label">Waktu Pengajuan</span>
            <strong>{{ formatDateTime(booking.created_at) }}</strong>
          </div>
          <div v-if="booking.reviewer" class="info-item">
            <span class="info-label">Diproses Oleh</span>
            <strong>{{ booking.reviewer.name }}</strong>
          </div>
        </div>

        <div v-if="booking.notes" class="note-panel">
          <span class="info-label">Catatan Pemesan</span>
          <p style="margin: 4px 0 0">{{ booking.notes }}</p>
        </div>

        <div v-if="booking.status === 'pending' && booking.expires_at" class="alert-box alert-warn">
          <Clock :size="17" />
          <div>
            <strong>Menunggu Persetujuan Facilitator</strong>
            <div class="text-sm">
              Batas waktu persetujuan: {{ formatDateTime(booking.expires_at) }}
            </div>
          </div>
        </div>

        <div v-if="booking.status === 'expired'" class="alert-box alert-muted">
          <AlertTriangle :size="17" />
          <div>
            <strong>Pengajuan Kedaluwarsa</strong>
            <div class="text-sm">
              Pending melewati batas waktu 30 menit ({{ formatDateTime(booking.expires_at) }}) sehingga slot dilepas otomatis.
            </div>
          </div>
        </div>

        <div v-if="booking.status === 'rejected'" class="alert-box alert-danger">
          <XCircle :size="17" />
          <div>
            <strong>Alasan Penolakan</strong>
            <div class="text-sm">{{ booking.rejection_reason }}</div>
          </div>
        </div>
      </div>

      <div class="card" style="margin-top: 20px">
        <h2 class="section-title" style="margin-bottom: 14px">Riwayat Status</h2>
        <div class="timeline">
          <div v-for="hist in booking.status_histories" :key="hist.id" class="timeline-item">
            <div class="timeline-dot" />
            <div class="timeline-body">
              <div class="timeline-top">
                <StatusBadge :status="hist.new_status" :label="hist.new_status_label" />
                <span class="text-xs text-muted">{{ formatDateTime(hist.created_at) }}</span>
              </div>
              <div v-if="hist.notes" class="text-sm" style="margin-top: 6px">{{ hist.notes }}</div>
              <div v-if="hist.changed_by" class="text-xs text-muted" style="margin-top: 4px">
                Oleh: {{ hist.changed_by.name }} ({{ hist.changed_by.role }})
              </div>
            </div>
          </div>
        </div>
      </div>
    </template>

    <ConfirmDialog
      :open="cancelOpen"
      title="Batalkan Booking"
      message="Apakah Anda yakin ingin membatalkan booking ini? Slot akan kembali tersedia."
      confirm-label="Ya, Batalkan"
      danger
      :loading="cancelling"
      @close="cancelOpen = false"
      @confirm="handleCancel"
    />
  </UserLayout>
</template>

<style scoped>
.detail-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 12px;
  flex-wrap: wrap;
  margin-bottom: 18px;
}

.head-right {
  display: flex;
  align-items: center;
  gap: 10px;
}

.info-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
  gap: 14px;
}

.info-item {
  padding: 12px;
  border-radius: var(--radius-sm);
  background-color: var(--color-surface-muted);
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.info-label {
  font-size: 12px;
  color: var(--color-text-muted);
}

.note-panel {
  margin-top: 14px;
  padding: 12px;
  border-radius: var(--radius-sm);
  border: 1px solid var(--color-border);
}

.alert-box {
  margin-top: 16px;
  display: flex;
  gap: 12px;
  align-items: flex-start;
  padding: 14px;
  border-radius: var(--radius-md);
}

.alert-warn {
  background-color: var(--status-pending-bg);
  color: var(--status-pending-text);
  border: 1px solid var(--status-pending-border);
}

.alert-danger {
  background-color: var(--status-danger-bg);
  color: var(--status-danger-text);
  border: 1px solid var(--status-danger-border);
}

.alert-muted {
  background-color: var(--status-muted-bg);
  color: var(--status-muted-text);
  border: 1px solid var(--status-muted-border);
}

.timeline {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.timeline-item {
  display: flex;
  gap: 12px;
}

.timeline-dot {
  width: 10px;
  height: 10px;
  margin-top: 8px;
  border-radius: 999px;
  background-color: var(--color-primary);
  flex-shrink: 0;
}

.timeline-body {
  flex: 1;
  padding-bottom: 12px;
  border-bottom: 1px solid var(--color-border);
}

.timeline-item:last-child .timeline-body {
  border-bottom: none;
}

.timeline-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  flex-wrap: wrap;
}
</style>
