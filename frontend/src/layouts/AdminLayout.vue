<script setup>
import { LayoutDashboard, Users, User } from 'lucide-vue-next'
import AppShell from '@/components/layout/AppShell.vue'

const navItems = [
  { label: 'Dashboard', to: '/admin/dashboard', icon: LayoutDashboard },
  { label: 'User & Role', to: '/admin/users', icon: Users },
  { label: 'Profile', to: '/admin/profile', icon: User },
]
</script>

<template>
  <AppShell :nav-items="navItems" role-title="Admin Portal">
    <slot />
  </AppShell>
</template>
