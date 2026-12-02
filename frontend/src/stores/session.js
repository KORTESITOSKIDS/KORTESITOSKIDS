import { defineStore } from 'pinia'
import { loginAs } from '@/services/authService'

const KEY = 'kk-demo-session'

function read() {
  try {
    return JSON.parse(sessionStorage.getItem(KEY)) ?? null
  } catch {
    return null
  }
}

// Who is using the demo: null (visitor), a worker or the admin.
export const useSessionStore = defineStore('session', {
  state: () => ({ user: read() }),
  getters: {
    isAdmin: (s) => s.user?.role === 'admin',
    isWorker: (s) => s.user?.role === 'worker',
  },
  actions: {
    async login(payload) {
      this.user = await loginAs(payload)
      sessionStorage.setItem(KEY, JSON.stringify(this.user))
    },
    logout() {
      this.user = null
      sessionStorage.removeItem(KEY)
    },
  },
})
