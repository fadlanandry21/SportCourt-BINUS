<script setup>
import { FileQuestion, ArrowLeft } from 'lucide-vue-next'
import { useRouter } from 'vue-router'
import AuthLayout from '@/layouts/AuthLayout.vue'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const auth = useAuthStore()

function goHome() {
  if (auth.isAuthenticated) {
    router.push(auth.homeRouteForRole(auth.role))
  } else {
    router.push('/login')
  }
}
</script>

<template>
  <AuthLayout>
    <div class="card error-page">
      <div class="err-icon">
        <FileQuestion :size="32" />
      </div>
      <div class="err-code">404</div>
      <h1 class="page-title">Halaman Tidak Ditemukan</h1>
      <p class="text-muted">
        Alamat yang Anda tuju tidak tersedia atau telah dipindahkan.
      </p>
      <div class="err-actions">
        <button type="button" class="btn btn-primary" @click="goHome">
          <ArrowLeft :size="16" />
          <span>Kembali ke Beranda</span>
        </button>
      </div>
    </div>
  </AuthLayout>
</template>

<style scoped>
.error-page {
  max-width: 480px;
  width: 100%;
  text-align: center;
  padding: 36px 28px;
}

.err-icon {
  width: 64px;
  height: 64px;
  margin: 0 auto 14px;
  border-radius: 16px;
  display: grid;
  place-items: center;
  background-color: var(--color-surface-muted);
  color: var(--color-primary);
}

.err-code {
  font-size: 13px;
  font-weight: 700;
  letter-spacing: 2px;
  color: var(--color-text-muted);
}

.err-actions {
  margin-top: 22px;
  display: flex;
  justify-content: center;
}
</style>
