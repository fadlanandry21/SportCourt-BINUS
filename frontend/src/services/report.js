import api from './api'

export const reportService = {
  async userDashboard() {
    const { data } = await api.get('/user/dashboard')
    return data
  },
  async facilitatorDashboard() {
    const { data } = await api.get('/facilitator/dashboard')
    return data
  },
  async adminDashboard() {
    const { data } = await api.get('/admin/dashboard')
    return data
  },
  async summary(params = {}) {
    const { data } = await api.get('/reports/summary', { params })
    return data
  },
  async bookings(params = {}) {
    const { data } = await api.get('/reports/bookings', { params })
    return data
  },
  async utilization(params = {}) {
    const { data } = await api.get('/reports/utilization', { params })
    return data
  },
  async activity(params = {}) {
    const { data } = await api.get('/activity', { params })
    return data
  },
}
