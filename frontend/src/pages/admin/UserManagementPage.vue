<script setup>
import { onMounted, reactive, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { Search } from 'lucide-vue-next'
import AdminLayout from '@/layouts/AdminLayout.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import LoadingSkeleton from '@/components/common/LoadingSkeleton.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import PaginationBar from '@/components/common/PaginationBar.vue'
import ConfirmDialog from '@/components/common/ConfirmDialog.vue'
import { userService } from '@/services/user'
import { useToast } from '@/composables/useToast'
import { extractErrorMessage } from '@/utils/formatters'

const toast = useToast()

const loading = ref(true)
const error = ref('')
const users = ref([])
const meta = ref({ current_page: 1, last_page: 1, total: 0 })

const filters = reactive({
  q: '',
  role: '',
  is_active: '',
  page: 1,
})

const roleChange = ref(null) // { user, newRole }
const statusTarget = ref(null)
const processing = ref(false)

async function load() {
  loading.value = true
  error.value = ''
  try {
    const params = {}
    Object.entries(filters).forEach(([k, v]) => {
      if (v !== '' && v !== null) params[k] = v
    })
    const res = await userService.list(params)
    users.value = res.data || []
    meta.value = res.meta || { current_page: 1, last_page: 1, total: users.value.length }
  } catch (err) {
    error.value = extractErrorMessage(err, 'Gagal memuat daftar pengguna.')
  } finally {
    loading.value = false
  }
}

let timer
watch(
  () => filters.q,
  () => {
    clearTimeout(timer)
    timer = setTimeout(() => {
      filters.page = 1
      load()
    }, 300)
  }
)

watch(
  () => [filters.role, filters.is_active],
  () => {
    filters.page = 1
    load()
  }
)

onMounted(load)

function changePage(page) {
  filters.page = page
  load()
}

function promptRoleChange(user, newRole) {
  if (user.role === newRole) return
  roleChange.value = { user, newRole }
}

async function confirmRoleChange() {
  if (!roleChange.value) return
  processing.value = true
  try {
    await userService.updateRole(roleChange.value.user.id, roleChange.value.newRole)
    toast.success(`Role ${roleChange.value.user.name} diubah ke ${roleChange.value.newRole}.`)
    roleChange.value = null
    await load()
  } catch (err) {
    toast.error(extractErrorMessage(err, 'Gagal mengubah role pengguna.'))
    roleChange.value = null
    await load()
  } finally {
    processing.value = false
  }
}

async function confirmStatusChange() {
  if (!statusTarget.value) return
  processing.value = true
  try {
    const nextActive = !statusTarget.value.is_active
    await userService.updateStatus(statusTarget.value.id, nextActive)
    toast.success(`Akun ${statusTarget.value.name} ${nextActive ? 'diaktifkan' : 'dinonaktifkan'}.`)
    statusTarget.value = null
    await load()
  } catch (err) {
    toast.error(extractErrorMessage(err, 'Gagal memperbarui status akun.'))
    statusTarget.value = null
    await load()
  } finally {
    processing.value = false
  }
}
</script>

<template>
  <AdminLayout>
    <h1 class="page-title">User &amp; Role Management</h1>
    <p class="text-muted" style="margin: 4px 0 18px">
      Ubah role aplikasi dan kelola status aktif akun pengguna. Perubahan berlaku pada request berikutnya.
    </p>

    <div class="card">
      <div class="filter-bar">
        <div class="search-wrap">
          <Search :size="15" class="search-icon" />
          <input
            v-model="filters.q"
            type="search"
            class="form-control search-input"
            placeholder="Cari nama, ID, atau email..."
          />
        </div>
        <select v-model="filters.role" class="form-control">
          <option value="">Semua Role</option>
          <option value="user">User</option>
          <option value="facilitator">Facilitator</option>
          <option value="admin">Admin</option>
        </select>
        <select v-model="filters.is_active" class="form-control">
          <option value="">Semua Status</option>
          <option value="1">Aktif</option>
          <option value="0">Nonaktif</option>
        </select>
      </div>

      <LoadingSkeleton v-if="loading" :rows="5" height="30px" />
      <ErrorState v-else-if="error" :message="error" @retry="load" />
      <EmptyState
        v-else-if="!users.length"
        title="Pengguna tidak ditemukan"
        description="Tidak ada akun yang cocok dengan filter."
      />

      <template v-else>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Pengguna</th>
                <th>University ID</th>
                <th>Civitas</th>
                <th>Role</th>
                <th>Status</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="u in users" :key="u.id">
                <td>
                  <div><strong>{{ u.name }}</strong></div>
                  <div class="text-xs text-muted">{{ u.email }}</div>
                </td>
                <td>{{ u.university_id || '-' }}</td>
                <td>{{ u.user_type_label || '-' }}</td>
                <td>
                  <select
                    :value="u.role"
                    class="form-control"
                    style="padding: 6px 10px; width: auto"
                    :aria-label="`Ubah role ${u.name}`"
                    @change="promptRoleChange(u, $event.target.value)"
                  >
                    <option value="user">User</option>
                    <option value="facilitator">Facilitator</option>
                    <option value="admin">Admin</option>
                  </select>
                </td>
                <td>
                  <StatusBadge
                    :status="u.is_active ? 'completed' : 'rejected'"
                    :label="u.is_active ? 'Aktif' : 'Nonaktif'"
                  />
                </td>
                <td>
                  <div class="row-actions">
                    <button
                      type="button"
                      class="btn btn-sm"
                      :class="u.is_active ? 'btn-danger' : 'btn-primary'"
                      @click="statusTarget = u"
                    >
                      {{ u.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                    </button>
                    <RouterLink :to="`/admin/users/${u.id}`" class="btn btn-outline btn-sm">
                      Detail
                    </RouterLink>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <PaginationBar :meta="meta" @change="changePage" />
      </template>
    </div>

    <ConfirmDialog
      :open="Boolean(roleChange)"
      title="Konfirmasi Perubahan Role"
      :message="`Ubah role ${roleChange?.user?.name} menjadi ${roleChange?.newRole}? Perubahan dicatat di audit log.`"
      confirm-label="Simpan Role"
      :loading="processing"
      @close="roleChange = null; load()"
      @confirm="confirmRoleChange"
    />

    <ConfirmDialog
      :open="Boolean(statusTarget)"
      :title="statusTarget?.is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun'"
      :message="`Yakin ingin ${statusTarget?.is_active ? 'menonaktifkan' : 'mengaktifkan'} akun ${statusTarget?.name}?`"
      :confirm-label="statusTarget?.is_active ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan'"
      :danger="Boolean(statusTarget?.is_active)"
      :loading="processing"
      @close="statusTarget = null"
      @confirm="confirmStatusChange"
    />
  </AdminLayout>
</template>

<style scoped>
.search-wrap {
  position: relative;
}

.search-icon {
  position: absolute;
  left: 11px;
  top: 50%;
  transform: translateY(-50%);
  color: var(--color-text-muted);
}

.search-input {
  padding-left: 34px !important;
  min-width: 230px !important;
}

.row-actions {
  display: flex;
  gap: 8px;
}
</style>
