import api from './api'

export const authService = {
  async ensureCsrf() {
    await api.get('/csrf-cookie')
  },
  async login(payload) {
    await this.ensureCsrf()
    const { data } = await api.post('/auth/login', payload)
    return data
  },
  async register(payload) {
    await this.ensureCsrf()
    const { data } = await api.post('/auth/register', payload)
    return data
  },
  async me() {
    const { data } = await api.get('/me')
    return data
  },
  async logout() {
    await this.ensureCsrf()
    const { data } = await api.post('/logout')
    return data
  },
}
