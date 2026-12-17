<script setup>
import { onMounted, reactive, ref, watch } from 'vue'
import { BarChart3, CalendarCheck2, Gauge, Info } from 'lucide-vue-next'
import FacilitatorLayout from '@/layouts/FacilitatorLayout.vue'
import StatCard from '@/components/dashboard/StatCard.vue'
import LoadingSkeleton from '@/components/common/LoadingSkeleton.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import { reportService } from '@/services/report'
import { facilityService } from '@/services/facility'
import { extractErrorMessage, formatDate, getStatusLabel } from '@/utils/formatters'

const now = new Date()
const startOfMonth = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-01`
const endOfMonthDate = new Date(now.getFullYear(), now.getMonth() + 1, 0)
const endOfMonth = `${endOfMonthDate.getFullYear()}-${String(endOfMonthDate.getMonth() + 1).padStart(2, '0')}-${String(endOfMonthDate.getDate()).padStart(2, '0')}`

const filters = reactive({
  start_date: startOfMonth,
  end_date: endOfMonth,
  sport_id: '',
  status: '',
})

const loading = ref(true)
const error = ref('')
const sports = ref([])
const summary = ref(null)
const bookingsTrend = ref(null)
const utilization = ref(null)

async function load() {
  loading.value = true
  error.value = ''
  try {
    if (!sports.value.length) {
      const spRes = await facilityService.listSports()
      sports.value = spRes.data || []
    }

    const params = {}
    Object.entries(filters).forEach(([k, v]) => {
      if (v) params[k] = v
    })

    const [sumRes, bkRes, utRes] = await Promise.all([
      reportService.summary(params),
      reportService.bookings(params),
      reportService.utilization(params),
    ])

    summary.value = sumRes.data
    bookingsTrend.value = bkRes.data
    utilization.value = utRes.data
  } catch (err) {
    error.value = extractErrorMessage(err, 'Gagal memuat laporan.')
  } finally {
    loading.value = false
  }
}

watch(filters, load)
onMounted(load)
</script>

<template>
  <FacilitatorLayout>
    <h1 class="page-title">Reports &amp; Facility Utilization</h1>
    <p class="text-muted" style="margin: 4px 0 18px">
      Agregasi dihitung berdasarkan tanggal penggunaan slot (<code>slot_date</code>).
    </p>

    <div class="card">
      <div class="filter-bar">
        <div class="form-group">
          <label class="form-label" for="rep-start">Dari Tanggal</label>
          <input id="rep-start" v-model="filters.start_date" type="date" class="form-control" />
        </div>
        <div class="form-group">
          <label class="form-label" for="rep-end">Sampai Tanggal</label>
          <input id="rep-end" v-model="filters.end_date" type="date" class="form-control" />
        </div>
        <div class="form-group">
          <label class="form-label" for="rep-sport">Olahraga</label>
          <select id="rep-sport" v-model="filters.sport_id" class="form-control">
            <option value="">Semua Olahraga</option>
            <option v-for="sp in sports" :key="sp.id" :value="sp.id">{{ sp.name }}</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label" for="rep-status">Status</label>
          <select id="rep-status" v-model="filters.status" class="form-control">
            <option value="">Semua Status</option>
            <option value="pending">Pending</option>
            <option value="confirmed">Confirmed</option>
            <option value="completed">Completed</option>
            <option value="rejected">Rejected</option>
            <option value="cancelled">Cancelled</option>
            <option value="expired">Expired</option>
            <option value="no_show">No Show</option>
          </select>
        </div>
      </div>

      <LoadingSkeleton v-if="loading" :rows="6" height="28px" />
      <ErrorState v-else-if="error" :message="error" @retry="load" />

      <template v-else-if="summary">
        <div class="grid-stats">
          <StatCard
            label="Total Bookings"
            :value="summary.total_bookings"
            hint="Pada periode terpilih"
            :icon="BarChart3"
          />
          <StatCard
            label="Slot Terisi"
            :value="summary.utilization.occupied_slots"
            :hint="`Dari ${summary.utilization.operational_slots} slot operasional`"
            :icon="CalendarCheck2"
          />
          <StatCard
            label="Tingkat Utilisasi"
            :value="`${summary.utilization.utilization_percent}%`"
            :hint="`${summary.utilization.blocked_slots} slot diblokir dikecualikan`"
            :icon="Gauge"
            accent
          />
        </div>

        <div class="formula-box">
          <Info :size="16" />
          <span><strong>Formula Utilisasi:</strong> {{ utilization.formula }}</span>
        </div>

        <div class="grid-2" style="margin-top: 20px">
          <section class="card" style="box-shadow: none">
            <h2 class="section-title" style="margin-bottom: 12px">Distribusi Per Olahraga</h2>
            <EmptyState v-if="!summary.by_sport.length" title="Belum ada data olahraga" />
            <div v-else class="bars-list">
              <div v-for="sp in summary.by_sport" :key="sp.sport_id" class="bar-item">
                <div class="bar-top">
                  <span>{{ sp.sport_name }}</span>
                  <strong>{{ sp.total }} booking</strong>
                </div>
                <div class="bar-track">
                  <div
                    class="bar-fill"
                    :style="{
                      width: `${summary.total_bookings ? Math.round((sp.total / summary.total_bookings) * 100) : 0}%`,
                    }"
                  />
                </div>
              </div>
            </div>
          </section>

          <section class="card" style="box-shadow: none">
            <h2 class="section-title" style="margin-bottom: 12px">Distribusi Per Status</h2>
            <EmptyState v-if="!Object.keys(summary.by_status || {}).length" title="Belum ada data status" />
            <div v-else class="status-grid">
              <div v-for="(count, st) in summary.by_status" :key="st" class="status-cell">
                <span class="text-sm text-muted">{{ getStatusLabel(st) }}</span>
                <strong style="font-size: 20px">{{ count }}</strong>
              </div>
            </div>
          </section>
        </div>

        <section class="card" style="margin-top: 20px; box-shadow: none">
          <h2 class="section-title" style="margin-bottom: 12px">Tren &amp; Utilisasi Harian</h2>
          <EmptyState v-if="!utilization.daily.length" title="Belum ada data slot pada periode ini" />
          <div v-else class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Tanggal Slot</th>
                  <th>Total Slot</th>
                  <th>Diblokir</th>
                  <th>Operasional</th>
                  <th>Terisi</th>
                  <th>Utilisasi</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="row in utilization.daily" :key="row.date">
                  <td>{{ formatDate(row.date) }}</td>
                  <td>{{ row.total_slots }}</td>
                  <td>{{ row.blocked_slots }}</td>
                  <td>{{ row.operational_slots }}</td>
                  <td>{{ row.occupied_slots }}</td>
                  <td><strong>{{ row.utilization_percent }}%</strong></td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

        <section v-if="bookingsTrend?.monthly_trend?.length" class="card" style="margin-top: 20px; box-shadow: none">
          <h2 class="section-title" style="margin-bottom: 12px">Ringkasan Bulanan</h2>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Bulan</th>
                  <th>Total Booking</th>
                  <th>Confirmed / Completed</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="m in bookingsTrend.monthly_trend" :key="m.month">
                  <td><strong>{{ m.month }}</strong></td>
                  <td>{{ m.total_bookings }}</td>
                  <td>{{ m.confirmed_or_completed }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>
      </template>
    </div>
  </FacilitatorLayout>
</template>

<style scoped>
.formula-box {
  margin-top: 16px;
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px 14px;
  border-radius: var(--radius-sm);
  background-color: var(--color-surface-muted);
  font-size: 12.5px;
}

.bars-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.bar-top {
  display: flex;
  justify-content: space-between;
  font-size: 13px;
  margin-bottom: 4px;
}

.bar-track {
  height: 10px;
  border-radius: 999px;
  background-color: var(--color-surface-muted);
  overflow: hidden;
}

.bar-fill {
  height: 100%;
  background-color: var(--color-accent);
  border-radius: 999px;
}

.status-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
  gap: 10px;
}

.status-cell {
  padding: 12px;
  border-radius: 10px;
  background-color: var(--color-surface-muted);
  display: flex;
  flex-direction: column;
  gap: 4px;
}
</style>
