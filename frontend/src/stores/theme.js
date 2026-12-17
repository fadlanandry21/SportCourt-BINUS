import { defineStore } from 'pinia'
import { ref } from 'vue'

const STORAGE_KEY = 'binuscourt-theme'

export const useThemeStore = defineStore('theme', () => {
  const isDark = ref(false)

  function applyTheme(dark) {
    isDark.value = dark
    document.documentElement.classList.toggle('dark', dark)
    try {
      localStorage.setItem(STORAGE_KEY, dark ? 'dark' : 'light')
    } catch {
      // Ignore storage failures
    }
  }

  function init() {
    let dark = false
    try {
      const saved = localStorage.getItem(STORAGE_KEY)
      if (saved === 'dark' || saved === 'light') {
        dark = saved === 'dark'
      } else if (window.matchMedia) {
        dark = window.matchMedia('(prefers-color-scheme: dark)').matches
      }
    } catch {
      dark = document.documentElement.classList.contains('dark')
    }
    applyTheme(dark)
  }

  function toggle() {
    applyTheme(!isDark.value)
  }

  return {
    isDark,
    init,
    toggle,
  }
})
