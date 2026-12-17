<script setup>
import { reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { ShieldCheck, Trophy, LogIn, Eye, EyeOff, AlertCircle } from 'lucide-vue-next'
import AuthLayout from '@/layouts/AuthLayout.vue'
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
    <div class="login-shell">
      <section class="login-hero">
        <div class="hero-badge">
          <Trophy :size="15" />
          <span>BINUS Campus Sports Facility</span>
        </div>
        <h1 class="hero-title">BinusCourt</h1>
        <p class="hero-desc">
          Sistem pemesanan fasilitas olahraga kampus BINUS. Masuk atau daftar menggunakan alamat
          email <strong>@binus.ac.id</strong> untuk melihat jadwal lapangan bersama secara
          real-time dan mengajukan booking.
        </p>

        <div class="sport-pills">
          <span class="sport-pill">Futsal</span>
          <span class="sport-pill">Badminton</span>
          <span class="sport-pill">Basket</span>
          <span class="sport-pill">Voli</span>
        </div>

        <div class="court-illustration" aria-hidden="true">
          <svg viewBox="0 0 360 170" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect x="8" y="10" width="344" height="150" rx="16" fill="#123458" stroke="#FFD758" stroke-width="2.5" />
            <rect x="24" y="24" width="312" height="122" rx="8" stroke="rgba(255,255,255,0.45)" stroke-width="2" />
            <line x1="180" y1="24" x2="180" y2="146" stroke="rgba(255,255,255,0.45)" stroke-width="2" />
            <circle cx="180" cy="85" r="26" stroke="#FFD758" stroke-width="2.2" />
            <rect x="24" y="55" width="32" height="60" rx="3" stroke="rgba(255,255,255,0.45)" stroke-width="2" />
            <rect x="304" y="55" width="32" height="60" rx="3" stroke="rgba(255,255,255,0.45)" stroke-width="2" />
            <circle cx="180" cy="85" r="5" fill="#FFD758" />
          </svg>
        </div>

        <footer class="hero-footer">
          Jam Operasional Awal: 06.00 – 19.00 WIB • Slot 1 Jam • Single Shared Court
        </footer>
      </section>

      <section class="login-card card">
        <div class="card-head">
          <div class="logo-box">BC</div>
          <div>
            <h2 class="section-title">Masuk ke BinusCourt</h2>
            <p class="text-sm text-muted" style="margin: 2px 0 0">
              Gunakan email <code>@binus.ac.id</code> Anda.
            </p>
          </div>
        </div>

        <div v-if="errorMessage" class="err-banner" role="alert">
          <AlertCircle :size="16" />
          <span>{{ errorMessage }}</span>
        </div>

        <form class="auth-form" @submit.prevent="handleSubmit">
          <div class="form-group">
            <label class="form-label" for="login-email">Email BINUS</label>
            <input
              id="login-email"
              v-model="form.email"
              type="email"
              required
              autocomplete="email"
              class="form-control"
              placeholder="nama@binus.ac.id"
              :disabled="submitting"
            />
          </div>

          <div class="form-group">
            <label class="form-label" for="login-password">Password</label>
            <div class="pw-wrap">
              <input
                id="login-password"
                v-model="form.password"
                :type="showPassword ? 'text' : 'password'"
                required
                autocomplete="current-password"
                class="form-control pw-input"
                placeholder="Masukkan password"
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
          </div>

          <button type="submit" class="btn btn-primary submit-btn" :disabled="submitting">
            <LogIn :size="18" />
            <span>{{ submitting ? 'Memproses...' : 'Masuk' }}</span>
          </button>
        </form>

        <div class="auth-switch">
          <span class="text-sm text-muted">Belum punya akun?</span>
          <RouterLink to="/register" class="switch-link">
            Daftar dengan email @binus.ac.id
          </RouterLink>
        </div>

        <div class="security-note">
          <ShieldCheck :size="15" />
          <span>Validasi email @binus.ac.id &amp; otorisasi role diverifikasi di server.</span>
        </div>
      </section>
    </div>
  </AuthLayout>
</template>

<style scoped>
.login-shell {
  width: 100%;
  max-width: 1020px;
  display: grid;
  grid-template-columns: 1.1fr 0.9fr;
  gap: 28px;
  align-items: center;
}

@media (max-width: 860px) {
  .login-shell {
    grid-template-columns: 1fr;
  }
}

.login-hero {
  background-color: #123458;
  color: #f0f0f0;
  border-radius: 20px;
  padding: 32px;
  box-shadow: var(--shadow-md);
}

.hero-badge {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 6px 12px;
  border-radius: 999px;
  background-color: rgba(255, 215, 88, 0.16);
  color: #FFD758;
  font-size: 12px;
  font-weight: 600;
}

.hero-title {
  margin: 14px 0 8px;
  font-size: 34px;
  font-weight: 700;
}

.hero-desc {
  margin: 0;
  font-size: 14px;
  color: rgba(240, 240, 240, 0.85);
}

.sport-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 16px;
}

.sport-pill {
  padding: 4px 12px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 600;
  background-color: rgba(255, 255, 255, 0.12);
  color: #ffffff;
}

.court-illustration {
  margin-top: 22px;
}

.court-illustration svg {
  width: 100%;
  height: auto;
  display: block;
}

.hero-footer {
  margin-top: 16px;
  font-size: 12px;
  color: rgba(240, 240, 240, 0.72);
}

.login-card {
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
