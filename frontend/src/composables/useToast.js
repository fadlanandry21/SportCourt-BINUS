import { ref } from 'vue'

const toasts = ref([])
let nextId = 1

export function useToast() {
  function push({ title = '', message, type = 'info', duration = 4200 }) {
    const id = nextId++
    toasts.value.push({ id, title, message, type })
    if (duration > 0) {
      setTimeout(() => dismiss(id), duration)
    }
    return id
  }

  function dismiss(id) {
    toasts.value = toasts.value.filter((t) => t.id !== id)
  }

  return {
    toasts,
    dismiss,
    success: (message, title = 'Berhasil') => push({ title, message, type: 'success' }),
    error: (message, title = 'Gagal') => push({ title, message, type: 'error', duration: 5500 }),
    info: (message, title = 'Info') => push({ title, message, type: 'info' }),
    warning: (message, title = 'Perhatian') => push({ title, message, type: 'warning' }),
  }
}
