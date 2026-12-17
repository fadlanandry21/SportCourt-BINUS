import { defineStore } from 'pinia'
import { ref } from 'vue'
import { facilityService } from '@/services/facility'
import { bookingService } from '@/services/booking'
import { todayIsoDate } from '@/utils/formatters'

export const useBookingStore = defineStore('booking', () => {
  const selectedDate = ref(todayIsoDate())
  const selectedSportId = ref(null)
  const availability = ref(null)
  const loadingAvailability = ref(false)
  const availabilityError = ref('')

  async function fetchAvailability(params = {}) {
    loadingAvailability.value = true
    availabilityError.value = ''
    try {
      const date = params.date || selectedDate.value
      const sportId = params.sport_id !== undefined ? params.sport_id : selectedSportId.value
      const query = { date }
      if (sportId) query.sport_id = sportId
      if (params.facility_id) query.facility_id = params.facility_id

      const res = await facilityService.getAvailability(query)
      availability.value = res.data

      if (!selectedSportId.value && res.data?.facility?.sports?.length) {
        selectedSportId.value = res.data.facility.sports[0].id
      }
      return res.data
    } catch (err) {
      availabilityError.value = err?.response?.data?.message || 'Gagal memuat ketersediaan slot.'
      throw err
    } finally {
      loadingAvailability.value = false
    }
  }

  async function createReservation(payload) {
    const res = await bookingService.create(payload)
    await fetchAvailability()
    return res
  }

  return {
    selectedDate,
    selectedSportId,
    availability,
    loadingAvailability,
    availabilityError,
    fetchAvailability,
    createReservation,
  }
})
