<script setup>
import { onMounted, ref } from 'vue'
import { useRoute, RouterLink } from 'vue-router'
import { ArrowLeft, CheckCircle2, XCircle, Clock } from 'lucide-vue-next'
import FacilitatorLayout from '@/layouts/FacilitatorLayout.vue'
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
const approveOpen = ref(false)
const rejectOpen = ref(false)
const processing = ref(false)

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

async function handleApprove() {
  processing.value = true
  try {
    const res = await bookingService.approve(booking.value.id)
    booking.value = res.data
    approveOpen.value = false
    toast.success('Booking berhasil disetujui.')
  } catch (err) {
    toast.error(extractErrorMessage(err, 'Gagal menyetujui booking.'))
    approveOpen.value = false
    await load()
  } finally {
    processing.value = false
  }
}

async function handleReject(reason) {
  processing.value = true
  try {
    const res = await bookingService.reject(booking.value.id, reason)
    booking.value = res.data
    rejectOpen.value = false
    toast.success('Booking ditolak dan slot telah dilepas.')
  } catch (err) {
    toast.error(extractErrorMessage(err, 'Gagal menolak booking.'))
    rejectOpen.value = false
    await load()
  } finally {
    processing.value = false
  }
}

async function handleOutcome(status) {
  processing.value = true
  try {
    const res = await bookingService.markOutcome(booking.value.id, status)
    booking.value = res.data
    toast.success('Status akhir booking diperbarui.')
  } catch (err) {
    toast.error(extractErrorMessage(err, 'Tidak dapat memperbarui status akhir.'))
  } finally {
    processing.value = false
  }
}
</script>

<template>
  <FacilitatorLayout>
    <div style="margin-bottom: 14px">
      <RouterLink to="/facilitator/bookings" class="btn btn-outline btn-sm">
        <ArrowLeft :size="15" />
        <span>Kembali ke Booking Management</span>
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
          <div class="head-actions">
            <StatusBadge :status="booking.status" :label="booking.status_label" />
            <template v-if="booking.status === 'pending'">
              <button type="button" class="btn btn-primary btn-sm" @click="approveOpen = true">
                <CheckCircle2 :size="15" />
                <span>Approve</span>
              </button>
              <button type="button" class="btn btn-danger btn-sm" @click="rejectOpen = true">
                <XCircle :size="15" />
                <span>Reject</span>
              </button>
            </template>
            <template v-if="booking.status === 'confirmed'">
              <button
                type="button"
                class="btn btn-outline btn-sm"
                :disabled="processing"
                @click="handleOutcome('completed')"
              >
                Tandai Selesai
              </button>
              <button
                type="button"
                class="btn btn-outline btn-sm"
                :disabled="processing"
                @click="handleOutcome('no_show')"
              >
                Tandai No-Show
              </button>
            </template>
          </div>
        </div>

        <div class="info-grid">
          <div class="info-item">
            <span class="info-label">Pemesan</span>
            <strong>{{ booking.user?.name }}</strong>
            <span class="text-xs text-muted">{{ booking.user?.university_id }} • {{ booking.user?.email }}</span>
          </div>
          <div class="info-item">
            <span class="info-label">Olahraga &amp; Fasilitas</span>
            <strong>{{ booking.sport?.name }}</strong>
            <span class="text-xs text-muted">{{ booking.facility?.name }}</span>
          </div>
          <div class="info-item">
            <span class="info-label">Jadwal Slot</span>
            <strong>{{ formatDate(booking.slot?.slot_date) }}</strong>
            <span class="text-xs text-muted">{{ formatTimeRange(booking.slot?.start_time, booking.slot?.end_time) }}</span>
          </div>
          <div class="info-item">
            <span class="info-label">Waktu Pengajuan</span>
            <strong>{{ formatDateTime(booking.created_at) }}</strong>
          </div>
        </div>

        <div v-if="booking.status === 'pending' && booking.expires_at" class="alert-warn">
          <Clock :size="16" />
          <span>Batas waktu persetujuan: <strong>{{ formatDateTime(booking.expires_at) }}</strong></span>
        </div>

        <div v-if="booking.rejection_reason" class="alert-danger">
          <strong>Alasan Penolakan:</strong> {{ booking.rejection_reason }}
        </div>
      </div>

      <div class="card" style="margin-top: 20px">
        <h2 class="section-title" style="margin-bottom: 14px">Riwayat Status</h2>
        <div class="timeline">
          <div v-for="hist in booking.status_histories" :key="hist.id" class="timeline-item">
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
    </template>

    <ConfirmDialog
      :open="approveOpen"
      title="Setujui Booking"
      :message="`Setujui pengajuan ${booking?.booking_code}?`"
      confirm-label="Ya, Setujui"
      :loading="processing"
      @close="approveOpen = false"
      @confirm="handleApprove"
    />

    <ConfirmDialog
      :open="rejectOpen"
      title="Tolak Booking"
      :message="`Masukkan alasan penolakan untuk ${booking?.booking_code}.`"
      confirm-label="Tolak Booking"
      danger
      require-reason
      reason-label="Alasan Penolakan"
      :loading="processing"
      @close="rejectOpen = false"
      @confirm="handleReject"
    />
  </FacilitatorLayout>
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

.head-actions {
  display: flex;
  gap: 8px;
  align-items: center;
  flex-wrap: wrap;
}

.info-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 14px;
}

.info-item {
  padding: 12px;
  border-radius: var(--radius-sm);
  background-color: var(--color-surface-muted);
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.info-label {
  font-size: 12px;
  color: var(--color-text-muted);
}

.alert-warn,
.alert-danger {
  margin-top: 16px;
  padding: 12px 14px;
  border-radius: var(--radius-sm);
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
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

.timeline {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.timeline-item {
  padding-bottom: 12px;
  border-bottom: 1px solid var(--color-border);
}

.timeline-item:last-child {
  border-bottom: none;
}

.timeline-top {
  display: flex;
  justify-content: space-between;
  gap: 8px;
  flex-wrap: wrap;
}
</style>
