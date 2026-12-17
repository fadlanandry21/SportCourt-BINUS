<script setup>
import { LayoutDashboard, CalendarPlus, ClipboardList, User } from 'lucide-vue-next'
import AppShell from '@/components/layout/AppShell.vue'

const navItems = [
  { label: 'Dashboard', to: '/user/dashboard', icon: LayoutDashboard },
  { label: 'Book a Court', to: '/user/book', icon: CalendarPlus },
  { label: 'My Bookings', to: '/user/bookings', icon: ClipboardList },
  { label: 'Profile', to: '/user/profile', icon: User },
]
</script>

<template>
  <AppShell :nav-items="navItems" role-title="User Portal">
    <slot />
  </AppShell>
</template>
