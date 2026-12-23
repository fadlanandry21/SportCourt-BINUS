<script setup>
import { onMounted, reactive, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { Search } from 'lucide-vue-next'
import FacilitatorLayout from '@/layouts/FacilitatorLayout.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import LoadingSkeleton from '@/components/common/LoadingSkeleton.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import PaginationBar from '@/components/common/PaginationBar.vue'
import ConfirmDialog from '@/components/common/ConfirmDialog.vue'
import { bookingService } from '@/services/booking'
import { facilityService } from '@/services/facility'
import { useToast } from '@/composables/useToast'
import { extractErrorMessage, formatDate, formatTimeRange } from '@/utils/formatters'

const route = useRoute()
const toast = useToast()

const loading = ref(true)
const error = ref('')
const items = ref([])
const sports = ref([])
const meta = ref({ current_page: 1, last_page: 1, total: 0 })

const filters = reactive({
  q: '',
  status: typeof route.query.status === 'string' ? route.query.status : '',
  sport_id: '',
  date_from: '',
  date_to: '',
  sort_by: 'created_at',
  sort_dir: 'desc',
  page: 1,
})

const approveTarget = ref(null)
const rejectTarget = ref(null)
const processing = ref(false)

async function loadSports() {
  try {
    const res = await facilityService.listSports()
    sports.value = res.data || []
  } catch {
    // Non-fatal LoadSport
  }
}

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
  () => [filters.status, filters.sport_id, filters.date_from, filters.date_to, filters.sort_by, filters.sort_dir],
  () => {
    filters.page = 1
    load()
  }
)

onMounted(() => {
  loadSports()
  load()
})

function changePage(page) {
  filters.page = page
  load()
}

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
    <h1 class="page-title">Booking Management</h1>
    <p class="text-muted" style="margin: 4px 0 18px">
      Kelola seluruh pengajuan booking, proses approval, atau penolakan dengan alasan wajib.
    </p>

    <div class="card">
      <div class="filter-bar">
        <div class="search-wrap">
          <Search :size="15" class="search-icon" />
          <input
            v-model="filters.q"
            type="search"
            class="form-control search-input"
            placeholder="Cari kode / nama / ID..."
          />
        </div>
        <select v-model="filters.status" class="form-control">
          <option value="">Semua Status</option>
          <option value="pending">Pending</option>
          <option value="confirmed">Confirmed</option>
          <option value="rejected">Rejected</option>
          <option value="cancelled">Cancelled</option>
          <option value="expired">Expired</option>
          <option value="completed">Completed</option>
          <option value="no_show">No Show</option>
        </select>
        <select v-model="filters.sport_id" class="form-control">
          <option value="">Semua Olahraga</option>
          <option v-for="sp in sports" :key="sp.id" :value="sp.id">{{ sp.name }}</option>
        </select>
        <input v-model="filters.date_from" type="date" class="form-control" aria-label="Dari tanggal" />
        <input v-model="filters.date_to" type="date" class="form-control" aria-label="Sampai tanggal" />
        <select v-model="filters.sort_by" class="form-control">
          <option value="created_at">Urut: Pengajuan</option>
          <option value="slot_date">Urut: Jadwal Slot</option>
          <option value="status">Urut: Status</option>
        </select>
      </div>

      <LoadingSkeleton v-if="loading" :rows="6" height="30px" />
      <ErrorState v-else-if="error" :message="error" @retry="load" />
      <EmptyState
        v-else-if="!items.length"
        title="Tidak ada data booking"
        description="Belum ada booking yang sesuai dengan kriteria pencarian."
      />

      <template v-else>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Kode</th>
                <th>Pemesan</th>
                <th>Olahraga</th>
                <th>Tanggal &amp; Jam</th>
                <th>Status</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="b in items" :key="b.id">
                <td><strong>{{ b.booking_code }}</strong></td>
                <td>
                  <div>{{ b.user?.name }}</div>
                  <div class="text-xs text-muted">{{ b.user?.university_id }} • {{ b.user?.email }}</div>
                </td>
                <td>{{ b.sport?.name }}</td>
                <td>
                  <div>{{ formatDate(b.slot?.slot_date) }}</div>
                  <div class="text-xs text-muted">{{ formatTimeRange(b.slot?.start_time, b.slot?.end_time) }}</div>
                </td>
                <td><StatusBadge :status="b.status" :label="b.status_label" /></td>
                <td>
                  <div class="row-actions">
                    <button
                      v-if="b.status === 'pending'"
                      type="button"
                      class="btn btn-primary btn-sm"
                      @click="approveTarget = b"
                    >
                      Approve
                    </button>
                    <button
                      v-if="b.status === 'pending'"
                      type="button"
                      class="btn btn-danger btn-sm"
                      @click="rejectTarget = b"
                    >
                      Reject
                    </button>
                    <RouterLink :to="`/facilitator/bookings/${b.id}`" class="btn btn-outline btn-sm">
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
      :open="Boolean(approveTarget)"
      title="Setujui Booking"
      :message="`Setujui booking ${approveTarget?.booking_code} atas nama ${approveTarget?.user?.name}?`"
      confirm-label="Ya, Setujui"
      :loading="processing"
      @close="approveTarget = null"
      @confirm="handleApprove"
    />

    <ConfirmDialog
      :open="Boolean(rejectTarget)"
      title="Tolak Booking"
      :message="`Masukkan alasan penolakan untuk ${rejectTarget?.booking_code}.`"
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
  min-width: 220px !important;
}

.row-actions {
  display: flex;
  gap: 6px;
  flex-wrap: wrap;
}
</style>
