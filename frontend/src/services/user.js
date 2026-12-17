import api from './api'

export const userService = {
  async list(params = {}) {
    const { data } = await api.get('/users', { params })
    return data
  },
  async detail(id) {
    const { data } = await api.get(`/users/${id}`)
    return data
  },
  async updateRole(id, role) {
    const { data } = await api.patch(`/users/${id}/role`, { role })
    return data
  },
  async updateStatus(id, isActive) {
    const { data } = await api.patch(`/users/${id}/status`, { is_active: isActive })
    return data
  },
}
