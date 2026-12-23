<script setup>
import { Menu, Moon, Sun, LogOut } from 'lucide-vue-next'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useThemeStore } from '@/stores/theme'

defineEmits(['toggle-menu'])

const router = useRouter()
const auth = useAuthStore()
const theme = useThemeStore()

async function handleLogout() {
  await auth.logout()
  router.push('/login')
}
</script>

<template>
  <header class="topbar">
    <div class="topbar-left">
      <button
        type="button"
        class="menu-btn"
        aria-label="Buka menu navigasi"
        @click="$emit('toggle-menu')"
      >
        <Menu :size="20" />
      </button>
      <div class="topbar-context">
        <span class="badge-env">WIB • Asia/Jakarta</span>
      </div>
    </div>

    <div class="topbar-right">
      <button
        type="button"
        class="theme-btn"
        :aria-label="theme.isDark ? 'Aktifkan Light Mode' : 'Aktifkan Dark Mode'"
        :title="theme.isDark ? 'Switch to Light Mode' : 'Switch to Dark Mode'"
        @click="theme.toggle()"
      >
        <Sun v-if="theme.isDark" :size="18" />
        <Moon v-else :size="18" />
        <span class="theme-label">{{ theme.isDark ? 'Light' : 'Dark' }}</span>
      </button>

      <div v-if="auth.user" class="user-chip">
        <img
          v-if="auth.user.avatar_url"
          :src="auth.user.avatar_url"
          :alt="auth.user.name"
          class="user-avatar-img"
        />
        <div v-else class="user-avatar">{{ auth.user.name?.slice(0, 2).toUpperCase() }}</div>
        <div class="user-meta">
          <div class="user-name">{{ auth.user.name }}</div>
          <div class="user-role">{{ auth.user.role_label }}</div>
        </div>
      </div>

      <button type="button" class="btn btn-outline btn-sm" @click="handleLogout">
        <LogOut :size="15" />
        <span class="logout-text">Keluar</span>
      </button>
    </div>
  </header>
</template>

<style scoped>
.topbar {
  height: 64px;
  background-color: var(--color-surface);
  border-bottom: 1px solid var(--color-border);
  padding: 0 24px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  position: sticky;
  top: 0;
  z-index: 30;
}

.topbar-left,
.topbar-right {
  display: flex;
  align-items: center;
  gap: 12px;
}

.menu-btn {
  display: none;
  background: transparent;
  border: 1px solid var(--color-border);
  border-radius: 10px;
  padding: 7px;
  color: var(--color-text);
  cursor: pointer;
}

.badge-env {
  font-size: 12px;
  font-weight: 500;
  padding: 4px 10px;
  border-radius: 999px;
  background-color: var(--color-surface-muted);
  color: var(--color-text-muted);
}

.theme-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 7px 12px;
  border-radius: 10px;
  border: 1px solid var(--color-border);
  background-color: var(--color-surface-muted);
  color: var(--color-text);
  cursor: pointer;
  font-size: 13px;
  font-weight: 500;
}

.user-chip {
  display: flex;
  align-items: center;
  gap: 10px;
  padding-left: 6px;
}

.user-avatar {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  background-color: var(--color-primary);
  color: #ffffff;
  font-weight: 700;
  font-size: 12px;
  display: grid;
  place-items: center;
}

.user-avatar-img {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  object-fit: cover;
  border: 1px solid var(--color-border);
}

.dark .user-avatar {
  color: #101923;
}

.user-meta {
  line-height: 1.25;
}

.user-name {
  font-size: 13px;
  font-weight: 600;
}

.user-role {
  font-size: 11.5px;
  color: var(--color-text-muted);
}

@media (max-width: 960px) {
  .topbar {
    padding: 0 16px;
  }

  .menu-btn {
    display: inline-flex;
  }
}

@media (max-width: 640px) {
  .user-meta,
  .theme-label,
  .logout-text,
  .topbar-context {
    display: none;
  }
}
</style>
