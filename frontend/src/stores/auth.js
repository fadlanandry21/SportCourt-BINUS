import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { authService } from '@/services/auth'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(null)
  const initialized = ref(false)
  const loading = ref(false)

  const isAuthenticated = computed(() => Boolean(user.value))
  const role = computed(() => user.value?.role || null)

  function homeRouteForRole(targetRole) {
    switch (targetRole) {
      case 'facilitator':
        return '/facilitator/dashboard'
      case 'admin':
        return '/admin/dashboard'
      case 'user':
      default:
        return '/user/dashboard'
    }
  }

  async function fetchMe(force = false) {
    if (initialized.value && !force) return user.value
    loading.value = true
    try {
      const res = await authService.me()
      user.value = res.data
    } catch {
      user.value = null
    } finally {
      initialized.value = true
      loading.value = false
    }
    return user.value
  }

  async function login(credentials) {
    loading.value = true
    try {
      const res = await authService.login(credentials)
      user.value = res.data
      initialized.value = true
      return user.value
    } finally {
      loading.value = false
    }
  }

  async function register(payload) {
    loading.value = true
    try {
      const res = await authService.register(payload)
      user.value = res.data
      initialized.value = true
      return user.value
    } finally {
      loading.value = false
    }
  }

  async function updateProfile(payload) {
    const res = await authService.updateProfile(payload)
    user.value = res.data
    return user.value
  }

  async function uploadAvatar(file) {
    const res = await authService.uploadAvatar(file)
    user.value = res.data
    return user.value
  }

  async function deleteAvatar() {
    const res = await authService.deleteAvatar()
    user.value = res.data
    return user.value
  }

  async function logout() {
    loading.value = true
    try {
      await authService.logout()
    } catch {
      // Clear local session state even if server already expired it
    } finally {
      user.value = null
      initialized.value = true
      loading.value = false
    }
  }

  function clearSession() {
    user.value = null
    initialized.value = true
  }

  return {
    user,
    initialized,
    loading,
    isAuthenticated,
    role,
    homeRouteForRole,
    fetchMe,
    login,
    register,
    updateProfile,
    uploadAvatar,
    deleteAvatar,
    logout,
    clearSession,
  }
})
