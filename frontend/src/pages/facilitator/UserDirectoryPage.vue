<script setup>
import { onMounted, reactive, ref, watch } from 'vue'
import { Search } from 'lucide-vue-next'
import FacilitatorLayout from '@/layouts/FacilitatorLayout.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import LoadingSkeleton from '@/components/common/LoadingSkeleton.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import PaginationBar from '@/components/common/PaginationBar.vue'
import { userService } from '@/services/user'
import { extractErrorMessage } from '@/utils/formatters'

const loading = ref(true)
const error = ref('')
const users = ref([])
const meta = ref({ current_page: 1, last_page: 1, total: 0 })

const filters = reactive({
  q: '',
  role: '',
  user_type: '',
  is_active: '',
  page: 1,
})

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
    error.value = extractErrorMessage(err, 'Gagal memuat direktori pengguna.')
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
  () => [filters.role, filters.user_type, filters.is_active],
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
</script>

<template>
  <FacilitatorLayout>
    <h1 class="page-title">User Directory</h1>
    <p class="text-muted" style="margin: 4px 0 18px">
      Daftar pengguna BinusCourt (read-only untuk Facilitator; perubahan role dilakukan oleh Admin).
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
        <select v-model="filters.user_type" class="form-control">
          <option value="">Semua Civitas</option>
          <option value="student">Mahasiswa</option>
          <option value="lecturer">Dosen</option>
          <option value="staff">Staf</option>
        </select>
        <select v-model="filters.is_active" class="form-control">
          <option value="">Semua Status</option>
          <option value="1">Aktif</option>
          <option value="0">Nonaktif</option>
        </select>
      </div>

      <LoadingSkeleton v-if="loading" :rows="5" height="28px" />
      <ErrorState v-else-if="error" :message="error" @retry="load" />
      <EmptyState
        v-else-if="!users.length"
        title="Pengguna tidak ditemukan"
        description="Tidak ada akun yang sesuai dengan filter."
      />

      <template v-else>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Nama</th>
                <th>University ID</th>
                <th>Email</th>
                <th>Tipe Civitas</th>
                <th>Role</th>
                <th>Status Akun</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="u in users" :key="u.id">
                <td><strong>{{ u.name }}</strong></td>
                <td>{{ u.university_id || '-' }}</td>
                <td>{{ u.email }}</td>
                <td>{{ u.user_type_label || '-' }}</td>
                <td>{{ u.role_label }}</td>
                <td>
                  <StatusBadge
                    :status="u.is_active ? 'completed' : 'rejected'"
                    :label="u.is_active ? 'Aktif' : 'Nonaktif'"
                  />
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <PaginationBar :meta="meta" @change="changePage" />
      </template>
    </div>
  </FacilitatorLayout>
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
</style>
