import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

import LandingPage from '@/pages/public/LandingPage.vue'
import LoginPage from '@/pages/auth/LoginPage.vue'
import RegisterPage from '@/pages/auth/RegisterPage.vue'
import ForbiddenPage from '@/pages/errors/ForbiddenPage.vue'
import NotFoundPage from '@/pages/errors/NotFoundPage.vue'

import UserDashboardPage from '@/pages/user/UserDashboardPage.vue'
import FindCourtPage from '@/pages/user/FindCourtPage.vue'
import MyBookingsPage from '@/pages/user/MyBookingsPage.vue'
import BookingDetailPage from '@/pages/user/BookingDetailPage.vue'
import ProfilePage from '@/pages/user/ProfilePage.vue'

import FacilitatorDashboardPage from '@/pages/facilitator/FacilitatorDashboardPage.vue'
import BookingManagementPage from '@/pages/facilitator/BookingManagementPage.vue'
import FacilitatorBookingDetailPage from '@/pages/facilitator/FacilitatorBookingDetailPage.vue'
import ScheduleCalendarPage from '@/pages/facilitator/ScheduleCalendarPage.vue'
import UserDirectoryPage from '@/pages/facilitator/UserDirectoryPage.vue'
import FacilityManagementPage from '@/pages/facilitator/FacilityManagementPage.vue'
import OperatingHoursPage from '@/pages/facilitator/OperatingHoursPage.vue'
import AvailabilityBlockPage from '@/pages/facilitator/AvailabilityBlockPage.vue'
import ReportsPage from '@/pages/facilitator/ReportsPage.vue'
import ActivityHistoryPage from '@/pages/facilitator/ActivityHistoryPage.vue'

import AdminDashboardPage from '@/pages/admin/AdminDashboardPage.vue'
import UserManagementPage from '@/pages/admin/UserManagementPage.vue'
import UserDetailPage from '@/pages/admin/UserDetailPage.vue'

const routes = [
  {
    path: '/',
    name: 'landing',
    component: LandingPage,
    meta: { title: 'Beranda' },
  },
  {
    path: '/dashboard',
    name: 'dashboard-redirect',
    meta: { requiresAuth: true },
    beforeEnter: () => {
      const auth = useAuthStore()
      return auth.homeRouteForRole(auth.role)
    },
  },
  {
    path: '/login',
    name: 'login',
    component: LoginPage,
    meta: { guestOnly: true, title: 'Login' },
  },
  {
    path: '/register',
    name: 'register',
    component: RegisterPage,
    meta: { guestOnly: true, title: 'Register' },
  },
  {
    path: '/403',
    name: 'forbidden',
    component: ForbiddenPage,
    meta: { title: 'Akses Ditolak' },
  },
  {
    path: '/404',
    name: 'not-found',
    component: NotFoundPage,
    meta: { title: 'Tidak Ditemukan' },
  },

  // User Routes
  {
    path: '/user/dashboard',
    component: UserDashboardPage,
    meta: {
      requiresAuth: true,
      roles: ['user'],
      breadcrumbs: [{ label: 'User' }, { label: 'Dashboard' }],
    },
  },
  {
    path: '/user/book',
    component: FindCourtPage,
    meta: {
      requiresAuth: true,
      roles: ['user'],
      breadcrumbs: [{ label: 'User', to: '/user/dashboard' }, { label: 'Book a Court' }],
    },
  },
  {
    path: '/user/bookings',
    component: MyBookingsPage,
    meta: {
      requiresAuth: true,
      roles: ['user'],
      breadcrumbs: [{ label: 'User', to: '/user/dashboard' }, { label: 'My Bookings' }],
    },
  },
  {
    path: '/user/bookings/:id',
    component: BookingDetailPage,
    meta: {
      requiresAuth: true,
      roles: ['user'],
      breadcrumbs: [
        { label: 'User', to: '/user/dashboard' },
        { label: 'My Bookings', to: '/user/bookings' },
        { label: 'Detail' },
      ],
    },
  },
  {
    path: '/user/profile',
    component: ProfilePage,
    meta: {
      requiresAuth: true,
      roles: ['user'],
      breadcrumbs: [{ label: 'User', to: '/user/dashboard' }, { label: 'Profile' }],
    },
  },

  // Facilitator Routes
  {
    path: '/facilitator/dashboard',
    component: FacilitatorDashboardPage,
    meta: {
      requiresAuth: true,
      roles: ['facilitator'],
      breadcrumbs: [{ label: 'Facilitator' }, { label: 'Dashboard' }],
    },
  },
  {
    path: '/facilitator/bookings',
    component: BookingManagementPage,
    meta: {
      requiresAuth: true,
      roles: ['facilitator'],
      breadcrumbs: [{ label: 'Facilitator', to: '/facilitator/dashboard' }, { label: 'Booking Management' }],
    },
  },
  {
    path: '/facilitator/bookings/:id',
    component: FacilitatorBookingDetailPage,
    meta: {
      requiresAuth: true,
      roles: ['facilitator'],
      breadcrumbs: [
        { label: 'Facilitator', to: '/facilitator/dashboard' },
        { label: 'Booking Management', to: '/facilitator/bookings' },
        { label: 'Detail' },
      ],
    },
  },
  {
    path: '/facilitator/schedule',
    component: ScheduleCalendarPage,
    meta: {
      requiresAuth: true,
      roles: ['facilitator'],
      breadcrumbs: [{ label: 'Facilitator', to: '/facilitator/dashboard' }, { label: 'Schedule Calendar' }],
    },
  },
  {
    path: '/facilitator/users',
    component: UserDirectoryPage,
    meta: {
      requiresAuth: true,
      roles: ['facilitator'],
      breadcrumbs: [{ label: 'Facilitator', to: '/facilitator/dashboard' }, { label: 'User Directory' }],
    },
  },
  {
    path: '/facilitator/facilities',
    component: FacilityManagementPage,
    meta: {
      requiresAuth: true,
      roles: ['facilitator'],
      breadcrumbs: [{ label: 'Facilitator', to: '/facilitator/dashboard' }, { label: 'Facility Management' }],
    },
  },
  {
    path: '/facilitator/operating-hours',
    component: OperatingHoursPage,
    meta: {
      requiresAuth: true,
      roles: ['facilitator'],
      breadcrumbs: [{ label: 'Facilitator', to: '/facilitator/dashboard' }, { label: 'Operating Hours' }],
    },
  },
  {
    path: '/facilitator/availability',
    component: AvailabilityBlockPage,
    meta: {
      requiresAuth: true,
      roles: ['facilitator'],
      breadcrumbs: [{ label: 'Facilitator', to: '/facilitator/dashboard' }, { label: 'Blocked Slots' }],
    },
  },
  {
    path: '/facilitator/reports',
    component: ReportsPage,
    meta: {
      requiresAuth: true,
      roles: ['facilitator'],
      breadcrumbs: [{ label: 'Facilitator', to: '/facilitator/dashboard' }, { label: 'Reports' }],
    },
  },
  {
    path: '/facilitator/activity',
    component: ActivityHistoryPage,
    meta: {
      requiresAuth: true,
      roles: ['facilitator'],
      breadcrumbs: [{ label: 'Facilitator', to: '/facilitator/dashboard' }, { label: 'Activity History' }],
    },
  },

  // Admin Routes
  {
    path: '/admin/dashboard',
    component: AdminDashboardPage,
    meta: {
      requiresAuth: true,
      roles: ['admin'],
      breadcrumbs: [{ label: 'Admin' }, { label: 'Dashboard' }],
    },
  },
  {
    path: '/admin/users',
    component: UserManagementPage,
    meta: {
      requiresAuth: true,
      roles: ['admin'],
      breadcrumbs: [{ label: 'Admin', to: '/admin/dashboard' }, { label: 'User & Role Management' }],
    },
  },
  {
    path: '/admin/users/:id',
    component: UserDetailPage,
    meta: {
      requiresAuth: true,
      roles: ['admin'],
      breadcrumbs: [
        { label: 'Admin', to: '/admin/dashboard' },
        { label: 'User & Role Management', to: '/admin/users' },
        { label: 'Detail' },
      ],
    },
  },
  {
    path: '/admin/profile',
    component: ProfilePage,
    meta: {
      requiresAuth: true,
      roles: ['admin'],
      breadcrumbs: [{ label: 'Admin', to: '/admin/dashboard' }, { label: 'Profile' }],
    },
  },

  { path: '/:pathMatch(.*)*', redirect: '/404' },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  if (!auth.initialized) {
    await auth.fetchMe()
  }

  if (to.meta.guestOnly && auth.isAuthenticated) {
    return auth.homeRouteForRole(auth.role)
  }

  if (to.meta.requiresAuth) {
    if (!auth.isAuthenticated) {
      return '/login'
    }
    if (Array.isArray(to.meta.roles) && !to.meta.roles.includes(auth.role)) {
      return '/403'
    }
  }

  return true
})

export default router
