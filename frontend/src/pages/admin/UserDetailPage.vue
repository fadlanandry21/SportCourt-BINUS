<script setup>
import { onMounted, ref } from 'vue'
import { useRoute, RouterLink } from 'vue-router'
import { ArrowLeft } from 'lucide-vue-next'
import AdminLayout from '@/layouts/AdminLayout.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import LoadingSkeleton from '@/components/common/LoadingSkeleton.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import { userService } from '@/services/user'
import { useToast } from '@/composables/useToast'
import { extractErrorMessage, formatDateTime } from '@/utils/formatters'

const route = useRoute()
const toast = useToast()

const loading = ref(true)
const error = ref('')
const user = ref(null)
const selectedRole = ref('user')
const saving = ref(false)

async function load() {
  loading.value = true
  error.value = ''
  try {
    const res = await userService.detail(route.params.id)
    user.value = res.data
    selectedRole.value = res.data.role
  } catch (err) {
    error.value = extractErrorMessage(err, 'Gagal memuat detail pengguna.')
  } finally {
    loading.value = false
  }
}

onMounted(load)

async function saveRole() {
  saving.value = true
  try {
    const res = await userService.updateRole(user.value.id, selectedRole.value)
    user.value = res.data
    toast.success('Role pengguna berhasil diperbarui.')
  } catch (err) {
    toast.error(extractErrorMessage(err, 'Gagal mengubah role.'))
    selectedRole.value = user.value.role
  } finally {
    saving.value = false
  }
}

async function toggleStatus() {
  saving.value = true
  try {
    const res = await userService.updateStatus(user.value.id, !user.value.is_active)
    user.value = res.data
    toast.success(res.message)
  } catch (err) {
    toast.error(extractErrorMessage(err, 'Gagal mengubah status akun.'))
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <AdminLayout>
    <div style="margin-bottom: 14px">
      <RouterLink to="/admin/users" class="btn btn-outline btn-sm">
        <ArrowLeft :size="15" />
        <span>Kembali ke Daftar Pengguna</span>
      </RouterLink>
    </div>

    <LoadingSkeleton v-if="loading" :rows="5" height="26px" />
    <ErrorState v-else-if="error" :message="error" @retry="load" />

    <div v-else-if="user" class="card" style="max-width: 760px">
      <div class="detail-head">
        <div>
          <h1 class="page-title">{{ user.name }}</h1>
          <p class="text-muted" style="margin: 2px 0 0">{{ user.email }}</p>
        </div>
        <StatusBadge
          :status="user.is_active ? 'completed' : 'rejected'"
          :label="user.is_active ? 'Aktif' : 'Nonaktif'"
        />
      </div>

      <div class="info-grid">
        <div class="info-item">
          <span class="info-label">University ID</span>
          <strong>{{ user.university_id || '-' }}</strong>
        </div>
        <div class="info-item">
          <span class="info-label">Tipe Civitas</span>
          <strong>{{ user.user_type_label || '-' }}</strong>
        </div>
        <div class="info-item">
          <span class="info-label">Role Saat Ini</span>
          <strong>{{ user.role_label }}</strong>
        </div>
        <div class="info-item">
          <span class="info-label">Login Terakhir</span>
          <strong>{{ formatDateTime(user.last_login_at) }}</strong>
        </div>
      </div>

      <div class="admin-actions">
        <div class="role-box">
          <label class="form-label" for="detail-role">Ubah Role Aplikasi</label>
          <div style="display: flex; gap: 10px; align-items: center">
            <select id="detail-role" v-model="selectedRole" class="form-control" style="width: auto">
              <option value="user">User</option>
              <option value="facilitator">Facilitator</option>
              <option value="admin">Admin</option>
            </select>
            <button
              type="button"
              class="btn btn-primary btn-sm"
              :disabled="saving || selectedRole === user.role"
              @click="saveRole"
            >
              Simpan Role
            </button>
          </div>
        </div>

        <button
          type="button"
          class="btn btn-sm"
          :class="user.is_active ? 'btn-danger' : 'btn-primary'"
          :disabled="saving"
          @click="toggleStatus"
        >
          {{ user.is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
        </button>
      </div>
    </div>
  </AdminLayout>
</template>

<style scoped>
.detail-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 12px;
  margin-bottom: 18px;
}

.info-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 12px;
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

.admin-actions {
  margin-top: 20px;
  padding-top: 18px;
  border-top: 1px solid var(--color-border);
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  gap: 16px;
  flex-wrap: wrap;
}

.role-box {
  display: flex;
  flex-direction: column;
  gap: 6px;
}
</style>
