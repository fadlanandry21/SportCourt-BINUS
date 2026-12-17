<script setup>
import {
  LayoutDashboard,
  ClipboardCheck,
  CalendarDays,
  Users,
  Building2,
  Clock,
  ShieldBan,
  BarChart3,
  Activity,
} from 'lucide-vue-next'
import AppShell from '@/components/layout/AppShell.vue'

const navItems = [
  { label: 'Dashboard', to: '/facilitator/dashboard', icon: LayoutDashboard },
  { label: 'Booking Management', to: '/facilitator/bookings', icon: ClipboardCheck },
  { label: 'Schedule Calendar', to: '/facilitator/schedule', icon: CalendarDays },
  { label: 'User Directory', to: '/facilitator/users', icon: Users },
  { label: 'Facility Management', to: '/facilitator/facilities', icon: Building2 },
  { label: 'Operating Hours', to: '/facilitator/operating-hours', icon: Clock },
  { label: 'Blocked Slots', to: '/facilitator/availability', icon: ShieldBan },
  { label: 'Reports', to: '/facilitator/reports', icon: BarChart3 },
  { label: 'Activity History', to: '/facilitator/activity', icon: Activity },
]
</script>

<template>
  <AppShell :nav-items="navItems" role-title="Facilitator Portal">
    <slot />
  </AppShell>
</template>
