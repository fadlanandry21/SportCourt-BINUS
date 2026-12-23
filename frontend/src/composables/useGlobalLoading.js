import { computed, ref } from 'vue'

const activeRequests = ref(0)

export function useGlobalLoading() {
  const isLoading = computed(() => activeRequests.value > 0)

  function start() {
    activeRequests.value++
  }

  function stop() {
    activeRequests.value = Math.max(0, activeRequests.value - 1)
  }

  return {
    isLoading,
    start,
    stop,
  }
}
