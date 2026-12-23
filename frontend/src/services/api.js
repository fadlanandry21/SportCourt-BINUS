import axios from 'axios'
import { useGlobalLoading } from '@/composables/useGlobalLoading'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || '/api',
  withCredentials: true,
  withXSRFToken: true,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
})

let unauthorizedHandler = null
const globalLoading = useGlobalLoading()

export function setUnauthorizedHandler(handler) {
  unauthorizedHandler = handler
}

api.interceptors.request.use(
  (config) => {
    globalLoading.start()
    return config
  },
  (error) => {
    globalLoading.stop()
    return Promise.reject(error)
  }
)

api.interceptors.response.use(
  (response) => {
    globalLoading.stop()
    return response
  },
  (error) => {
    globalLoading.stop()
    const status = error?.response?.status
    if (status === 401 && unauthorizedHandler) {
      unauthorizedHandler(error)
    }
    return Promise.reject(error)
  }
)

export default api
