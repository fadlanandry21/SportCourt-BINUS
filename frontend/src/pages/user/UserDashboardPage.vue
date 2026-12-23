<script setup>
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { CalendarPlus, Clock, CalendarCheck2, ListChecks, MapPin } from 'lucide-vue-next'
import UserLayout from '@/layouts/UserLayout.vue'
import StatCard from '@/components/dashboard/StatCard.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import LoadingSkeleton from '@/components/common/LoadingSkeleton.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import AreaLineChartCard from '@/components/charts/AreaLineChartCard.vue'
import DonutChartCard from '@/components/charts/DonutChartCard.vue'
import { useAuthStore } from '@/stores/auth'
import { reportService } from '@/services/report'
import { DAY_NAMES, extractErrorMessage, formatDate, formatTimeRange } from '@/utils/formatters'

const auth = useAuthStore()
const loading = ref(true)
const error = ref('')
const dashboard = ref(null)

async function load() {
  loading.value = true
  error.value = ''
  try {
    const res = await reportService.userDashboard()
    dashboard.value = res.data
  } catch (err) {
    error.value = extractErrorMessage(err, 'Gagal memuat dashboard pengguna.')
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>

<template>
  <UserLayout>
    <div class="dash-head">
      <div>
        <h1 class="page-title">Halo, {{ auth.user?.name }}</h1>
        <p class="text-muted" style="margin: 4px 0 0">
          Pantau jadwal booking lapangan olahraga kampus BINUS Anda.
        </p>
      </div>
      <RouterLink to="/user/book" class="btn btn-accent">
        <CalendarPlus :size="18" />
        <span>Book a Court</span>
      </RouterLink>
    </div>

    <LoadingSkeleton v-if="loading" :rows="5" height="28px" style="margin-top: 20px" />
    <ErrorState v-else-if="error" :message="error" style="margin-top: 20px" @retry="load" />

    <template v-else-if="dashboard">
      <div class="grid-stats" style="margin-top: 20px">
        <StatCard
          label="Menunggu Persetujuan"
          :value="dashboard.summary.pending_count"
          hint="Batas proses Facilitator 30 menit"
          :icon="Clock"
          accent
        />
        <StatCard
          label="Booking Disetujui"
          :value="dashboard.summary.confirmed_count"
          hint="Siap digunakan sesuai jadwal"
          :icon="CalendarCheck2"
        />
        <StatCard
          label="Total Riwayat Booking"
          :value="dashboard.summary.total_bookings"
          hint="Seluruh pengajuan Anda"
          :icon="ListChecks"
        />
      </div>

      <div class="grid-2" style="margin-top: 20px">
        <AreaLineChartCard
          title="Aktivitas Booking Pribadi"
          subtitle="Tren pengajuan booking 6 bulan terakhir"
          :data="dashboard.charts?.monthly_activity || []"
          label-key="label"
          primary-key="total"
          primary-label="Jumlah Booking"
          primary-color="#123458"
        />
        <DonutChartCard
          title="Distribusi Status Booking"
          subtitle="Proporsi seluruh status pengajuan Anda"
          :data="dashboard.charts?.by_status || []"
          label-key="label"
          value-key="total"
        />
      </div>

      <div class="grid-2" style="margin-top: 20px">
        <section class="card">
          <div class="card-header">
            <h2 class="section-title">Booking Berikutnya</h2>
            <RouterLink to="/user/bookings" class="text-sm" style="font-weight: 600; color: var(--color-primary)">
              Lihat Semua
            </RouterLink>
          </div>

          <div v-if="dashboard.next_booking" class="next-box">
            <div class="next-top">
              <span class="booking-code">{{ dashboard.next_booking.booking_code }}</span>
              <StatusBadge
                :status="dashboard.next_booking.status"
                :label="dashboard.next_booking.status_label"
              />
            </div>
            <div class="next-sport">{{ dashboard.next_booking.sport?.name }}</div>
            <div class="text-sm text-muted">
              {{ dashboard.next_booking.facility?.name }}
            </div>
            <div class="next-time">
              {{ formatDate(dashboard.next_booking.slot?.slot_date) }} •
              {{ formatTimeRange(dashboard.next_booking.slot?.start_time, dashboard.next_booking.slot?.end_time) }}
            </div>
            <div style="margin-top: 12px">
              <RouterLink :to="`/user/bookings/${dashboard.next_booking.id}`" class="btn btn-outline btn-sm">
                Detail Booking
              </RouterLink>
            </div>
          </div>

          <EmptyState
            v-else
            title="Belum ada booking aktif"
            description="Anda belum memiliki jadwal olahraga mendatang. Pilih slot waktu yang tersedia sekarang."
          >
            <template #action>
              <RouterLink to="/user/book" class="btn btn-primary btn-sm">Cari Slot Tersedia</RouterLink>
            </template>
          </EmptyState>
        </section>

        <section class="card">
          <div class="card-header">
            <h2 class="section-title">Informasi Fasilitas &amp; Jam Operasional</h2>
          </div>

          <div v-if="dashboard.facility">
            <div class="fac-title">
              <MapPin :size="17" />
              <span>{{ dashboard.facility.name }}</span>
            </div>
            <p class="text-sm text-muted" style="margin: 6px 0 12px">
              {{ dashboard.facility.description }}
            </p>
            <div class="sport-tags">
              <span v-for="sp in dashboard.facility.sports" :key="sp.id" class="sport-tag">
                {{ sp.name }}
              </span>
            </div>

            <div class="hours-list">
              <div v-for="oh in dashboard.facility.operating_hours" :key="oh.id" class="hour-row">
                <span>{{ DAY_NAMES[oh.day_of_week] }}</span>
                <span v-if="oh.is_open" class="hour-val">{{ oh.open_time }} – {{ oh.close_time }} WIB</span>
                <span v-else class="text-muted">Tutup</span>
              </div>
            </div>
          </div>

          <EmptyState
            v-else
            title="Fasilitas belum tersedia"
            description="Belum ada fasilitas olahraga aktif yang terdaftar."
          />
        </section>
      </div>

      <section class="card" style="margin-top: 20px">
        <div class="card-header">
          <h2 class="section-title">Riwayat Pengajuan Terbaru</h2>
          <RouterLink to="/user/bookings" class="btn btn-outline btn-sm">Semua Booking</RouterLink>
        </div>

        <div v-if="dashboard.recent_bookings.length" class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Kode</th>
                <th>Olahraga</th>
                <th>Tanggal</th>
                <th>Jam</th>
                <th>Status</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="item in dashboard.recent_bookings" :key="item.id">
                <td><strong>{{ item.booking_code }}</strong></td>
                <td>{{ item.sport?.name }}</td>
                <td>{{ formatDate(item.slot?.slot_date) }}</td>
                <td>{{ formatTimeRange(item.slot?.start_time, item.slot?.end_time) }}</td>
                <td><StatusBadge :status="item.status" :label="item.status_label" /></td>
                <td>
                  <RouterLink :to="`/user/bookings/${item.id}`" class="btn btn-outline btn-sm">
                    Detail
                  </RouterLink>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <EmptyState
          v-else
          title="Belum ada riwayat booking"
          description="Booking yang Anda ajukan akan muncul di sini."
        />
      </section>
    </template>
  </UserLayout>
</template>

<style scoped>
.dash-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}

.next-box {
  padding: 16px;
  border-radius: var(--radius-md);
  background-color: var(--color-surface-muted);
}

.next-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  margin-bottom: 8px;
}

.booking-code {
  font-weight: 700;
  font-size: 13px;
  color: var(--color-primary);
}

.next-sport {
  font-size: 18px;
  font-weight: 700;
}

.next-time {
  margin-top: 8px;
  font-weight: 600;
  font-size: 13.5px;
}

.fac-title {
  display: flex;
  align-items: center;
  gap: 8px;
  font-weight: 700;
  font-size: 16px;
}

.sport-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-bottom: 14px;
}

.sport-tag {
  font-size: 12px;
  font-weight: 600;
  padding: 4px 10px;
  border-radius: 999px;
  background-color: var(--color-surface-muted);
}

.hours-list {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 8px;
}

.hour-row {
  display: flex;
  justify-content: space-between;
  padding: 6px 10px;
  border-radius: 8px;
  background-color: var(--color-surface-muted);
  font-size: 12.5px;
}

.hour-val {
  font-weight: 600;
}
</style>
