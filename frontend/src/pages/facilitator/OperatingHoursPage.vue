<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { Save, Sparkles } from 'lucide-vue-next'
import FacilitatorLayout from '@/layouts/FacilitatorLayout.vue'
import LoadingSkeleton from '@/components/common/LoadingSkeleton.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import { facilityService } from '@/services/facility'
import { useToast } from '@/composables/useToast'
import { DAY_NAMES, extractErrorMessage, todayIsoDate } from '@/utils/formatters'

const toast = useToast()

const loading = ref(true)
const error = ref('')
const facilities = ref([])
const selectedFacilityId = ref(null)
const hours = ref([])
const saving = ref(false)
const generating = ref(false)

const previewDay = ref(1)
const genForm = reactive({
  start_date: todayIsoDate(),
  end_date: todayIsoDate(),
})

async function loadFacilities() {
  loading.value = true
  error.value = ''
  try {
    const res = await facilityService.list()
    facilities.value = res.data || []
    if (facilities.value.length && !selectedFacilityId.value) {
      selectedFacilityId.value = facilities.value[0].id
    }
    if (selectedFacilityId.value) {
      await loadHours()
    }
  } catch (err) {
    error.value = extractErrorMessage(err, 'Gagal memuat jam operasional.')
  } finally {
    loading.value = false
  }
}

async function loadHours() {
  const res = await facilityService.getOperatingHours(selectedFacilityId.value)
  const existing = res.data || []
  hours.value = DAY_NAMES.map((_, dayIdx) => {
    const found = existing.find((item) => item.day_of_week === dayIdx)
    return {
      day_of_week: dayIdx,
      is_open: found ? Boolean(found.is_open) : true,
      open_time: found ? found.open_time : '06:00',
      close_time: found ? found.close_time : '19:00',
    }
  })
}

onMounted(loadFacilities)

const previewSlots = computed(() => {
  const row = hours.value.find((h) => h.day_of_week === Number(previewDay.value))
  if (!row || !row.is_open || !row.open_time || !row.close_time) return []
  const [oh, om] = row.open_time.split(':').map(Number)
  const [ch, cm] = row.close_time.split(':').map(Number)
  const startMin = oh * 60 + om
  const endMin = ch * 60 + cm
  if (endMin <= startMin) return []

  const list = []
  for (let cur = startMin; cur + 60 <= endMin; cur += 60) {
    const s = `${String(Math.floor(cur / 60)).padStart(2, '0')}:${String(cur % 60).padStart(2, '0')}`
    const e = `${String(Math.floor((cur + 60) / 60)).padStart(2, '0')}:${String((cur + 60) % 60).padStart(2, '0')}`
    list.push(`${s} – ${e}`)
  }
  return list
})

async function saveHours() {
  for (const row of hours.value) {
    if (row.is_open && row.close_time <= row.open_time) {
      toast.error(`Jam tutup harus setelah jam buka pada hari ${DAY_NAMES[row.day_of_week]}.`)
      return
    }
  }
  saving.value = true
  try {
    await facilityService.updateOperatingHours(selectedFacilityId.value, hours.value)
    toast.success('Jam operasional berhasil diperbarui tanpa merusak booking yang sudah ada.')
    await loadHours()
  } catch (err) {
    toast.error(extractErrorMessage(err, 'Gagal menyimpan jam operasional.'))
  } finally {
    saving.value = false
  }
}

async function generateSlots() {
  generating.value = true
  try {
    const res = await facilityService.generateSlots(selectedFacilityId.value, { ...genForm })
    toast.success(`Slot digenerate: ${res.data.created} baru, ${res.data.skipped} sudah ada.`)
  } catch (err) {
    toast.error(extractErrorMessage(err, 'Gagal generate slot.'))
  } finally {
    generating.value = false
  }
}
</script>

<template>
  <FacilitatorLayout>
    <h1 class="page-title">Operating Hours &amp; Slot Generator</h1>
    <p class="text-muted" style="margin: 4px 0 18px">
      Atur jam buka/tutup per hari. Perubahan jadwal tidak akan merusak booking aktif atau historis.
    </p>

    <LoadingSkeleton v-if="loading" :rows="6" height="32px" />
    <ErrorState v-else-if="error" :message="error" @retry="loadFacilities" />

    <template v-else>
      <div class="grid-2">
        <section class="card">
          <div class="card-header">
            <h2 class="section-title">Konfigurasi Mingguan</h2>
            <select v-model="selectedFacilityId" class="form-control" style="width: auto" @change="loadHours">
              <option v-for="fac in facilities" :key="fac.id" :value="fac.id">{{ fac.name }}</option>
            </select>
          </div>

          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Hari</th>
                  <th>Status</th>
                  <th>Jam Buka</th>
                  <th>Jam Tutup</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="row in hours" :key="row.day_of_week">
                  <td><strong>{{ DAY_NAMES[row.day_of_week] }}</strong></td>
                  <td>
                    <label class="open-toggle">
                      <input v-model="row.is_open" type="checkbox" />
                      <span>{{ row.is_open ? 'Buka' : 'Tutup' }}</span>
                    </label>
                  </td>
                  <td>
                    <input
                      v-model="row.open_time"
                      type="time"
                      class="form-control"
                      :disabled="!row.is_open"
                    />
                  </td>
                  <td>
                    <input
                      v-model="row.close_time"
                      type="time"
                      class="form-control"
                      :disabled="!row.is_open"
                    />
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div style="display: flex; justify-content: flex-end; margin-top: 16px">
            <button type="button" class="btn btn-primary" :disabled="saving" @click="saveHours">
              <Save :size="16" />
              <span>{{ saving ? 'Menyimpan...' : 'Simpan Jam Operasional' }}</span>
            </button>
          </div>
        </section>

        <div style="display: flex; flex-direction: column; gap: 20px">
          <section class="card">
            <div class="card-header">
              <h2 class="section-title">Preview Slot (Durasi 1 Jam)</h2>
              <select v-model="previewDay" class="form-control" style="width: auto">
                <option v-for="(name, idx) in DAY_NAMES" :key="idx" :value="idx">{{ name }}</option>
              </select>
            </div>
            <div v-if="previewSlots.length" class="preview-pills">
              <span v-for="p in previewSlots" :key="p" class="preview-pill">{{ p }} WIB</span>
            </div>
            <p v-else class="text-sm text-muted">Tidak ada slot (hari tutup atau jam tutup tidak valid).</p>
          </section>

          <section class="card">
            <h2 class="section-title" style="margin-bottom: 12px">Generate Slot Rentang Tanggal</h2>
            <div class="grid-2">
              <div class="form-group">
                <label class="form-label" for="gen-start">Tanggal Mulai</label>
                <input id="gen-start" v-model="genForm.start_date" type="date" class="form-control" />
              </div>
              <div class="form-group">
                <label class="form-label" for="gen-end">Tanggal Selesai</label>
                <input id="gen-end" v-model="genForm.end_date" type="date" class="form-control" />
              </div>
            </div>
            <div style="margin-top: 14px">
              <button type="button" class="btn btn-accent" :disabled="generating" @click="generateSlots">
                <Sparkles :size="16" />
                <span>{{ generating ? 'Memproses...' : 'Generate Slot' }}</span>
              </button>
            </div>
          </section>
        </div>
      </div>
    </template>
  </FacilitatorLayout>
</template>

<style scoped>
.open-toggle {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  cursor: pointer;
}

.preview-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.preview-pill {
  font-size: 12.5px;
  font-weight: 600;
  padding: 6px 10px;
  border-radius: 10px;
  background-color: var(--color-surface-muted);
  border: 1px solid var(--color-border);
}
</style>
