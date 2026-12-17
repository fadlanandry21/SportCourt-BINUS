import api from './api'

export const facilityService = {
  async list(params = {}) {
    const { data } = await api.get('/facilities', { params })
    return data
  },
  async detail(id) {
    const { data } = await api.get(`/facilities/${id}`)
    return data
  },
  async create(payload) {
    const { data } = await api.post('/facilities', payload)
    return data
  },
  async update(id, payload) {
    const { data } = await api.put(`/facilities/${id}`, payload)
    return data
  },
  async listSports() {
    const { data } = await api.get('/sports')
    return data
  },
  async syncSports(facilityId, sportIds) {
    const { data } = await api.put(`/facilities/${facilityId}/sports`, {
      sport_ids: sportIds,
    })
    return data
  },
  async getOperatingHours(facilityId) {
    const { data } = await api.get(`/facilities/${facilityId}/operating-hours`)
    return data
  },
  async updateOperatingHours(facilityId, hours) {
    const { data } = await api.put(`/facilities/${facilityId}/operating-hours`, { hours })
    return data
  },
  async previewOperatingHours(params) {
    const { data } = await api.get('/operating-hours/preview', { params })
    return data
  },
  async generateSlots(facilityId, payload) {
    const { data } = await api.post(`/facilities/${facilityId}/slots/generate`, payload)
    return data
  },
  async getAvailability(params) {
    const { data } = await api.get('/availability', { params })
    return data
  },
  async blockSlot(slotId, reason) {
    const { data } = await api.post(`/slots/${slotId}/block`, { reason })
    return data
  },
  async unblockSlot(slotId) {
    const { data } = await api.delete(`/slots/${slotId}/block`)
    return data
  },
}
