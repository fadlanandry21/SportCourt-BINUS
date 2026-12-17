<script setup>
import { reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { UserPlus, Eye, EyeOff, AlertCircle, ShieldCheck } from 'lucide-vue-next'
import AuthLayout from '@/layouts/AuthLayout.vue'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'
import { extractErrorMessage } from '@/utils/formatters'

const router = useRouter()
const auth = useAuthStore()
const toast = useToast()

const form = reactive({
  name: '',
  email: '',
  university_id: '',
  user_type: 'student',
  password: '',
  password_confirmation: '',
})

const showPassword = ref(false)
const submitting = ref(false)
const errorMessage = ref('')
const fieldErrors = ref({})

const BINUS_EMAIL_REGEX = /^[^@\s]+@binus\.ac\.id$/i

async function handleRegister() {
  errorMessage.value = ''
  fieldErrors.value = {}

  const email = form.email.trim().toLowerCase()
  if (!BINUS_EMAIL_REGEX.test(email)) {
    fieldErrors.value.email = ['Email pendaftaran wajib menggunakan domain @binus.ac.id.']
    return
  }

  if (form.password.length < 6) {
    fieldErrors.value.password = ['Password minimal 6 karakter.']
    return
  }

  if (form.password !== form.password_confirmation) {
    fieldErrors.value.password_confirmation = ['Konfirmasi password tidak cocok.']
    return
  }

  submitting.value = true
  try {
    const user = await auth.register({
      name: form.name.trim(),
      email,
      university_id: form.university_id.trim() || null,
      user_type: form.user_type,
      password: form.password,
      password_confirmation: form.password_confirmation,
    })
    toast.success(`Akun ${user.name} berhasil didaftarkan!`)
    router.replace(auth.homeRouteForRole(user.role))
  } catch (err) {
    if (err?.response?.data?.errors) {
      fieldErrors.value = err.response.data.errors
    }
    errorMessage.value = extractErrorMessage(err, 'Gagal mendaftarkan akun.')
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <AuthLayout>
    <section class="card register-card">
      <div class="card-head">
        <div class="logo-box">BC</div>
        <div>
          <h1 class="section-title" style="font-size: 22px">Daftar Akun BinusCourt</h1>
          <p class="text-sm text-muted" style="margin: 2px 0 0">
            Registrasi khusus menggunakan email <code>@binus.ac.id</code>.
          </p>
        </div>
      </div>

      <div v-if="errorMessage" class="err-banner" role="alert">
        <AlertCircle :size="16" />
        <span>{{ errorMessage }}</span>
      </div>

      <form class="auth-form" @submit.prevent="handleRegister">
        <div class="form-group">
          <label class="form-label" for="reg-name">Nama Lengkap *</label>
          <input
            id="reg-name"
            v-model="form.name"
            type="text"
            required
            class="form-control"
            placeholder="Contoh: Andi Pratama"
            :disabled="submitting"
          />
          <span v-if="fieldErrors.name" class="form-error">{{ fieldErrors.name[0] }}</span>
        </div>

        <div class="form-group">
          <label class="form-label" for="reg-email">Email @binus.ac.id *</label>
          <input
            id="reg-email"
            v-model="form.email"
            type="email"
            required
            autocomplete="email"
            class="form-control"
            placeholder="nama@binus.ac.id"
            :disabled="submitting"
          />
          <span v-if="fieldErrors.email" class="form-error">{{ fieldErrors.email[0] }}</span>
        </div>

        <div class="grid-2">
          <div class="form-group">
            <label class="form-label" for="reg-uid">NIM / University ID</label>
            <input
              id="reg-uid"
              v-model="form.university_id"
              type="text"
              class="form-control"
              placeholder="Opsional (cth: 2602000101)"
              :disabled="submitting"
            />
            <span v-if="fieldErrors.university_id" class="form-error">{{ fieldErrors.university_id[0] }}</span>
          </div>

          <div class="form-group">
            <label class="form-label" for="reg-type">Tipe Civitas</label>
            <select id="reg-type" v-model="form.user_type" class="form-control" :disabled="submitting">
              <option value="student">Mahasiswa</option>
              <option value="lecturer">Dosen</option>
              <option value="staff">Staf</option>
            </select>
          </div>
        </div>

        <div class="grid-2">
          <div class="form-group">
            <label class="form-label" for="reg-pw">Password *</label>
            <div class="pw-wrap">
              <input
                id="reg-pw"
                v-model="form.password"
                :type="showPassword ? 'text' : 'password'"
                required
                minlength="6"
                autocomplete="new-password"
                class="form-control pw-input"
                placeholder="Minimal 6 karakter"
                :disabled="submitting"
              />
              <button
                type="button"
                class="pw-toggle"
                :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                @click="showPassword = !showPassword"
              >
                <EyeOff v-if="showPassword" :size="16" />
                <Eye v-else :size="16" />
              </button>
            </div>
            <span v-if="fieldErrors.password" class="form-error">{{ fieldErrors.password[0] }}</span>
          </div>

          <div class="form-group">
            <label class="form-label" for="reg-pw-confirm">Konfirmasi Password *</label>
            <input
              id="reg-pw-confirm"
              v-model="form.password_confirmation"
              :type="showPassword ? 'text' : 'password'"
              required
              minlength="6"
              autocomplete="new-password"
              class="form-control"
              placeholder="Ulangi password"
              :disabled="submitting"
            />
            <span v-if="fieldErrors.password_confirmation" class="form-error">
              {{ fieldErrors.password_confirmation[0] }}
            </span>
          </div>
        </div>

        <button type="submit" class="btn btn-accent submit-btn" :disabled="submitting">
          <UserPlus :size="18" />
          <span>{{ submitting ? 'Mendaftarkan...' : 'Daftar Akun' }}</span>
        </button>
      </form>

      <div class="auth-switch">
        <span class="text-sm text-muted">Sudah memiliki akun?</span>
        <RouterLink to="/login" class="switch-link">Masuk di sini</RouterLink>
      </div>

      <div class="security-note">
        <ShieldCheck :size="15" />
        <span>Login atau buat akun baru untuk booking lapangan BINUS.</span>
      </div>
    </section>
  </AuthLayout>
</template>

<style scoped>
.register-card {
  width: 100%;
  max-width: 560px;
  padding: 28px;
}

.card-head {
  display: flex;
  align-items: center;
  gap: 14px;
  margin-bottom: 20px;
}

.logo-box {
  width: 46px;
  height: 46px;
  border-radius: 14px;
  background-color: #FFD758;
  color: #123458;
  font-weight: 700;
  font-size: 18px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
}

.err-banner {
  margin-bottom: 14px;
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 12px;
  border-radius: 10px;
  font-size: 13px;
  background-color: var(--status-danger-bg);
  color: var(--status-danger-text);
  border: 1px solid var(--status-danger-border);
}

.auth-form {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.pw-wrap {
  position: relative;
}

.pw-input {
  padding-right: 40px !important;
}

.pw-toggle {
  position: absolute;
  right: 10px;
  top: 50%;
  transform: translateY(-50%);
  background: transparent;
  border: none;
  color: var(--color-text-muted);
  cursor: pointer;
  padding: 4px;
  display: grid;
  place-items: center;
}

.submit-btn {
  width: 100%;
  padding: 12px 16px;
  margin-top: 4px;
}

.auth-switch {
  margin-top: 18px;
  padding-top: 16px;
  border-top: 1px solid var(--color-border);
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  flex-wrap: wrap;
}

.switch-link {
  font-size: 13.5px;
  font-weight: 600;
  color: var(--color-primary);
}

.switch-link:hover {
  text-decoration: underline;
}

.security-note {
  margin-top: 14px;
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  color: var(--color-text-muted);
}
</style>
