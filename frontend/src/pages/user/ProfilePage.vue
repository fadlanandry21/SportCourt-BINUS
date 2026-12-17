<script setup>
import { computed } from 'vue'
import { ShieldCheck } from 'lucide-vue-next'
import UserLayout from '@/layouts/UserLayout.vue'
import AdminLayout from '@/layouts/AdminLayout.vue'
import { useAuthStore } from '@/stores/auth'
import { formatDateTime } from '@/utils/formatters'

const auth = useAuthStore()
const LayoutComponent = computed(() => (auth.role === 'admin' ? AdminLayout : UserLayout))
</script>

<template>
  <component :is="LayoutComponent">
    <h1 class="page-title">Profil Pengguna</h1>
    <p class="text-muted" style="margin: 4px 0 18px">
      Informasi identitas akun BINUS University Anda.
    </p>

    <div v-if="auth.user" class="card" style="max-width: 720px">
      <div class="profile-grid">
        <div class="profile-field">
          <span class="field-label">Nama Lengkap</span>
          <strong>{{ auth.user.name }}</strong>
        </div>
        <div class="profile-field">
          <span class="field-label">University ID</span>
          <strong>{{ auth.user.university_id || '-' }}</strong>
        </div>
        <div class="profile-field">
          <span class="field-label">Email</span>
          <strong>{{ auth.user.email }}</strong>
        </div>
        <div class="profile-field">
          <span class="field-label">Tipe Civitas</span>
          <strong>{{ auth.user.user_type_label || '-' }}</strong>
        </div>
        <div class="profile-field">
          <span class="field-label">Role Aplikasi</span>
          <strong>{{ auth.user.role_label }}</strong>
        </div>
        <div class="profile-field">
          <span class="field-label">Status Akun</span>
          <strong>{{ auth.user.is_active ? 'Aktif' : 'Nonaktif' }}</strong>
        </div>
        <div class="profile-field">
          <span class="field-label">Login Terakhir</span>
          <strong>{{ formatDateTime(auth.user.last_login_at) }}</strong>
        </div>
      </div>

      <div class="sso-readonly">
        <ShieldCheck :size="16" />
        <span>
          Data identitas akun terverifikasi domain <code>@binus.ac.id</code>. Hubungi Admin jika diperlukan perubahan role atau status akun.
        </span>
      </div>
    </div>
  </component>
</template>

<style scoped>
.profile-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 14px;
}

.profile-field {
  padding: 12px 14px;
  border-radius: var(--radius-sm);
  background-color: var(--color-surface-muted);
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.field-label {
  font-size: 12px;
  color: var(--color-text-muted);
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
