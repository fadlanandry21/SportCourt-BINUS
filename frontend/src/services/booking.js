import api from './api'

export const bookingService = {
  async list(params = {}) {
    const { data } = await api.get('/reservations', { params })
    return data
  },
  async create(payload) {
    const { data } = await api.post('/reservations', payload)
    return data
  },
  async detail(id) {
    const { data } = await api.get(`/reservations/${id}`)
    return data
  },
  async history(id) {
    const { data } = await api.get(`/reservations/${id}/history`)
    return data
  },
  async cancel(id) {
    const { data } = await api.post(`/reservations/${id}/cancel`)
    return data
  },
  async approve(id) {
    const { data } = await api.post(`/reservations/${id}/approve`)
    return data
  },
  async reject(id, rejectionReason) {
    const { data } = await api.post(`/reservations/${id}/reject`, {
      rejection_reason: rejectionReason,
    })
    return data
  },
  async markOutcome(id, status) {
    const { data } = await api.post(`/reservations/${id}/outcome`, { status })
    return data
  },
}
