<script setup>
import { RouterLink, useRoute } from 'vue-router'
import { X } from 'lucide-vue-next'

defineProps({
  navItems: { type: Array, required: true },
  roleTitle: { type: String, required: true },
  mobileOpen: { type: Boolean, default: false },
})

defineEmits(['close'])

const route = useRoute()

function isActive(path) {
  return route.path === path || route.path.startsWith(`${path}/`)
}
</script>

<template>
  <div v-if="mobileOpen" class="sidebar-backdrop" @click="$emit('close')" />
  <aside class="sidebar" :class="{ 'sidebar-open': mobileOpen }" aria-label="Navigasi utama">
    <div class="sidebar-brand">
      <img src="/images/binus-sportcourt-logo.webp" alt="Binus SportCourt" class="brand-logo-sidebar" />
      <div>
        <div class="brand-name">Binus SportCourt</div>
        <div class="brand-role">{{ roleTitle }}</div>
      </div>
      <button
        type="button"
        class="mobile-close"
        aria-label="Tutup menu"
        @click="$emit('close')"
      >
        <X :size="18" />
      </button>
    </div>

    <nav class="sidebar-nav">
      <RouterLink
        v-for="item in navItems"
        :key="item.to"
        :to="item.to"
        class="nav-item"
        :class="{ 'nav-active': isActive(item.to) }"
        @click="$emit('close')"
      >
        <component :is="item.icon" :size="18" aria-hidden="true" />
        <span>{{ item.label }}</span>
      </RouterLink>
    </nav>

    <div class="sidebar-foot">
      <div class="foot-pill">Binus @Malang SportCourt</div>
    </div>
  </aside>
</template>

<style scoped>
.sidebar {
  width: 260px;
  flex-shrink: 0;
  background-color: #123458;
  color: #f0f0f0;
  display: flex;
  flex-direction: column;
  padding: 20px 14px;
  min-height: 100vh;
  position: sticky;
  top: 0;
  height: 100vh;
}

.dark .sidebar {
  background-color: #0d1620;
  border-right: 1px solid var(--color-border);
}

.sidebar-brand {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 6px 8px 20px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.12);
}

.brand-logo-sidebar {
  height: 40px;
  width: auto;
  max-width: 68px;
  border-radius: 10px;
  object-fit: contain;
  background-color: #ffffff;
  padding: 3px 5px;
  flex-shrink: 0;
}

.brand-mark {
  width: 40px;
  height: 40px;
  border-radius: 12px;
  background-color: #FFD758;
  color: #123458;
  font-weight: 700;
  font-size: 16px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
}

.brand-name {
  font-size: 17px;
  font-weight: 700;
  line-height: 1.2;
}

.brand-role {
  font-size: 11.5px;
  color: rgba(240, 240, 240, 0.72);
}

.mobile-close {
  display: none;
  margin-left: auto;
  background: transparent;
  border: none;
  color: #f0f0f0;
  cursor: pointer;
}

.sidebar-nav {
  display: flex;
  flex-direction: column;
  gap: 4px;
  margin-top: 18px;
  flex: 1;
  overflow-y: auto;
}

.nav-item {
  display: flex;
  align-items: center;
  gap: 11px;
  padding: 10px 12px;
  border-radius: 12px;
  font-size: 13.5px;
  font-weight: 500;
  color: rgba(240, 240, 240, 0.84);
  transition: background-color 0.15s ease, color 0.15s ease;
}

.nav-item:hover {
  background-color: rgba(255, 255, 255, 0.1);
  color: #ffffff;
}

.nav-active {
  background-color: #FFD758 !important;
  color: #123458 !important;
  font-weight: 600;
}

.sidebar-foot {
  padding-top: 14px;
  border-top: 1px solid rgba(255, 255, 255, 0.12);
}

.foot-pill {
  font-size: 11.5px;
  color: rgba(240, 240, 240, 0.7);
  text-align: center;
}

.sidebar-backdrop {
  display: none;
}

@media (max-width: 960px) {
  .sidebar {
    position: fixed;
    left: 0;
    top: 0;
    bottom: 0;
    z-index: 50;
    transform: translateX(-100%);
    transition: transform 0.2s ease;
  }

  .sidebar-open {
    transform: translateX(0);
  }

  .mobile-close {
    display: inline-flex;
  }

  .sidebar-backdrop {
    display: block;
    position: fixed;
    inset: 0;
    background-color: rgba(0, 0, 0, 0.45);
    z-index: 45;
  }
}
</style>
