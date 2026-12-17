<script setup>
import { ref, watch } from 'vue'
import { Calendar, Clock, MapPin, Trophy, UserCheck, X, Info } from 'lucide-vue-next'
import { formatDate, formatTimeRange } from '@/utils/formatters'

const props = defineProps({
  open: Boolean,
  facility: { type: Object, default: null },
  sport: { type: Object, default: null },
  slotItem: { type: Object, default: null },
  user: { type: Object, default: null },
  submitting: { type: Boolean, default: false },
})

const emit = defineEmits(['close', 'confirm'])
const notes = ref('')

watch(
  () => props.open,
  (val) => {
    if (val) notes.value = ''
  }
)
</script>

<template>
  <Teleport to="body">
    <div v-if="open && slotItem" class="modal-backdrop" @click.self="!submitting && $emit('close')">
      <div class="modal-card" role="dialog" aria-modal="true" aria-label="Review Pemesanan">
        <div class="modal-head">
          <div>
            <h2 class="section-title">Konfirmasi Pemesanan Lapangan</h2>
            <p class="text-sm text-muted" style="margin: 2px 0 0">
              Periksa kembali detail booking sebelum mengirim pengajuan.
            </p>
          </div>
          <button
            type="button"
            class="icon-btn"
            :disabled="submitting"
            aria-label="Tutup modal"
            @click="$emit('close')"
          >
            <X :size="18" />
          </button>
        </div>

        <div class="review-list">
          <div class="review-row">
            <MapPin :size="16" />
            <div>
              <div class="text-xs text-muted">Fasilitas Bersama</div>
              <div class="review-val">{{ facility?.name }}</div>
            </div>
          </div>
          <div class="review-row">
            <Trophy :size="16" />
            <div>
              <div class="text-xs text-muted">Jenis Olahraga</div>
              <div class="review-val">{{ sport?.name }}</div>
            </div>
          </div>
          <div class="review-row">
            <Calendar :size="16" />
            <div>
              <div class="text-xs text-muted">Tanggal Penggunaan</div>
              <div class="review-val">{{ formatDate(slotItem.slot_date) }}</div>
            </div>
          </div>
          <div class="review-row">
            <Clock :size="16" />
            <div>
              <div class="text-xs text-muted">Jam Slot</div>
              <div class="review-val">{{ formatTimeRange(slotItem.start_time, slotItem.end_time) }}</div>
            </div>
          </div>
          <div class="review-row">
            <UserCheck :size="16" />
            <div>
              <div class="text-xs text-muted">Pemesan</div>
              <div class="review-val">
                {{ user?.name }} ({{ user?.university_id || user?.email }})
              </div>
            </div>
          </div>
        </div>

        <div class="notice-box">
          <Info :size="16" />
          <span>
            Booking baru berstatus <strong>Menunggu Persetujuan</strong> dan slot langsung ditahan
            selama <strong>30 menit</strong>. Jika belum diproses Facilitator dalam 30 menit,
            booking otomatis kedaluwarsa.
          </span>
        </div>

        <div class="form-group" style="margin-top: 14px">
          <label class="form-label" for="booking-notes">Catatan Tambahan (Opsional)</label>
          <textarea
            id="booking-notes"
            v-model="notes"
            rows="2"
            maxlength="500"
            class="form-control"
            placeholder="Contoh: Latihan UKM / sparring internal"
            :disabled="submitting"
          />
        </div>

        <div class="modal-actions">
          <button type="button" class="btn btn-outline" :disabled="submitting" @click="$emit('close')">
            Kembali
          </button>
          <button
            type="button"
            class="btn btn-accent"
            :disabled="submitting"
            @click="emit('confirm', notes.trim() || null)"
          >
            {{ submitting ? 'Mengirim Pengajuan...' : 'Ajukan Booking' }}
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<style scoped>
.modal-backdrop {
  position: fixed;
  inset: 0;
  background-color: rgba(16, 25, 35, 0.62);
  backdrop-filter: blur(2px);
  display: grid;
  place-items: center;
  padding: 16px;
  z-index: 60;
}

.modal-card {
  width: 100%;
  max-width: 520px;
  background-color: var(--color-surface);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  box-shadow: var(--shadow-md);
  padding: 22px;
}

.modal-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 12px;
  margin-bottom: 16px;
}

.icon-btn {
  background: transparent;
  border: none;
  color: var(--color-text-muted);
  cursor: pointer;
  padding: 4px;
  border-radius: 8px;
}

.review-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 14px;
  border-radius: var(--radius-md);
  background-color: var(--color-surface-muted);
}

.review-row {
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--color-primary);
}

.review-val {
  font-weight: 600;
  font-size: 13.5px;
  color: var(--color-text);
}

.notice-box {
  margin-top: 14px;
  display: flex;
  gap: 10px;
  align-items: flex-start;
  padding: 12px;
  border-radius: var(--radius-sm);
  background-color: var(--status-pending-bg);
  color: var(--status-pending-text);
  border: 1px solid var(--status-pending-border);
  font-size: 12.5px;
}

.modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 18px;
}
</style>
