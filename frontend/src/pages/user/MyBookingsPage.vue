<script setup>
import { onMounted, reactive, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { CalendarPlus, Search } from 'lucide-vue-next'
import UserLayout from '@/layouts/UserLayout.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import LoadingSkeleton from '@/components/common/LoadingSkeleton.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import PaginationBar from '@/components/common/PaginationBar.vue'
import ConfirmDialog from '@/components/common/ConfirmDialog.vue'
import { bookingService } from '@/services/booking'
import { useToast } from '@/composables/useToast'
import { extractErrorMessage, formatDate, formatTimeRange } from '@/utils/formatters'

const toast = useToast()

const loading = ref(true)
const error = ref('')
const items = ref([])
const meta = ref({ current_page: 1, last_page: 1, total: 0 })

const filters = reactive({
  q: '',
  status: '',
  date_from: '',
  date_to: '',
  sort_by: 'created_at',
  sort_dir: 'desc',
  page: 1,
})

const cancelTarget = ref(null)
const cancelling = ref(false)

async function load() {
  loading.value = true
  error.value = ''
  try {
    const params = {}
    Object.entries(filters).forEach(([k, v]) => {
      if (v !== '' && v !== null) params[k] = v
    })
    const res = await bookingService.list(params)
    items.value = res.data || []
    meta.value = res.meta || { current_page: 1, last_page: 1, total: items.value.length }
  } catch (err) {
    error.value = extractErrorMessage(err, 'Gagal memuat daftar booking.')
  } finally {
    loading.value = false
  }
}

let searchTimer
watch(
  () => filters.q,
  () => {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(() => {
      filters.page = 1
      load()
    }, 300)
  }
)

watch(
  () => [filters.status, filters.date_from, filters.date_to, filters.sort_by, filters.sort_dir],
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

async function confirmCancel() {
  if (!cancelTarget.value) return
  cancelling.value = true
  try {
    await bookingService.cancel(cancelTarget.value.id)
    toast.success(`Booking ${cancelTarget.value.booking_code} berhasil dibatalkan.`)
    cancelTarget.value = null
    await load()
  } catch (err) {
    toast.error(extractErrorMessage(err, 'Gagal membatalkan booking.'))
  } finally {
    cancelling.value = false
  }
}
</script>

<template>
  <UserLayout>
    <div class="page-head">
      <div>
        <h1 class="page-title">My Bookings</h1>
        <p class="text-muted" style="margin: 4px 0 0">Daftar seluruh pengajuan dan riwayat booking Anda.</p>
      </div>
      <RouterLink to="/user/book" class="btn btn-accent">
        <CalendarPlus :size="18" />
        <span>Book a Court</span>
      </RouterLink>
    </div>

    <div class="card" style="margin-top: 18px">
      <div class="filter-bar">
        <div class="search-wrap">
          <Search :size="15" class="search-icon" />
          <input
            v-model="filters.q"
            type="search"
            class="form-control search-input"
            placeholder="Cari kode booking..."
          />
        </div>
        <select v-model="filters.status" class="form-control">
          <option value="">Semua Status</option>
          <option value="pending">Menunggu Persetujuan</option>
          <option value="confirmed">Disetujui</option>
          <option value="rejected">Ditolak</option>
          <option value="cancelled">Dibatalkan</option>
          <option value="expired">Kedaluwarsa</option>
          <option value="completed">Selesai</option>
          <option value="no_show">Tidak Hadir</option>
        </select>
        <input v-model="filters.date_from" type="date" class="form-control" aria-label="Dari tanggal" />
        <input v-model="filters.date_to" type="date" class="form-control" aria-label="Sampai tanggal" />
        <select v-model="filters.sort_by" class="form-control">
          <option value="created_at">Urut: Pengajuan</option>
          <option value="slot_date">Urut: Jadwal Slot</option>
          <option value="status">Urut: Status</option>
        </select>
      </div>

      <LoadingSkeleton v-if="loading" :rows="5" height="30px" />
      <ErrorState v-else-if="error" :message="error" @retry="load" />
      <EmptyState
        v-else-if="!items.length"
        title="Belum ada booking"
        description="Tidak ada data booking yang sesuai dengan filter saat ini."
      >
        <template #action>
          <RouterLink to="/user/book" class="btn btn-primary btn-sm">Buat Booking Baru</RouterLink>
        </template>
      </EmptyState>

      <template v-else>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Kode Booking</th>
                <th>Fasilitas &amp; Olahraga</th>
                <th>Tanggal</th>
                <th>Jam</th>
                <th>Status</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="b in items" :key="b.id">
                <td><strong>{{ b.booking_code }}</strong></td>
                <td>
                  <div>{{ b.sport?.name }}</div>
                  <div class="text-xs text-muted">{{ b.facility?.name }}</div>
                </td>
                <td>{{ formatDate(b.slot?.slot_date) }}</td>
                <td>{{ formatTimeRange(b.slot?.start_time, b.slot?.end_time) }}</td>
                <td><StatusBadge :status="b.status" :label="b.status_label" /></td>
                <td>
                  <div class="row-actions">
                    <RouterLink :to="`/user/bookings/${b.id}`" class="btn btn-outline btn-sm">Detail</RouterLink>
                    <button
                      v-if="b.can_cancel"
                      type="button"
                      class="btn btn-danger btn-sm"
                      @click="cancelTarget = b"
                    >
                      Batalkan
                    </button>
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
      :open="Boolean(cancelTarget)"
      title="Batalkan Booking"
      :message="`Yakin ingin membatalkan booking ${cancelTarget?.booking_code}? Slot akan dilepas untuk pengguna lain.`"
      confirm-label="Ya, Batalkan"
      danger
      :loading="cancelling"
      @close="cancelTarget = null"
      @confirm="confirmCancel"
    />
  </UserLayout>
</template>

<style scoped>
.page-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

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
  min-width: 210px !important;
}

.row-actions {
  display: flex;
  gap: 8px;
}
</style>
