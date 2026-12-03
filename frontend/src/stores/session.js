import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import * as authService from '@/services/authService'

export const useSessionStore = defineStore('session', () => {
  const user = ref(null)
  const restoreError = ref('')
  const loggingOut = ref(false)
  const isAdmin = computed(() => user.value?.role === 'admin')
  const isWorker = computed(() => user.value?.role === 'worker')
  let restored = false
  let restoreRequest

  async function loadUser() {
    restoreError.value = ''
    try {
      const { data } = await authService.me()
      user.value = data
    } catch (error) {
      if (error.status !== 401 && error.status !== 403) {
        restoreError.value = error.message
      }
    } finally {
      restored = true
    }
  }

  async function restore() {
    if (restored) return

    restoreRequest ??= loadUser()
    await restoreRequest
  }

  async function login(email, password) {
    await restoreRequest
    restoreError.value = ''
    const { data, message } = await authService.login(email, password)
    user.value = data
    restored = true
    return message
  }

  async function register(account) {
    await restoreRequest
    restoreError.value = ''
    const { data, message } = await authService.register(account)
    user.value = data
    restored = true
    return message
  }

  // Full reload: empties every store.
  async function logout() {
    loggingOut.value = true
    try {
      await authService.logout()
    } catch (error) {
      if (error.status !== 401) {
        loggingOut.value = false
        throw error
      }
    }

    window.location.replace('/')
  }

  return { user, isAdmin, isWorker, restoreError, loggingOut, restore, login, register, logout }
})
