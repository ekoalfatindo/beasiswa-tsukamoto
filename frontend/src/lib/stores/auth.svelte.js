import { api, setToken, TOKEN_KEY } from '../api/client.js'

class AuthStore {
  user = $state(null)
  token = $state(localStorage.getItem(TOKEN_KEY))
  ready = $state(false)

  get isAuthenticated() {
    return Boolean(this.token && this.user)
  }

  can(permission) {
    return this.user?.permissions?.includes(permission) ?? false
  }

  hasRole(role) {
    return this.user?.roles?.includes(role) ?? false
  }

  async login(email, password) {
    const response = await api.post('/auth/login', { email, password })
    const { token, user } = response.data

    this.token = token
    this.user = user
    this.ready = true
    setToken(token)
    localStorage.setItem(TOKEN_KEY, token)

    return user
  }

  async bootstrap() {
    if (!this.token) {
      this.ready = true
      return
    }

    setToken(this.token)

    try {
      const response = await api.get('/auth/me')
      this.user = response.data
    } catch {
      this.clear()
    } finally {
      this.ready = true
    }
  }

  async logout() {
    try {
      await api.post('/auth/logout')
    } catch {
      // Token may already be invalid; local session is cleared regardless.
    }

    this.clear()
  }

  clear() {
    this.token = null
    this.user = null
    setToken(null)
    localStorage.removeItem(TOKEN_KEY)
  }
}

export const auth = new AuthStore()