<script setup>
import { onMounted, reactive, ref } from 'vue'
import { Plus, Building2, Save } from 'lucide-vue-next'
import FacilitatorLayout from '@/layouts/FacilitatorLayout.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import LoadingSkeleton from '@/components/common/LoadingSkeleton.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import { facilityService } from '@/services/facility'
import { useToast } from '@/composables/useToast'
import { extractErrorMessage } from '@/utils/formatters'

const toast = useToast()

const loading = ref(true)
const error = ref('')
const facilities = ref([])
const allSports = ref([])

const editingId = ref(null)
const saving = ref(false)
const form = reactive({
  name: '',
  location: '',
  description: '',
  is_active: true,
  sport_ids: [],
})

async function load() {
  loading.value = true
  error.value = ''
  try {
    const [facRes, spRes] = await Promise.all([
      facilityService.list(),
      facilityService.listSports(),
    ])
    facilities.value = facRes.data || []
    allSports.value = spRes.data || []
  } catch (err) {
    error.value = extractErrorMessage(err, 'Gagal memuat data fasilitas.')
  } finally {
    loading.value = false
  }
}

onMounted(load)

function startCreate() {
  editingId.value = 'new'
  form.name = ''
  form.location = ''
  form.description = ''
  form.is_active = true
  form.sport_ids = allSports.value.map((s) => s.id)
}

function startEdit(fac) {
  editingId.value = fac.id
  form.name = fac.name
  form.location = fac.location || ''
  form.description = fac.description || ''
  form.is_active = Boolean(fac.is_active)
  form.sport_ids = (fac.sports || []).map((s) => s.id)
}

async function saveFacility() {
  if (!form.name.trim()) {
    toast.error('Nama fasilitas wajib diisi.')
    return
  }
  if (!form.sport_ids.length) {
    toast.error('Pilih minimal satu olahraga.')
    return
  }
  saving.value = true
  try {
    if (editingId.value === 'new') {
      await facilityService.create({ ...form })
      toast.success('Fasilitas baru berhasil ditambahkan.')
    } else {
      await facilityService.update(editingId.value, {
        name: form.name,
        location: form.location,
        description: form.description,
        is_active: form.is_active,
      })
      await facilityService.syncSports(editingId.value, form.sport_ids)
      toast.success('Data fasilitas berhasil diperbarui.')
    }
    editingId.value = null
    await load()
  } catch (err) {
    toast.error(extractErrorMessage(err, 'Gagal menyimpan fasilitas.'))
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <FacilitatorLayout>
    <div class="page-head">
      <div>
        <h1 class="page-title">Facility Management</h1>
        <p class="text-muted" style="margin: 4px 0 0">
          Kelola fasilitas olahraga dan daftar cabang olahraga yang tersedia.
        </p>
      </div>
      <button type="button" class="btn btn-primary btn-sm" @click="startCreate">
        <Plus :size="16" />
        <span>Tambah Fasilitas</span>
      </button>
    </div>

    <div v-if="editingId !== null" class="card" style="margin-top: 18px">
      <h2 class="section-title" style="margin-bottom: 14px">
        {{ editingId === 'new' ? 'Tambah Fasilitas Baru' : 'Edit Fasilitas' }}
      </h2>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label" for="fac-name">Nama Fasilitas *</label>
          <input id="fac-name" v-model="form.name" type="text" class="form-control" />
        </div>
        <div class="form-group">
          <label class="form-label" for="fac-loc">Lokasi</label>
          <input id="fac-loc" v-model="form.location" type="text" class="form-control" />
        </div>
      </div>
      <div class="form-group" style="margin-top: 12px">
        <label class="form-label" for="fac-desc">Deskripsi</label>
        <textarea id="fac-desc" v-model="form.description" rows="2" class="form-control" />
      </div>

      <div class="form-group" style="margin-top: 12px">
        <label class="form-label">Olahraga Tersedia *</label>
        <div class="sport-checks">
          <label v-for="sp in allSports" :key="sp.id" class="check-pill">
            <input v-model="form.sport_ids" type="checkbox" :value="sp.id" />
            <span>{{ sp.name }}</span>
          </label>
        </div>
      </div>

      <div class="form-group" style="margin-top: 12px">
        <label class="check-pill" style="width: fit-content">
          <input v-model="form.is_active" type="checkbox" />
          <span>Fasilitas Aktif (Nonaktifkan daripada menghapus data historis)</span>
        </label>
      </div>

      <div class="form-actions">
        <button type="button" class="btn btn-outline btn-sm" @click="editingId = null">Batal</button>
        <button type="button" class="btn btn-primary btn-sm" :disabled="saving" @click="saveFacility">
          <Save :size="15" />
          <span>{{ saving ? 'Menyimpan...' : 'Simpan Fasilitas' }}</span>
        </button>
      </div>
    </div>

    <div class="card" style="margin-top: 18px">
      <LoadingSkeleton v-if="loading" :rows="4" height="36px" />
      <ErrorState v-else-if="error" :message="error" @retry="load" />
      <EmptyState v-else-if="!facilities.length" title="Belum ada fasilitas" />

      <div v-else class="fac-list">
        <div v-for="fac in facilities" :key="fac.id" class="fac-card">
          <div class="fac-head">
            <div class="fac-title">
              <Building2 :size="18" />
              <div>
                <strong>{{ fac.name }}</strong>
                <div class="text-xs text-muted">{{ fac.location || 'Lokasi belum ditentukan' }}</div>
              </div>
            </div>
            <div style="display: flex; align-items: center; gap: 10px">
              <StatusBadge
                :status="fac.is_active ? 'completed' : 'rejected'"
                :label="fac.is_active ? 'Aktif' : 'Nonaktif'"
              />
              <button type="button" class="btn btn-outline btn-sm" @click="startEdit(fac)">Edit</button>
            </div>
          </div>
          <p v-if="fac.description" class="text-sm text-muted" style="margin: 8px 0">
            {{ fac.description }}
          </p>
          <div class="sport-tags">
            <span v-for="sp in fac.sports" :key="sp.id" class="sport-tag">{{ sp.name }}</span>
          </div>
        </div>
      </div>
    </div>
  </FacilitatorLayout>
</template>

<style scoped>
.page-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.sport-checks {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.check-pill {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 7px 12px;
  border-radius: 10px;
  border: 1px solid var(--color-border);
  background-color: var(--color-surface-muted);
  cursor: pointer;
  font-size: 13px;
}

.form-actions {
  display: flex;
  gap: 10px;
  justify-content: flex-end;
  margin-top: 16px;
}

.fac-list {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.fac-card {
  padding: 16px;
  border-radius: var(--radius-md);
  border: 1px solid var(--color-border);
  background-color: var(--color-surface-muted);
}

.fac-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.fac-title {
  display: flex;
  align-items: center;
  gap: 10px;
}

.sport-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: 8px;
}

.sport-tag {
  font-size: 12px;
  font-weight: 600;
  padding: 3px 10px;
  border-radius: 999px;
  background-color: var(--color-surface);
  border: 1px solid var(--color-border);
}
</style>
