<script setup>
import { ref, watch } from 'vue'
import { X } from 'lucide-vue-next'

const props = defineProps({
  open: Boolean,
  title: {
    type: String,
    default: 'Konfirmasi Tindakan',
  },
  message: {
    type: String,
    default: 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
  },
  confirmLabel: {
    type: String,
    default: 'Konfirmasi',
  },
  cancelLabel: {
    type: String,
    default: 'Batal',
  },
  danger: {
    type: Boolean,
    default: false,
  },
  requireReason: {
    type: Boolean,
    default: false,
  },
  reasonLabel: {
    type: String,
    default: 'Alasan',
  },
  reasonPlaceholder: {
    type: String,
    default: 'Tuliskan alasan minimal 3 karakter...',
  },
  loading: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['close', 'confirm'])

const reason = ref('')
const error = ref('')

watch(
  () => props.open,
  (isOpen) => {
    if (isOpen) {
      reason.value = ''
      error.value = ''
    }
  }
)

function handleConfirm() {
  if (props.requireReason) {
    const trimmed = reason.value.trim()
    if (trimmed.length < 3) {
      error.value = `${props.reasonLabel} wajib diisi minimal 3 karakter.`
      return
    }
    emit('confirm', trimmed)
    return
  }
  emit('confirm')
}
</script>

<template>
  <Teleport to="body">
    <div v-if="open" class="modal-backdrop" @click.self="!loading && $emit('close')">
      <div class="modal-card" role="dialog" aria-modal="true" :aria-label="title">
        <div class="modal-head">
          <h3 class="section-title">{{ title }}</h3>
          <button
            type="button"
            class="icon-btn"
            :disabled="loading"
            aria-label="Tutup dialog"
            @click="$emit('close')"
          >
            <X :size="18" />
          </button>
        </div>
        <p class="modal-msg">{{ message }}</p>

        <div v-if="requireReason" class="form-group" style="margin-top: 12px">
          <label class="form-label" for="dialog-reason">{{ reasonLabel }} *</label>
          <textarea
            id="dialog-reason"
            v-model="reason"
            rows="3"
            class="form-control"
            :placeholder="reasonPlaceholder"
            :disabled="loading"
          />
          <span v-if="error" class="form-error">{{ error }}</span>
        </div>

        <div class="modal-actions">
          <button type="button" class="btn btn-outline" :disabled="loading" @click="$emit('close')">
            {{ cancelLabel }}
          </button>
          <button
            type="button"
            class="btn"
            :class="danger ? 'btn-danger' : 'btn-primary'"
            :disabled="loading"
            @click="handleConfirm"
          >
            {{ loading ? 'Memproses...' : confirmLabel }}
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
  background-color: rgba(16, 25, 35, 0.6);
  backdrop-filter: blur(2px);
  display: grid;
  place-items: center;
  padding: 16px;
  z-index: 60;
}

.modal-card {
  width: 100%;
  max-width: 460px;
  background-color: var(--color-surface);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  box-shadow: var(--shadow-md);
  padding: 22px;
}

.modal-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 10px;
}

.icon-btn {
  background: transparent;
  border: none;
  color: var(--color-text-muted);
  cursor: pointer;
  padding: 4px;
  border-radius: 8px;
}

.icon-btn:hover {
  background-color: var(--color-surface-muted);
  color: var(--color-text);
}

.modal-msg {
  margin: 0;
  font-size: 14px;
  color: var(--color-text-muted);
}

.modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 20px;
}
</style>
