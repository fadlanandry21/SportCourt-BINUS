<script setup>
import { reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { ShieldCheck, LogIn, Eye, EyeOff, AlertCircle, Mail, Lock } from 'lucide-vue-next'
import AuthLayout from '@/layouts/AuthLayout.vue'
import { landingConfig as cfg } from '@/config/landingConfig'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'
import { extractErrorMessage } from '@/utils/formatters'

const router = useRouter()
const auth = useAuthStore()
const toast = useToast()

const form = reactive({
  email: '',
  password: '',
})

const showPassword = ref(false)
const submitting = ref(false)
const errorMessage = ref('')

const BINUS_EMAIL_REGEX = /^[^@\s]+@binus\.ac\.id$/i

async function handleSubmit() {
  errorMessage.value = ''
  const email = form.email.trim().toLowerCase()

  if (!BINUS_EMAIL_REGEX.test(email)) {
    errorMessage.value = 'Email harus menggunakan domain resmi @binus.ac.id.'
    return
  }

  if (!form.password) {
    errorMessage.value = 'Password wajib diisi.'
    return
  }

  submitting.value = true
  try {
    const user = await auth.login({ email, password: form.password })
    toast.success(`Selamat datang, ${user.name}`)
    router.replace(auth.homeRouteForRole(user.role))
  } catch (err) {
    errorMessage.value = extractErrorMessage(err, 'Email atau password tidak valid.')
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
          <h1>Booking lapangan kampus, tanpa jadwal bentrok.</h1>
          <p>Lihat jadwal lapangan bersama secara real-time, lalu ajukan booking.</p>
          <ul aria-label="Olahraga tersedia">
            <li>Futsal</li>
            <li>Badminton</li>
            <li>Basket</li>
            <li>Voli</li>
          </ul>
          <small>Operasional 06.00 – 19.00 WIB, slot 1 jam</small>
        </div>
      </section>

      <section class="panel">
        <div class="brand">
          <img src="/images/binus-sportcourt-logo.webp" alt="Binus SportCourt" class="logo-img" />
          <strong>Binus SportCourt</strong>
        </div>
        <h2>Masuk ke akun Anda</h2>
        <p class="muted">Gunakan email <strong>@binus.ac.id</strong> Anda.</p>

        <div v-if="errorMessage" class="error" role="alert">
          <AlertCircle :size="16" />
          <span>{{ errorMessage }}</span>
        </div>

        <form @submit.prevent="handleSubmit">
          <div>
            <label class="form-label" for="login-email">Email BINUS</label>
            <div class="field">
              <Mail :size="17" class="field-icon" />
              <input id="login-email" v-model="form.email" type="email" required autocomplete="email"
                class="form-control" placeholder="nama@binus.ac.id" :disabled="submitting" />
            </div>
          </div>

          <div>
            <label class="form-label" for="login-password">Password</label>
            <div class="field">
              <Lock :size="17" class="field-icon" />
              <input id="login-password" v-model="form.password" :type="showPassword ? 'text' : 'password'"
                required autocomplete="current-password" class="form-control pw"
                placeholder="Masukkan password" :disabled="submitting" />
              <button type="button" class="toggle"
                :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                @click="showPassword = !showPassword">
                <EyeOff v-if="showPassword" :size="17" />
                <Eye v-else :size="17" />
              </button>
            </div>
          </div>

          <button type="submit" class="btn btn-primary submit" :disabled="submitting">
            <LogIn :size="18" />
            <span>{{ submitting ? 'Memproses...' : 'Masuk' }}</span>
          </button>
        </form>

        <p class="switch muted">
          Belum punya akun?
          <RouterLink to="/register">Daftar sekarang</RouterLink>
        </p>
        <p class="note">
          <ShieldCheck :size="15" />
          Gunakan Email & Password BINUS untuk login  
        </p>
      </section>
    </div>
  </AuthLayout>
</template>

<style scoped>
.shell { width: 100%; max-width: 1040px; display: grid; grid-template-columns: 1.05fr .95fr; gap: 12px; padding: 12px; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 28px; box-shadow: var(--shadow-md); }
h1, h2, p { margin: 0; }

.visual { position: relative; isolation: isolate; overflow: hidden; min-height: 600px; display: flex; align-items: flex-end; padding: 36px; border-radius: 20px; background: #123458; color: #fff; }
.visual img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; z-index: -2; }
.visual::after { content: ''; position: absolute; inset: 0; z-index: -1; background: linear-gradient(rgba(10,32,57,.2), rgba(10,32,57,.96) 75%); }
.visual h1 { font-size: clamp(26px, 3vw, 36px); line-height: 1.15; letter-spacing: -0.025em; }
.visual p { margin-top: 12px; font-size: 14.5px; line-height: 1.6; color: rgba(255,255,255,.85); }
.visual ul { list-style: none; display: flex; flex-wrap: wrap; gap: 8px; padding: 0; margin: 20px 0; }
.visual li { padding: 5px 13px; border-radius: 99px; border: 1px solid rgba(255,255,255,.3); background: rgba(255,255,255,.1); font-size: 12px; font-weight: 600; }
.visual small { color: #FFD758; font-size: 12px; }

.panel { align-self: center; width: 100%; max-width: 400px; margin: 0 auto; padding: 28px 24px; }
.brand { display: flex; align-items: center; gap: 10px; margin-bottom: 36px; }
.logo { display: grid; place-items: center; width: 40px; height: 40px; border-radius: 12px; background: #123458; color: #FFD758; font-weight: 700; }
.logo-img { height: 60px; width: auto; border-radius: 10px; object-fit: contain; background: #fff; padding: 3px 6px; border: 1px solid var(--color-border); }
h2 { margin-bottom: 6px; font-size: 26px; letter-spacing: -0.02em; }
.muted { font-size: 14px; color: var(--color-text-muted); }

.error { display: flex; align-items: center; gap: 8px; margin-top: 18px; padding: 10px 12px; border-radius: 10px; font-size: 13px; background: var(--status-danger-bg); color: var(--status-danger-text); border: 1px solid var(--status-danger-border); }

form { display: grid; gap: 18px; margin-top: 24px; }
.field { position: relative; }
.field .form-control { width: 100%; height: 48px; padding-left: 42px; border-radius: 12px; }
.field .pw { padding-right: 46px; }
.field-icon { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--color-text-muted); pointer-events: none; }
.toggle { position: absolute; right: 8px; top: 50%; transform: translateY(-50%); display: grid; place-items: center; padding: 8px; border: 0; background: transparent; color: var(--color-text-muted); cursor: pointer; }
.submit { width: 100%; height: 48px; justify-content: center; border-radius: 12px; }

.switch { margin-top: 24px; text-align: center; }
.switch a { font-weight: 600; color: var(--color-primary); }
.switch a:hover { text-decoration: underline; }
.note { display: flex; align-items: center; justify-content: center; gap: 7px; margin-top: 28px; padding-top: 18px; border-top: 1px solid var(--color-border); font-size: 12px; color: var(--color-text-muted); }
a:focus-visible, button:focus-visible { outline: 3px solid #FFD758; outline-offset: 2px; }

@media (max-width: 860px) {
  .shell { grid-template-columns: 1fr; max-width: 480px; }
  .panel { order: -1; }
  .visual { min-height: 340px; padding: 24px; }
}
</style>