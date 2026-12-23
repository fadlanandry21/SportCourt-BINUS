<script setup>
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { Clock, CalendarCheck2, CalendarRange, CheckCircle2, Gauge } from 'lucide-vue-next'
import FacilitatorLayout from '@/layouts/FacilitatorLayout.vue'
import StatCard from '@/components/dashboard/StatCard.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import LoadingSkeleton from '@/components/common/LoadingSkeleton.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import ConfirmDialog from '@/components/common/ConfirmDialog.vue'
import AreaLineChartCard from '@/components/charts/AreaLineChartCard.vue'
import BarChartCard from '@/components/charts/BarChartCard.vue'
import DonutChartCard from '@/components/charts/DonutChartCard.vue'
import { reportService } from '@/services/report'
import { bookingService } from '@/services/booking'
import { useToast } from '@/composables/useToast'
import { extractErrorMessage, formatDate, formatDateTime, formatTimeRange } from '@/utils/formatters'

const toast = useToast()
const loading = ref(true)
const error = ref('')
const data = ref(null)

const approveTarget = ref(null)
const rejectTarget = ref(null)
const processing = ref(false)

async function load() {
  loading.value = true
  error.value = ''
  try {
    const res = await reportService.facilitatorDashboard()
    data.value = res.data
  } catch (err) {
    error.value = extractErrorMessage(err, 'Gagal memuat dashboard facilitator.')
  } finally {
    loading.value = false
  }
}

onMounted(load)

async function handleApprove() {
  if (!approveTarget.value) return
  processing.value = true
  try {
    await bookingService.approve(approveTarget.value.id)
    toast.success(`Booking ${approveTarget.value.booking_code} disetujui.`)
    approveTarget.value = null
    await load()
  } catch (err) {
    toast.error(extractErrorMessage(err, 'Gagal menyetujui booking.'))
    approveTarget.value = null
    await load()
  } finally {
    processing.value = false
  }
}

async function handleReject(reason) {
  if (!rejectTarget.value) return
  processing.value = true
  try {
    await bookingService.reject(rejectTarget.value.id, reason)
    toast.success(`Booking ${rejectTarget.value.booking_code} ditolak.`)
    rejectTarget.value = null
    await load()
  } catch (err) {
    toast.error(extractErrorMessage(err, 'Gagal menolak booking.'))
    rejectTarget.value = null
    await load()
  } finally {
    processing.value = false
  }
}
</script>

<template>
  <FacilitatorLayout>
    <div class="dash-head">
      <div>
        <h1 class="page-title">Facilitator Dashboard</h1>
        <p class="text-muted" style="margin: 4px 0 0">
          Ringkasan operasional fasilitas {{ data?.facility?.name || 'BinusCourt' }} hari ini.
        </p>
      </div>
      <div class="quick-links">
        <RouterLink to="/facilitator/bookings" class="btn btn-primary btn-sm">Antrean Booking</RouterLink>
        <RouterLink to="/facilitator/availability" class="btn btn-outline btn-sm">Blokir Slot</RouterLink>
        <RouterLink to="/facilitator/reports" class="btn btn-outline btn-sm">Laporan</RouterLink>
      </div>
    </div>

    <LoadingSkeleton v-if="loading" :rows="5" height="28px" style="margin-top: 20px" />
    <ErrorState v-else-if="error" :message="error" style="margin-top: 20px" @retry="load" />

    <template v-else-if="data">
      <div class="grid-stats" style="margin-top: 20px">
        <StatCard label="Pending Bookings" :value="data.summary.pending_bookings" hint="Menunggu approval" :icon="Clock" accent />
        <StatCard label="Confirmed Hari Ini" :value="data.summary.confirmed_today" hint="Disetujui untuk hari ini" :icon="CalendarCheck2" />
        <StatCard label="Total Booking Hari Ini" :value="data.summary.total_bookings_today" hint="Pending + aktif hari ini" :icon="CalendarRange" />
        <StatCard label="Slot Tersedia Hari Ini" :value="data.summary.available_slots_today" hint="Masih bisa dipesan" :icon="CheckCircle2" />
        <StatCard label="Utilisasi Hari Ini" :value="`${data.summary.utilization_today_percent}%`" hint="Slot terpesan / operasional" :icon="Gauge" />
      </div>

      <div class="grid-2" style="margin-top: 20px">
        <AreaLineChartCard
          title="Tren Booking &amp; Utilisasi (7 Hari)"
          subtitle="Aktivitas harian dan persentase keterisian lapangan"
          :data="data.charts?.daily_trend || []"
          label-key="label"
          primary-key="total_bookings"
          primary-label="Total Booking"
          secondary-key="utilization_percent"
          secondary-label="Utilisasi (%)"
          primary-color="#123458"
          secondary-color="#FFD758"
        />
        <BarChartCard
          title="Distribusi Booking per Olahraga"
          subtitle="Jumlah booking berdasarkan kategori olahraga"
          :data="data.charts?.by_sport || []"
          label-key="sport_name"
          value-key="total"
          series-label="Total Booking"
          color="#123458"
        />
      </div>

      <div style="margin-top: 20px">
        <DonutChartCard
          title="Distribusi Status Booking"
          subtitle="Perbandingan booking pending, diterima, ditolak, dan selesai"
          :data="data.charts?.by_status || []"
          label-key="label"
          value-key="total"
        />
      </div>

      <div class="grid-2" style="margin-top: 20px">
        <section class="card">
          <div class="card-header">
            <h2 class="section-title">Pengajuan Pending Terbaru</h2>
            <RouterLink to="/facilitator/bookings?status=pending" class="text-sm" style="color: var(--color-primary); font-weight: 600">
              Kelola Semua
            </RouterLink>
          </div>

          <div v-if="data.latest_pending.length" class="pending-list">
            <div v-for="item in data.latest_pending" :key="item.id" class="pending-card">
              <div class="pending-top">
                <div>
                  <strong>{{ item.booking_code }}</strong> • {{ item.sport?.name }}
                  <div class="text-xs text-muted">
                    {{ item.user?.name }} ({{ item.user?.university_id }})
                  </div>
                </div>
                <StatusBadge :status="item.status" :label="item.status_label" />
              </div>
              <div class="text-sm" style="margin: 6px 0">
                {{ formatDate(item.slot?.slot_date) }} •
                {{ formatTimeRange(item.slot?.start_time, item.slot?.end_time) }}
              </div>
              <div class="text-xs text-muted" style="margin-bottom: 10px">
                Kedaluwarsa: {{ formatDateTime(item.expires_at) }}
              </div>
              <div class="pending-actions">
                <button type="button" class="btn btn-primary btn-sm" @click="approveTarget = item">
                  Approve
                </button>
                <button type="button" class="btn btn-danger btn-sm" @click="rejectTarget = item">
                  Reject
                </button>
                <RouterLink :to="`/facilitator/bookings/${item.id}`" class="btn btn-outline btn-sm">
                  Detail
                </RouterLink>
              </div>
            </div>
          </div>

          <EmptyState
            v-else
            title="Tidak ada antrean pending"
            description="Semua pengajuan booking sudah diproses."
          />
        </section>

        <section class="card">
          <div class="card-header">
            <h2 class="section-title">Jadwal Lapangan Hari Ini</h2>
            <RouterLink to="/facilitator/schedule" class="text-sm" style="color: var(--color-primary); font-weight: 600">
              Buka Kalender
            </RouterLink>
          </div>

          <div v-if="data.today_schedule.length" class="schedule-list">
            <div v-for="sl in data.today_schedule" :key="sl.id" class="schedule-row">
              <span class="sched-time">{{ sl.start_time }} – {{ sl.end_time }}</span>
              <div class="sched-mid">
                <template v-if="sl.reservation">
                  <strong>{{ sl.reservation.sport_name }}</strong>
                  <span class="text-xs text-muted"> — {{ sl.reservation.user_name }}</span>
                </template>
                <template v-else-if="sl.status === 'blocked'">
                  <span class="text-xs text-muted">{{ sl.block_reason || 'Ditutup' }}</span>
                </template>
                <template v-else>
                  <span class="text-xs text-muted">Kosong</span>
                </template>
              </div>
              <StatusBadge :status="sl.status" :label="sl.status_label" />
            </div>
          </div>

          <EmptyState
            v-else
            title="Tidak ada jadwal hari ini"
            description="Fasilitas tutup hari ini atau slot belum digenerate."
          />
        </section>
      </div>
    </template>

    <ConfirmDialog
      :open="Boolean(approveTarget)"
      title="Setujui Booking"
      :message="`Setujui pengajuan ${approveTarget?.booking_code} untuk ${approveTarget?.sport?.name}?`"
      confirm-label="Ya, Setujui"
      :loading="processing"
      @close="approveTarget = null"
      @confirm="handleApprove"
    />

    <ConfirmDialog
      :open="Boolean(rejectTarget)"
      title="Tolak Booking"
      :message="`Berikan alasan penolakan untuk booking ${rejectTarget?.booking_code}. Slot akan dilepas kembali.`"
      confirm-label="Tolak Booking"
      danger
      require-reason
      reason-label="Alasan Penolakan"
      :loading="processing"
      @close="rejectTarget = null"
      @confirm="handleReject"
    />
  </FacilitatorLayout>
</template>

<style scoped>
.dash-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.quick-links {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.pending-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.pending-card {
  padding: 14px;
  border-radius: var(--radius-md);
  border: 1px solid var(--color-border);
  background-color: var(--color-surface-muted);
}

.pending-top {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 8px;
}

.pending-actions {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.schedule-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.schedule-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 9px 12px;
  border-radius: 10px;
  background-color: var(--color-surface-muted);
}

.sched-time {
  font-weight: 600;
  font-size: 13px;
  white-space: nowrap;
}

.sched-mid {
  flex: 1;
  min-width: 0;
  font-size: 13px;
}
</style>
