<script setup>
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { Users, UserCheck, UserX, Shield, CalendarCheck2 } from 'lucide-vue-next'
import AdminLayout from '@/layouts/AdminLayout.vue'
import StatCard from '@/components/dashboard/StatCard.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import LoadingSkeleton from '@/components/common/LoadingSkeleton.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import AreaLineChartCard from '@/components/charts/AreaLineChartCard.vue'
import BarChartCard from '@/components/charts/BarChartCard.vue'
import DonutChartCard from '@/components/charts/DonutChartCard.vue'
import { reportService } from '@/services/report'
import { extractErrorMessage, formatDateTime } from '@/utils/formatters'

const loading = ref(true)
const error = ref('')
const data = ref(null)
const logs = ref([])

async function load() {
  loading.value = true
  error.value = ''
  try {
    const [dashRes, actRes] = await Promise.all([
      reportService.adminDashboard(),
      reportService.activity({ per_page: 8 }),
    ])
    data.value = dashRes.data
    logs.value = actRes.data || []
  } catch (err) {
    error.value = extractErrorMessage(err, 'Gagal memuat dashboard admin.')
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>

<template>
  <AdminLayout>
    <div class="dash-head">
      <div>
        <h1 class="page-title">Admin Dashboard</h1>
        <p class="text-muted" style="margin: 4px 0 0">
          Administrasi akun pengguna dan manajemen role aplikasi BinusCourt.
        </p>
      </div>
      <RouterLink to="/admin/users" class="btn btn-primary btn-sm">
        Kelola User &amp; Role
      </RouterLink>
    </div>

    <LoadingSkeleton v-if="loading" :rows="5" height="28px" style="margin-top: 20px" />
    <ErrorState v-else-if="error" :message="error" style="margin-top: 20px" @retry="load" />

    <template v-else-if="data">
      <div class="grid-stats" style="margin-top: 20px">
        <StatCard label="Total Pengguna" :value="data.summary.total_users" :icon="Users" />
        <StatCard label="Akun Aktif" :value="data.summary.active_users" :icon="UserCheck" accent />
        <StatCard label="Akun Nonaktif" :value="data.summary.inactive_users" :icon="UserX" />
        <StatCard label="Total Booking" :value="data.summary.total_bookings ?? 0" hint="Seluruh reservasi sistem" :icon="CalendarCheck2" />
        <StatCard
          label="Distribusi Role"
          :value="`${data.summary.role_counts.user}U / ${data.summary.role_counts.facilitator}F / ${data.summary.role_counts.admin}A`"
          hint="User / Facilitator / Admin"
          :icon="Shield"
        />
      </div>

      <div class="grid-2" style="margin-top: 20px">
        <AreaLineChartCard
          title="Tren Booking &amp; Aktivitas Pengguna Bulanan"
          subtitle="Perbandingan jumlah booking dan pendaftaran akun (6 bulan terakhir)"
          :data="data.charts?.monthly_trend || []"
          label-key="label"
          primary-key="bookings"
          primary-label="Booking"
          secondary-key="new_users"
          secondary-label="Pengguna Baru"
          primary-color="#123458"
          secondary-color="#FFD758"
        />
        <BarChartCard
          title="Distribusi Kategori Olahraga"
          subtitle="Total booking per cabang olahraga"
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
          subtitle="Ringkasan seluruh status pemesanan lapangan"
          :data="data.charts?.by_status || []"
          label-key="label"
          value-key="total"
        />
      </div>

      <div class="grid-2" style="margin-top: 20px">
        <section class="card">
          <div class="card-header">
            <h2 class="section-title">Pengguna Terbaru</h2>
            <RouterLink to="/admin/users" class="text-sm" style="color: var(--color-primary); font-weight: 600">
              Lihat Semua
            </RouterLink>
          </div>

          <div v-if="data.recent_users.length" class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Nama</th>
                  <th>Role</th>
                  <th>Status</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="u in data.recent_users" :key="u.id">
                  <td>
                    <div><strong>{{ u.name }}</strong></div>
                    <div class="text-xs text-muted">{{ u.email }}</div>
                  </td>
                  <td>{{ u.role_label }}</td>
                  <td>
                    <StatusBadge
                      :status="u.is_active ? 'completed' : 'rejected'"
                      :label="u.is_active ? 'Aktif' : 'Nonaktif'"
                    />
                  </td>
                  <td>
                    <RouterLink :to="`/admin/users/${u.id}`" class="btn btn-outline btn-sm">Detail</RouterLink>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <EmptyState v-else title="Belum ada pengguna" />
        </section>

        <section class="card">
          <div class="card-header">
            <h2 class="section-title">Audit Log Akun &amp; Role</h2>
          </div>

          <EmptyState v-if="!logs.length" title="Belum ada audit log akun" />
          <div v-else class="log-list">
            <div v-for="log in logs" :key="log.id" class="log-item">
              <div class="log-top">
                <span class="log-badge">{{ log.action_label || log.action }}</span>
                <span class="text-xs text-muted">{{ formatDateTime(log.created_at) }}</span>
              </div>
              <div class="log-summary">{{ log.summary }}</div>
              <div v-if="log.user" class="text-xs text-muted">
                Diproses oleh: <strong>{{ log.user.name }}</strong>
              </div>
            </div>
          </div>
        </section>
      </div>
    </template>
  </AdminLayout>
</template>

<style scoped>
.dash-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.log-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.log-item {
  padding: 12px 14px;
  border-radius: var(--radius-sm);
  background-color: var(--color-surface-muted);
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.log-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.log-badge {
  font-size: 11.5px;
  font-weight: 600;
  padding: 3px 10px;
  border-radius: 999px;
  background-color: var(--color-surface);
  border: 1px solid var(--color-border);
  color: var(--color-primary);
}

.log-summary {
  font-size: 13.5px;
  font-weight: 500;
  color: var(--color-text);
}
</style>
