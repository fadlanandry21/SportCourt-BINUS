<script setup>
import { ref, watch } from 'vue'
import { Cropper } from 'vue-advanced-cropper'
import 'vue-advanced-cropper/dist/style.css'
import { RotateCcw, ZoomIn, ZoomOut, X, Check } from 'lucide-vue-next'

const props = defineProps({
  open: Boolean,
  imageSrc: {
    type: String,
    default: '',
  },
  submitting: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['close', 'confirm'])

const cropperRef = ref(null)
const previewUrl = ref('')

watch(
  () => props.open,
  (isOpen) => {
    if (!isOpen) {
      previewUrl.value = ''
    }
  }
)

function onCropChange({ canvas }) {
  if (canvas) {
    previewUrl.value = canvas.toDataURL('image/jpeg', 0.85)
  }
}

function zoomIn() {
  cropperRef.value?.zoom(1.2)
}

function zoomOut() {
  cropperRef.value?.zoom(0.8)
}

function resetCrop() {
  cropperRef.value?.reset()
}

function handleConfirm() {
  const result = cropperRef.value?.getResult()
  if (!result?.canvas) return

  result.canvas.toBlob(
    (blob) => {
      if (!blob) return
      const file = new File([blob], 'avatar.jpg', { type: 'image/jpeg' })
      emit('confirm', file)
    },
    'image/jpeg',
    0.9
  )
}
</script>

<template>
  <Teleport to="body">
    <div v-if="open" class="modal-backdrop" @click.self="!submitting && $emit('close')">
      <div class="crop-modal" role="dialog" aria-modal="true" aria-label="Edit Foto Profil">
        <div class="modal-head">
          <div>
            <h2 class="section-title">Sesuaikan Foto Profil</h2>
            <p class="text-xs text-muted" style="margin: 2px 0 0">
              Geser, zoom, dan atur area crop (rasio 1:1) sebelum menyimpan.
            </p>
          </div>
          <button
            type="button"
            class="icon-btn"
            :disabled="submitting"
            aria-label="Tutup editor"
            @click="$emit('close')"
          >
            <X :size="18" />
          </button>
        </div>

        <div class="crop-workspace">
          <div class="cropper-box">
            <Cropper
              ref="cropperRef"
              class="cropper-el"
              :src="imageSrc"
              :stencil-props="{ aspectRatio: 1 }"
              image-restriction="stencil"
              @change="onCropChange"
            />
          </div>

          <div class="preview-side">
            <div class="text-xs text-muted" style="font-weight: 600">Preview Avatar</div>
            <div class="preview-circle">
              <img v-if="previewUrl" :src="previewUrl" alt="Preview hasil crop" />
            </div>

            <div class="zoom-controls">
              <button
                type="button"
                class="btn btn-outline btn-sm"
                :disabled="submitting"
                title="Zoom Out"
                @click="zoomOut"
              >
                <ZoomOut :size="15" />
              </button>
              <button
                type="button"
                class="btn btn-outline btn-sm"
                :disabled="submitting"
                title="Zoom In"
                @click="zoomIn"
              >
                <ZoomIn :size="15" />
              </button>
              <button
                type="button"
                class="btn btn-outline btn-sm"
                :disabled="submitting"
                title="Reset"
                @click="resetCrop"
              >
                <RotateCcw :size="15" />
                <span>Reset</span>
              </button>
            </div>
          </div>
        </div>

        <div class="modal-actions">
          <button type="button" class="btn btn-outline" :disabled="submitting" @click="$emit('close')">
            Cancel
          </button>
          <button type="button" class="btn btn-primary" :disabled="submitting" @click="handleConfirm">
            <Check :size="16" />
            <span>{{ submitting ? 'Menyimpan...' : 'Save Photo' }}</span>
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
  background-color: rgba(16, 25, 35, 0.68);
  backdrop-filter: blur(3px);
  display: grid;
  place-items: center;
  padding: 16px;
  z-index: 70;
}

.crop-modal {
  width: 100%;
  max-width: 680px;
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

.crop-workspace {
  display: grid;
  grid-template-columns: 1fr 190px;
  gap: 18px;
  align-items: center;
}

@media (max-width: 640px) {
  .crop-workspace {
    grid-template-columns: 1fr;
  }
}

.cropper-box {
  height: 320px;
  border-radius: 14px;
  overflow: hidden;
  background-color: #0d1620;
  border: 1px solid var(--color-border);
}

.cropper-el {
  height: 100%;
  width: 100%;
}

.preview-side {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  padding: 16px;
  border-radius: 14px;
  background-color: var(--color-surface-muted);
}

.preview-circle {
  width: 112px;
  height: 112px;
  border-radius: 50%;
  overflow: hidden;
  border: 3px solid var(--color-accent);
  background-color: var(--color-surface);
}

.preview-circle img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.zoom-controls {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  justify-content: center;
}

.modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 18px;
}
</style>
