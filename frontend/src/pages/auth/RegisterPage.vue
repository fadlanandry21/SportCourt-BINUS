<script setup>
import { reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { UserPlus, Eye, EyeOff, AlertCircle, ShieldCheck } from 'lucide-vue-next'
import AuthLayout from '@/layouts/AuthLayout.vue'
import { landingConfig as cfg } from '@/config/landingConfig'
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
    <div class="shell">
      <section class="visual">
        <img :src="cfg.hero.imageUrl" :alt="cfg.hero.imageAlt" />
        <div>
          <h2>Satu akun untuk semua lapangan.</h2>
          <p>Daftar dengan email BINUS, lalu booking futsal, badminton, basket, atau voli.</p>
        </div>
      </section>

      <section class="panel">
        <div class="brand">
          <img src="/images/favicon.png" alt="Binus SportCourt" class="logo-img" />
          <strong>Binus SportCourt</strong>
        </div>
        <h1>Buat akun baru</h1>
        <p class="muted">Kolom bertanda * wajib diisi.</p>

        <div v-if="errorMessage" class="error" role="alert">
          <AlertCircle :size="16" />
          <span>{{ errorMessage }}</span>
        </div>

        <form @submit.prevent="handleRegister">
          <div class="full">
            <label class="form-label" for="reg-name">Nama Lengkap *</label>
            <input id="reg-name" v-model="form.name" type="text" required autocomplete="name"
              class="form-control" placeholder="Contoh: Andi Pratama" :disabled="submitting" />
            <span v-if="fieldErrors.name" class="form-error">{{ fieldErrors.name[0] }}</span>
          </div>

          <div class="full">
            <label class="form-label" for="reg-email">Email BINUS *</label>
            <input id="reg-email" v-model="form.email" type="email" required autocomplete="email"
              class="form-control" placeholder="nama@binus.ac.id" :disabled="submitting" />
            <span v-if="fieldErrors.email" class="form-error">{{ fieldErrors.email[0] }}</span>
          </div>

          <div>
            <label class="form-label" for="reg-uid">NIM / University ID *</label>
            <input id="reg-uid" v-model="form.university_id" type="text" required class="form-control"
              placeholder="Masukkan NIM/NIDN/Identitas Anda" :disabled="submitting" />
            <span v-if="fieldErrors.university_id" class="form-error">{{ fieldErrors.university_id[0] }}</span>
          </div>

          <div>
            <label class="form-label" for="reg-type">Tipe Civitas</label>
            <select id="reg-type" v-model="form.user_type" class="form-control" :disabled="submitting">
              <option value="student">Mahasiswa</option>
              <option value="lecturer">Dosen</option>
              <option value="staff">Staf</option>
            </select>
            <span v-if="fieldErrors.user_type" class="form-error">{{ fieldErrors.user_type[0] }}</span>
          </div>

          <div>
            <label class="form-label" for="reg-pw">Password *</label>
            <div class="field">
              <input id="reg-pw" v-model="form.password" :type="showPassword ? 'text' : 'password'"
                required minlength="6" autocomplete="new-password" class="form-control pw"
                placeholder="Minimal 6 karakter" :disabled="submitting" />
              <button type="button" class="toggle"
                :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                @click="showPassword = !showPassword">
                <EyeOff v-if="showPassword" :size="17" />
                <Eye v-else :size="17" />
              </button>
            </div>
            <span v-if="fieldErrors.password" class="form-error">{{ fieldErrors.password[0] }}</span>
          </div>

          <div>
            <label class="form-label" for="reg-pw-confirm">Konfirmasi Password *</label>
            <input id="reg-pw-confirm" v-model="form.password_confirmation"
              :type="showPassword ? 'text' : 'password'" required minlength="6"
              autocomplete="new-password" class="form-control" placeholder="Ulangi password"
              :disabled="submitting" />
            <span v-if="fieldErrors.password_confirmation" class="form-error">
              {{ fieldErrors.password_confirmation[0] }}
            </span>
          </div>

          <button type="submit" class="btn btn-accent submit full" :disabled="submitting">
            <UserPlus :size="18" />
            <span>{{ submitting ? 'Mendaftarkan...' : 'Daftar Akun' }}</span>
          </button>
        </form>

        <p class="switch muted">
          Sudah punya akun?
          <RouterLink to="/login">Masuk di sini</RouterLink>
        </p>
        <p class="note">
          <ShieldCheck :size="15" />
          Registrasi khusus email @binus.ac.id.
        </p>
      </section>
    </div>
  </AuthLayout>
</template>

<style scoped>
.shell { width: 100%; max-width: 1040px; display: grid; grid-template-columns: 1.05fr .95fr; gap: 12px; padding: 12px; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 28px; box-shadow: var(--shadow-md); }
h1, h2, p { margin: 0; }
h1, h2, p { margin: 0; }

.visual { position: relative; isolation: isolate; overflow: hidden; display: flex; align-items: flex-end; padding: 32px; border-radius: 20px; background: #123458; color: #fff; }
.visual img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; z-index: -2; }
.visual::after { content: ''; position: absolute; inset: 0; z-index: -1; background: linear-gradient(rgba(10,32,57,.2), rgba(10,32,57,.96) 80%); }
.visual h2 { font-size: clamp(24px, 2.6vw, 32px); line-height: 1.18; letter-spacing: -0.025em; }
.visual p { margin-top: 12px; font-size: 14px; line-height: 1.6; color: rgba(255,255,255,.85); }

.panel { min-width: 0; padding: 28px 32px; }
.brand { display: flex; align-items: center; gap: 10px; margin-bottom: 24px; }
.logo { display: grid; place-items: center; width: 40px; height: 40px; border-radius: 12px; background: #123458; color: #FFD758; font-weight: 700; }
.logo-img { height: 60px; width: auto; border-radius: 10px; object-fit: contain; background: #fff; padding: 3px 6px; border: 1px solid var(--color-border); }
h1 { margin-bottom: 6px; font-size: 26px; letter-spacing: -0.02em; }
.muted { font-size: 14px; color: var(--color-text-muted); }

.error { display: flex; align-items: center; gap: 8px; margin-top: 16px; padding: 10px 12px; border-radius: 10px; font-size: 13px; background: var(--status-danger-bg); color: var(--status-danger-text); border: 1px solid var(--status-danger-border); }

form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); align-items: start; gap: 16px 14px; margin-top: 22px; }
.full { grid-column: 1 / -1; }
.form-control { width: 100%; height: 46px; border-radius: 12px; }
.form-error { display: block; margin-top: 4px; }
.field { position: relative; }
.field .pw { padding-right: 46px; }
.toggle { position: absolute; right: 6px; top: 50%; transform: translateY(-50%); display: grid; place-items: center; padding: 8px; border: 0; background: transparent; color: var(--color-text-muted); cursor: pointer; }
.submit { height: 48px; justify-content: center; border-radius: 12px; }

.switch { margin-top: 22px; text-align: center; }
.switch a { font-weight: 600; color: var(--color-primary); }
.switch a:hover { text-decoration: underline; }
.note { display: flex; align-items: center; justify-content: center; gap: 7px; margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--color-border); font-size: 12px; color: var(--color-text-muted); }
a:focus-visible, button:focus-visible { outline: 3px solid #FFD758; outline-offset: 2px; }

@media (max-width: 860px) {
  .shell { grid-template-columns: 1fr; max-width: 560px; }
  .visual { display: none; }
}
@media (max-width: 520px) {
  .panel { padding: 16px 10px; }
  form { grid-template-columns: 1fr; }
}
</style>