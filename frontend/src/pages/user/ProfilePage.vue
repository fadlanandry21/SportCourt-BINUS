<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { Camera, Save, Trash2, ShieldCheck } from 'lucide-vue-next'
import UserLayout from '@/layouts/UserLayout.vue'
import AdminLayout from '@/layouts/AdminLayout.vue'
import AvatarCropModal from '@/components/common/AvatarCropModal.vue'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'
import { extractErrorMessage, formatDateTime } from '@/utils/formatters'

const auth = useAuthStore()
const toast = useToast()
const LayoutComponent = computed(() => (auth.role === 'admin' ? AdminLayout : UserLayout))

const form = reactive({
  name: '',
  university_id: '',
  user_type: 'student',
  phone: '',
})

const saving = ref(false)
const uploadingAvatar = ref(false)
const fileInput = ref(null)
const cropModalOpen = ref(false)
const cropImageSrc = ref('')
const fieldErrors = ref({})

watch(
  () => auth.user,
  (u) => {
    if (u) {
      form.name = u.name || ''
      form.university_id = u.university_id || ''
      form.user_type = u.user_type || 'student'
      form.phone = u.phone || ''
    }
  },
  { immediate: true }
)

async function handleSaveProfile() {
  fieldErrors.value = {}
  saving.value = true
  try {
    await auth.updateProfile({
      name: form.name.trim(),
      university_id: form.university_id.trim() || null,
      user_type: form.user_type,
      phone: form.phone.trim() || null,
    })
    toast.success('Data profil berhasil diperbarui.')
  } catch (err) {
    if (err?.response?.data?.errors) {
      fieldErrors.value = err.response.data.errors
    }
    toast.error(extractErrorMessage(err, 'Gagal memperbarui profil.'))
  } finally {
    saving.value = false
  }
}

function triggerFilePicker() {
  fileInput.value?.click()
}

function handleAvatarChange(event) {
  const file = event.target.files?.[0]
  if (!file) return

  const allowedTypes = ['image/jpeg', 'image/png', 'image/webp']
  if (!allowedTypes.includes(file.type)) {
    toast.error('Format foto harus JPG, PNG, atau WEBP.')
    event.target.value = ''
    return
  }

  if (file.size > 5 * 1024 * 1024) {
    toast.error('Ukuran file sumber maksimal 5 MB.')
    event.target.value = ''
    return
  }

  const reader = new FileReader()
  reader.onload = () => {
    cropImageSrc.value = String(reader.result || '')
    cropModalOpen.value = true
  }
  reader.readAsDataURL(file)
  event.target.value = ''
}

async function handleConfirmCroppedAvatar(croppedFile) {
  uploadingAvatar.value = true
  try {
    await auth.uploadAvatar(croppedFile)
    cropModalOpen.value = false
    cropImageSrc.value = ''
    toast.success('Foto profil berhasil diperbarui.')
  } catch (err) {
    toast.error(extractErrorMessage(err, 'Gagal mengunggah foto profil.'))
  } finally {
    uploadingAvatar.value = false
  }
}

async function handleRemoveAvatar() {
  uploadingAvatar.value = true
  try {
    await auth.deleteAvatar()
    toast.success('Foto profil dihapus.')
  } catch (err) {
    toast.error(extractErrorMessage(err, 'Gagal menghapus foto profil.'))
  } finally {
    uploadingAvatar.value = false
  }
}
</script>

<template>
  <component :is="LayoutComponent">
    <h1 class="page-title">Profil Pengguna</h1>
    <p class="text-muted" style="margin: 4px 0 18px">
      Kelola foto profil dan data diri akun BinusCourt Anda.
    </p>

    <div v-if="auth.user" class="profile-layout">
      <!-- Avatar Card -->
      <section class="card avatar-card">
        <div class="avatar-preview">
          <img
            v-if="auth.user.avatar_url"
            :src="auth.user.avatar_url"
            :alt="auth.user.name"
            class="avatar-img"
          />
          <div v-else class="avatar-initials">
            {{ auth.user.name?.slice(0, 2).toUpperCase() }}
          </div>
        </div>

        <h2 class="section-title" style="margin-top: 12px">{{ auth.user.name }}</h2>
        <div class="text-xs text-muted">{{ auth.user.email }}</div>
        <div class="role-pill">{{ auth.user.role_label }}</div>

        <input
          ref="fileInput"
          type="file"
          accept="image/jpeg,image/png,image/webp"
          class="sr-only"
          @change="handleAvatarChange"
        />

        <div class="avatar-actions">
          <button
            type="button"
            class="btn btn-primary btn-sm"
            :disabled="uploadingAvatar"
            @click="triggerFilePicker"
          >
            <Camera :size="15" />
            <span>{{ uploadingAvatar ? 'Mengunggah...' : 'Change Photo' }}</span>
          </button>

          <button
            v-if="auth.user.avatar_url"
            type="button"
            class="btn btn-outline btn-sm"
            :disabled="uploadingAvatar"
            @click="handleRemoveAvatar"
          >
            <Trash2 :size="15" />
            <span>Hapus</span>
          </button>
        </div>

        <p class="text-xs text-muted" style="margin: 10px 0 0">
          Format JPG, PNG, atau WEBP. Maksimal 2 MB.
        </p>
      </section>

      <!-- Edit Personal Info Card -->
      <section class="card">
        <h2 class="section-title" style="margin-bottom: 14px">Edit Data Diri</h2>

        <form class="profile-form" @submit.prevent="handleSaveProfile">
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label" for="prof-name">Nama Lengkap *</label>
              <input
                id="prof-name"
                v-model="form.name"
                type="text"
                required
                class="form-control"
                :disabled="saving"
              />
              <span v-if="fieldErrors.name" class="form-error">{{ fieldErrors.name[0] }}</span>
            </div>

            <div class="form-group">
              <label class="form-label" for="prof-email">Email BINUS (Read-only)</label>
              <input
                id="prof-email"
                :value="auth.user.email"
                type="email"
                disabled
                class="form-control"
              />
            </div>

            <div class="form-group">
              <label class="form-label" for="prof-uid">NIM / University ID</label>
              <input
                id="prof-uid"
                v-model="form.university_id"
                type="text"
                class="form-control"
                placeholder="Contoh: 2602000101"
                :disabled="saving"
              />
              <span v-if="fieldErrors.university_id" class="form-error">
                {{ fieldErrors.university_id[0] }}
              </span>
            </div>

            <div class="form-group">
              <label class="form-label" for="prof-type">Tipe Civitas</label>
              <select
                id="prof-type"
                v-model="form.user_type"
                class="form-control"
                :disabled="saving"
              >
                <option value="student">Mahasiswa</option>
                <option value="lecturer">Dosen</option>
                <option value="staff">Staf</option>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label" for="prof-phone">No. Telepon / WhatsApp</label>
              <input
                id="prof-phone"
                v-model="form.phone"
                type="text"
                class="form-control"
                placeholder="Contoh: 081234567890"
                :disabled="saving"
              />
            </div>

            <div class="form-group">
              <label class="form-label">Login Terakhir</label>
              <input
                :value="formatDateTime(auth.user.last_login_at)"
                type="text"
                disabled
                class="form-control"
              />
            </div>
          </div>

          <div class="form-footer">
            <button type="submit" class="btn btn-primary" :disabled="saving">
              <Save :size="16" />
              <span>{{ saving ? 'Menyimpan...' : 'Simpan Perubahan' }}</span>
            </button>
          </div>
        </form>

        <div class="sso-readonly">
          <ShieldCheck :size="16" />
          <span>
            Email <code>@binus.ac.id</code> dan Role aplikasi dikelola oleh sistem &amp; Admin.
          </span>
        </div>
      </section>
    </div>

    <AvatarCropModal
      :open="cropModalOpen"
      :image-src="cropImageSrc"
      :submitting="uploadingAvatar"
      @close="cropModalOpen = false"
      @confirm="handleConfirmCroppedAvatar"
    />
  </component>
</template>

<style scoped>
.profile-layout {
  display: grid;
  grid-template-columns: 300px 1fr;
  gap: 20px;
  align-items: start;
}

@media (max-width: 860px) {
  .profile-layout {
    grid-template-columns: 1fr;
  }
}

.avatar-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
}

.avatar-preview {
  width: 112px;
  height: 112px;
  border-radius: 50%;
  overflow: hidden;
  border: 3px solid var(--color-accent);
  background-color: var(--color-surface-muted);
  display: grid;
  place-items: center;
}

.avatar-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.avatar-initials {
  font-size: 32px;
  font-weight: 700;
  color: var(--color-primary);
}

.role-pill {
  margin-top: 8px;
  padding: 4px 12px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 600;
  background-color: var(--color-surface-muted);
  color: var(--color-primary);
}

.avatar-actions {
  margin-top: 16px;
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  justify-content: center;
}

.sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
}

.profile-form {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.form-footer {
  display: flex;
  justify-content: flex-end;
}

.sso-readonly {
  margin-top: 18px;
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px;
  border-radius: var(--radius-sm);
  border: 1px solid var(--color-border);
  font-size: 12.5px;
  color: var(--color-text-muted);
}
</style>
