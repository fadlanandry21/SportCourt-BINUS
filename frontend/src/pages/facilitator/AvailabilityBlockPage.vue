<script setup>
import { onMounted, ref, watch } from 'vue'
import { ShieldBan, Unlock } from 'lucide-vue-next'
import FacilitatorLayout from '@/layouts/FacilitatorLayout.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import LoadingSkeleton from '@/components/common/LoadingSkeleton.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import ConfirmDialog from '@/components/common/ConfirmDialog.vue'
import { facilityService } from '@/services/facility'
import { useToast } from '@/composables/useToast'
import { extractErrorMessage, formatDate, todayIsoDate } from '@/utils/formatters'

const toast = useToast()

const selectedDate = ref(todayIsoDate())
const loading = ref(true)
const error = ref('')
const availability = ref(null)

const blockTarget = ref(null)
const unblockTarget = ref(null)
const processing = ref(false)

async function load() {
  loading.value = true
  error.value = ''
  try {
    const res = await facilityService.getAvailability({ date: selectedDate.value })
    availability.value = res.data
  } catch (err) {
    error.value = extractErrorMessage(err, 'Gagal memuat slot availability.')
  } finally {
    loading.value = false
  }
}

watch(selectedDate, load)
onMounted(load)

async function handleBlock(reason) {
  if (!blockTarget.value) return
  processing.value = true
  try {
    await facilityService.blockSlot(blockTarget.value.id, reason)
    toast.success('Slot berhasil diblokir.')
    blockTarget.value = null
    await load()
  } catch (err) {
    toast.error(extractErrorMessage(err, 'Gagal memblokir slot.'))
    blockTarget.value = null
    await load()
  } finally {
    processing.value = false
  }
}

async function handleUnblock() {
  if (!unblockTarget.value) return
  processing.value = true
  try {
    await facilityService.unblockSlot(unblockTarget.value.id)
    toast.success('Blokir slot dibatalkan.')
    unblockTarget.value = null
    await load()
  } catch (err) {
    toast.error(extractErrorMessage(err, 'Gagal membuka blokir slot.'))
  } finally {
    processing.value = false
  }
}
</script>

<template>
  <FacilitatorLayout>
    <h1 class="page-title">Availability &amp; Blocked Slots</h1>
    <p class="text-muted" style="margin: 4px 0 18px">
      Tutup slot waktu untuk maintenance atau acara kampus. Slot dengan booking aktif tidak dapat diblokir langsung.
    </p>

    <div class="card">
      <div class="filter-bar">
        <div class="form-group">
          <label class="form-label" for="block-date">Pilih Tanggal</label>
          <input id="block-date" v-model="selectedDate" type="date" class="form-control" />
        </div>
        <div v-if="availability?.facility" class="text-sm text-muted">
          Fasilitas: <strong>{{ availability.facility.name }}</strong> • {{ formatDate(selectedDate) }}
        </div>
      </div>

      <LoadingSkeleton v-if="loading" :rows="5" height="34px" />
      <ErrorState v-else-if="error" :message="error" @retry="load" />
      <EmptyState
        v-else-if="!availability?.slots?.length"
        title="Tidak ada slot pada tanggal ini"
        description="Fasilitas tutup atau slot belum digenerate."
      />

      <div v-else class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Jam Slot</th>
              <th>Status</th>
              <th>Keterangan / Booking</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="sl in availability.slots" :key="sl.id">
              <td><strong>{{ sl.start_time }} – {{ sl.end_time }} WIB</strong></td>
              <td><StatusBadge :status="sl.status" :label="sl.status_label" /></td>
              <td>
                <template v-if="sl.status === 'blocked'">
                  {{ sl.block_reason }}
                </template>
                <template v-else-if="sl.active_reservation">
                  {{ sl.active_reservation.booking_code }} ({{ sl.active_reservation.sport_name }} — {{ sl.active_reservation.user_name }})
                </template>
                <template v-else>
                  <span class="text-muted">-</span>
                </template>
              </td>
              <td>
                <button
                  v-if="sl.status === 'available'"
                  type="button"
                  class="btn btn-danger btn-sm"
                  @click="blockTarget = sl"
                >
                  <ShieldBan :size="14" />
                  <span>Blokir Slot</span>
                </button>
                <button
                  v-else-if="sl.status === 'blocked'"
                  type="button"
                  class="btn btn-outline btn-sm"
                  @click="unblockTarget = sl"
                >
                  <Unlock :size="14" />
                  <span>Buka Blokir</span>
                </button>
                <span v-else class="text-xs text-muted">Terkunci oleh booking aktif</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <ConfirmDialog
      :open="Boolean(blockTarget)"
      title="Blokir Slot Waktu"
      :message="`Tutup slot ${blockTarget?.start_time}–${blockTarget?.end_time} pada ${formatDate(selectedDate)}?`"
      confirm-label="Blokir Slot"
      danger
      require-reason
      reason-label="Alasan Penutupan (Maintenance / Event)"
      :loading="processing"
      @close="blockTarget = null"
      @confirm="handleBlock"
    />

    <ConfirmDialog
      :open="Boolean(unblockTarget)"
      title="Buka Blokir Slot"
      :message="`Kembalikan slot ${unblockTarget?.start_time}–${unblockTarget?.end_time} menjadi tersedia?`"
      confirm-label="Buka Blokir"
      :loading="processing"
      @close="unblockTarget = null"
      @confirm="handleUnblock"
    />
  </FacilitatorLayout>
</template>
