<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { MapPin, Calendar, Trophy, RefreshCw, Info } from 'lucide-vue-next'
import UserLayout from '@/layouts/UserLayout.vue'
import TimeSlotCard from '@/components/booking/TimeSlotCard.vue'
import BookingReviewModal from '@/components/booking/BookingReviewModal.vue'
import LoadingSkeleton from '@/components/common/LoadingSkeleton.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import { useAuthStore } from '@/stores/auth'
import { useBookingStore } from '@/stores/booking'
import { useToast } from '@/composables/useToast'
import { extractErrorMessage, formatDate, todayIsoDate } from '@/utils/formatters'

const router = useRouter()
const auth = useAuthStore()
const bookingStore = useBookingStore()
const toast = useToast()

const selectedSlot = ref(null)
const reviewOpen = ref(false)
const submitting = ref(false)

const minDate = todayIsoDate()

const facility = computed(() => bookingStore.availability?.facility || null)
const sports = computed(() => facility.value?.sports || [])
const selectedSport = computed(
  () => sports.value.find((s) => s.id === bookingStore.selectedSportId) || null
)
const slots = computed(() => bookingStore.availability?.slots || [])
const operatingHour = computed(() => bookingStore.availability?.operating_hour || null)

async function refreshAvailability() {
  selectedSlot.value = null
  try {
    await bookingStore.fetchAvailability({
      date: bookingStore.selectedDate,
      sport_id: bookingStore.selectedSportId,
    })
  } catch {
    // Error handled in store
  }
}

watch(
  () => [bookingStore.selectedDate, bookingStore.selectedSportId],
  () => {
    refreshAvailability()
  }
)

onMounted(refreshAvailability)

function handleSelectSlot(slotItem) {
  if (!selectedSport.value) {
    toast.warning('Silakan pilih jenis olahraga terlebih dahulu.')
    return
  }
  selectedSlot.value = slotItem
  reviewOpen.value = true
}

async function handleConfirmBooking(notes) {
  if (!selectedSlot.value || !facility.value || !selectedSport.value || submitting.value) return
  submitting.value = true
  try {
    const res = await bookingStore.createReservation({
      facility_id: facility.value.id,
      sport_id: selectedSport.value.id,
      facility_slot_id: selectedSlot.value.id,
      notes,
    })
    reviewOpen.value = false
    toast.success(`Booking ${res.data.booking_code} berhasil diajukan.`)
    router.push(`/user/bookings/${res.data.id}`)
  } catch (err) {
    toast.error(extractErrorMessage(err, 'Slot tidak tersedia atau terjadi konflik.'))
    reviewOpen.value = false
    await refreshAvailability()
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <UserLayout>
    <div class="page-head">
      <div>
        <h1 class="page-title">Find a Court &amp; Book</h1>
        <p class="text-muted" style="margin: 4px 0 0">
          Satu fasilitas lapangan bersama digunakan bergantian untuk seluruh olahraga.
        </p>
      </div>
      <button type="button" class="btn btn-outline btn-sm" :disabled="bookingStore.loadingAvailability" @click="refreshAvailability">
        <RefreshCw :size="15" />
        <span>Refresh Slot</span>
      </button>
    </div>

    <div class="card" style="margin-top: 18px">
      <div class="controls-grid">
        <div class="form-group">
          <label class="form-label" for="book-date">
            <Calendar :size="14" style="vertical-align: -2px" /> Tanggal Penggunaan
          </label>
          <input
            id="book-date"
            v-model="bookingStore.selectedDate"
            type="date"
            :min="minDate"
            class="form-control"
          />
        </div>

        <div class="form-group">
          <label class="form-label">
            <Trophy :size="14" style="vertical-align: -2px" /> Pilih Olahraga
          </label>
          <div class="sport-selector">
            <button
              v-for="sp in sports"
              :key="sp.id"
              type="button"
              class="sport-chip"
              :class="{ 'sport-chip-active': bookingStore.selectedSportId === sp.id }"
              @click="bookingStore.selectedSportId = sp.id"
            >
              {{ sp.name }}
            </button>
          </div>
        </div>
      </div>

      <div v-if="facility" class="facility-banner">
        <div class="fac-info">
          <MapPin :size="18" />
          <div>
            <strong>{{ facility.name }}</strong>
            <div class="text-xs text-muted">{{ facility.location }}</div>
          </div>
        </div>
        <div class="text-sm">
          <template v-if="operatingHour && operatingHour.is_open">
            Jam Operasional ({{ formatDate(bookingStore.selectedDate) }}):
            <strong>{{ operatingHour.open_time }} – {{ operatingHour.close_time }} WIB</strong>
          </template>
          <template v-else>
            <strong>Fasilitas Tutup pada hari ini</strong>
          </template>
        </div>
      </div>

      <div class="shared-note">
        <Info :size="15" />
        <span>
          Jika satu jam sudah berstatus <strong>Menunggu Persetujuan</strong> atau
          <strong>Terpesan</strong> oleh olahraga lain, jam tersebut tidak dapat dipesan ulang.
        </span>
      </div>
    </div>

    <div class="card" style="margin-top: 18px">
      <div class="card-header">
        <h2 class="section-title">Slot Waktu Per Jam</h2>
        <div class="legend">
          <span class="legend-item"><i class="dot dot-avail" /> Tersedia</span>
          <span class="legend-item"><i class="dot dot-pend" /> Pending</span>
          <span class="legend-item"><i class="dot dot-book" /> Terpesan</span>
          <span class="legend-item"><i class="dot dot-block" /> Ditutup</span>
        </div>
      </div>

      <LoadingSkeleton v-if="bookingStore.loadingAvailability" :rows="4" height="56px" />
      <ErrorState
        v-else-if="bookingStore.availabilityError"
        :message="bookingStore.availabilityError"
        @retry="refreshAvailability"
      />
      <EmptyState
        v-else-if="!slots.length"
        title="Tidak ada slot tersedia"
        description="Fasilitas tutup pada tanggal ini atau slot belum dibuka oleh Facilitator."
      />
      <div v-else class="slots-grid">
        <TimeSlotCard
          v-for="slotItem in slots"
          :key="slotItem.id"
          :slot-item="slotItem"
          :selected="selectedSlot?.id === slotItem.id"
          @select="handleSelectSlot"
        />
      </div>
    </div>

    <BookingReviewModal
      :open="reviewOpen"
      :facility="facility"
      :sport="selectedSport"
      :slot-item="selectedSlot"
      :user="auth.user"
      :submitting="submitting"
      @close="reviewOpen = false"
      @confirm="handleConfirmBooking"
    />
  </UserLayout>
</template>

<style scoped>
.page-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}

.controls-grid {
  display: grid;
  grid-template-columns: 240px 1fr;
  gap: 18px;
  align-items: end;
}

@media (max-width: 720px) {
  .controls-grid {
    grid-template-columns: 1fr;
  }
}

.sport-selector {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.sport-chip {
  padding: 9px 16px;
  border-radius: 12px;
  border: 1px solid var(--color-border);
  background-color: var(--color-surface-muted);
  color: var(--color-text);
  font-weight: 600;
  font-size: 13.5px;
  cursor: pointer;
  transition: all 0.15s ease;
}

.sport-chip-active {
  background-color: #123458;
  color: #ffffff;
  border-color: #123458;
}

.dark .sport-chip-active {
  background-color: var(--color-accent);
  color: #101923;
  border-color: var(--color-accent);
}

.facility-banner {
  margin-top: 16px;
  padding: 14px 16px;
  border-radius: var(--radius-md);
  background-color: var(--color-surface-muted);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}

.fac-info {
  display: flex;
  align-items: center;
  gap: 10px;
}

.shared-note {
  margin-top: 12px;
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12.5px;
  color: var(--color-text-muted);
}

.legend {
  display: flex;
  flex-wrap: wrap;
  gap: 14px;
  font-size: 12px;
}

.legend-item {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.dot {
  width: 10px;
  height: 10px;
  border-radius: 999px;
  display: inline-block;
}

.dot-avail { background-color: #10B981; }
.dot-pend { background-color: #F59E0B; }
.dot-book { background-color: #3B82F6; }
.dot-block { background-color: #EF4444; }

.slots-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
  gap: 12px;
}
</style>
