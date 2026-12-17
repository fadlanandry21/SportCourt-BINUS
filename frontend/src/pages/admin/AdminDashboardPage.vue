<script setup>
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { Users, UserCheck, UserX, Shield } from 'lucide-vue-next'
import AdminLayout from '@/layouts/AdminLayout.vue'
import StatCard from '@/components/dashboard/StatCard.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import LoadingSkeleton from '@/components/common/LoadingSkeleton.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import EmptyState from '@/components/common/EmptyState.vue'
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
        <StatCard
          label="Distribusi Role"
          :value="`${data.summary.role_counts.user}U / ${data.summary.role_counts.facilitator}F / ${data.summary.role_counts.admin}A`"
          hint="User / Facilitator / Admin"
          :icon="Shield"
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
                <code>{{ log.action }}</code>
                <span class="text-xs text-muted">{{ formatDateTime(log.created_at) }}</span>
              </div>
              <div class="text-sm" style="margin-top: 4px">
                Target User #{{ log.entity_id }}
                <span v-if="log.user"> • oleh {{ log.user.name }}</span>
              </div>
              <div v-if="log.metadata" class="text-xs text-muted" style="margin-top: 2px">
                {{ JSON.stringify(log.metadata) }}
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
  padding: 10px 12px;
  border-radius: var(--radius-sm);
  background-color: var(--color-surface-muted);
}

.log-top {
  display: flex;
  justify-content: space-between;
  gap: 8px;
  flex-wrap: wrap;
}
</style>
