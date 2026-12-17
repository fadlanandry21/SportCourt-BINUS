<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { ChevronLeft, ChevronRight } from 'lucide-vue-next'
import FacilitatorLayout from '@/layouts/FacilitatorLayout.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import LoadingSkeleton from '@/components/common/LoadingSkeleton.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import { facilityService } from '@/services/facility'
import { bookingService } from '@/services/booking'
import { extractErrorMessage, formatDate, todayIsoDate } from '@/utils/formatters'

const router = useRouter()

const viewMode = ref('daily') // daily | weekly | monthly
const anchorDate = ref(todayIsoDate())
const sportFilter = ref('')
const statusFilter = ref('')

const loading = ref(true)
const error = ref('')
const sports = ref([])
const dailyAvailability = ref(null)
const rangeReservations = ref([])

function addDays(dateStr, delta) {
  const [y, m, d] = dateStr.split('-').map(Number)
  const dt = new Date(y, m - 1, d + delta)
  return `${dt.getFullYear()}-${String(dt.getMonth() + 1).padStart(2, '0')}-${String(dt.getDate()).padStart(2, '0')}`
}

function getRangeBounds() {
  const [y, m, d] = anchorDate.value.split('-').map(Number)
  const dt = new Date(y, m - 1, d)
  if (viewMode.value === 'weekly') {
    const start = new Date(dt)
    start.setDate(dt.getDate() - dt.getDay())
    const end = new Date(start)
    end.setDate(start.getDate() + 6)
    return [start, end]
  }
  const start = new Date(y, m - 1, 1)
  const end = new Date(y, m, 0)
  return [start, end]
}

function toIso(dt) {
  return `${dt.getFullYear()}-${String(dt.getMonth() + 1).padStart(2, '0')}-${String(dt.getDate()).padStart(2, '0')}`
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    if (!sports.value.length) {
      const spRes = await facilityService.listSports()
      sports.value = spRes.data || []
    }

    if (viewMode.value === 'daily') {
      const res = await facilityService.getAvailability({ date: anchorDate.value })
      dailyAvailability.value = res.data
    } else {
      const [start, end] = getRangeBounds()
      const params = {
        date_from: toIso(start),
        date_to: toIso(end),
        per_page: 100,
        sort_by: 'slot_date',
        sort_dir: 'asc',
      }
      if (sportFilter.value) params.sport_id = sportFilter.value
      if (statusFilter.value) params.status = statusFilter.value
      const res = await bookingService.list(params)
      rangeReservations.value = res.data || []
    }
  } catch (err) {
    error.value = extractErrorMessage(err, 'Gagal memuat kalender jadwal.')
  } finally {
    loading.value = false
  }
}

const filteredDailySlots = computed(() => {
  const slots = dailyAvailability.value?.slots || []
  return slots.filter((s) => {
    if (statusFilter.value) {
      const mapped = statusFilter.value === 'confirmed' ? 'booked' : statusFilter.value
      if (s.status !== mapped && s.status !== statusFilter.value) return false
    }
    if (sportFilter.value && s.active_reservation) {
      const sportName = sports.value.find((sp) => String(sp.id) === String(sportFilter.value))?.name
      if (sportName && s.active_reservation.sport_name !== sportName) return false
    } else if (sportFilter.value && !s.active_reservation) {
      return false
    }
    return true
  })
})

function stepAnchor(dir) {
  if (viewMode.value === 'daily') {
    anchorDate.value = addDays(anchorDate.value, dir)
  } else if (viewMode.value === 'weekly') {
    anchorDate.value = addDays(anchorDate.value, dir * 7)
  } else {
    const [y, m] = anchorDate.value.split('-').map(Number)
    const dt = new Date(y, m - 1 + dir, 1)
    anchorDate.value = toIso(dt)
  }
}

function openSlotDetail(slot) {
  if (slot.active_reservation?.id) {
    router.push(`/facilitator/bookings/${slot.active_reservation.id}`)
  }
}

watch([viewMode, anchorDate, sportFilter, statusFilter], load)
onMounted(load)
</script>

<template>
  <FacilitatorLayout>
    <div class="sched-head">
      <div>
        <h1 class="page-title">Booking Calendar &amp; Schedule</h1>
        <p class="text-muted" style="margin: 4px 0 0">
          Satu timeline fasilitas fisik bersama ({{ dailyAvailability?.facility?.name || 'University Sports Hall' }}).
        </p>
      </div>
      <div class="mode-tabs">
        <button
          v-for="m in [
            { id: 'daily', label: 'Harian' },
            { id: 'weekly', label: 'Mingguan' },
            { id: 'monthly', label: 'Bulanan' },
          ]"
          :key="m.id"
          type="button"
          class="btn btn-sm"
          :class="viewMode === m.id ? 'btn-primary' : 'btn-outline'"
          @click="viewMode = m.id"
        >
          {{ m.label }}
        </button>
      </div>
    </div>

    <div class="card" style="margin-top: 18px">
      <div class="filter-bar">
        <button type="button" class="btn btn-outline btn-sm" @click="stepAnchor(-1)">
          <ChevronLeft :size="16" />
        </button>
        <input v-model="anchorDate" type="date" class="form-control" />
        <button type="button" class="btn btn-outline btn-sm" @click="stepAnchor(1)">
          <ChevronRight :size="16" />
        </button>

        <select v-model="sportFilter" class="form-control">
          <option value="">Semua Olahraga</option>
          <option v-for="sp in sports" :key="sp.id" :value="sp.id">{{ sp.name }}</option>
        </select>

        <select v-model="statusFilter" class="form-control">
          <option value="">Semua Status</option>
          <option value="available">Available</option>
          <option value="pending">Pending</option>
          <option value="confirmed">Confirmed / Booked</option>
          <option value="blocked">Blocked</option>
        </select>
      </div>

      <LoadingSkeleton v-if="loading" :rows="5" height="32px" />
      <ErrorState v-else-if="error" :message="error" @retry="load" />

      <template v-else-if="viewMode === 'daily'">
        <EmptyState
          v-if="!filteredDailySlots.length"
          title="Tidak ada slot pada tampilan ini"
          description="Fasilitas tutup atau tidak ada slot yang sesuai filter."
        />
        <div v-else class="timeline-grid">
          <div
            v-for="sl in filteredDailySlots"
            :key="sl.id"
            class="timeline-slot"
            :class="{ clickable: Boolean(sl.active_reservation) }"
            @click="openSlotDetail(sl)"
          >
            <div class="slot-left">
              <strong>{{ sl.start_time }} – {{ sl.end_time }} WIB</strong>
              <span v-if="sl.active_reservation" class="text-sm">
                {{ sl.active_reservation.booking_code }} • {{ sl.active_reservation.sport_name }} •
                {{ sl.active_reservation.user_name }}
              </span>
              <span v-else-if="sl.status === 'blocked'" class="text-sm text-muted">
                Ditutup: {{ sl.block_reason }}
              </span>
              <span v-else class="text-sm text-muted">Slot kosong siap dipesan</span>
            </div>
            <StatusBadge :status="sl.status" :label="sl.status_label" />
          </div>
        </div>
      </template>

      <template v-else>
        <EmptyState
          v-if="!rangeReservations.length"
          title="Belum ada jadwal terisi pada periode ini"
          description="Tidak ada booking pada rentang tanggal dan filter yang dipilih."
        />
        <div v-else class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Tanggal</th>
                <th>Jam</th>
                <th>Kode</th>
                <th>Olahraga</th>
                <th>Pemesan</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="r in rangeReservations"
                :key="r.id"
                style="cursor: pointer"
                @click="router.push(`/facilitator/bookings/${r.id}`)"
              >
                <td>{{ formatDate(r.slot?.slot_date) }}</td>
                <td>{{ r.slot?.start_time }} – {{ r.slot?.end_time }}</td>
                <td><strong>{{ r.booking_code }}</strong></td>
                <td>{{ r.sport?.name }}</td>
                <td>{{ r.user?.name }}</td>
                <td><StatusBadge :status="r.status" :label="r.status_label" /></td>
              </tr>
            </tbody>
          </table>
        </div>
      </template>
    </div>
  </FacilitatorLayout>
</template>

<style scoped>
.sched-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.mode-tabs {
  display: flex;
  gap: 8px;
}

.timeline-grid {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.timeline-slot {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  padding: 12px 16px;
  border-radius: var(--radius-md);
  border: 1px solid var(--color-border);
  background-color: var(--color-surface-muted);
}

.timeline-slot.clickable {
  cursor: pointer;
}

.timeline-slot.clickable:hover {
  border-color: var(--color-primary);
}

.slot-left {
  display: flex;
  flex-direction: column;
  gap: 2px;
}
</style>
