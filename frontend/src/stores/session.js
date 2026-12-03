import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import * as authService from '@/services/authService'
import { useBookingStore } from '@/stores/booking'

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
      user.value = await authService.me()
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
    user.value = await authService.login(email, password)
    restored = true
  }

  async function logout() {
    loggingOut.value = true
    try {
      await authService.logout()
    } catch (error) {
      if (error.status !== 401) throw error
    } finally {
      loggingOut.value = false
    }

    useBookingStore().reset()
    user.value = null
  }

  return { user, isAdmin, isWorker, restoreError, loggingOut, restore, login, logout }
})
