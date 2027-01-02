import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import * as authService from '@/services/authService'
import * as workerService from '@/services/workerService'
import { useSessionSync } from '@/composables/useSessionSync'
import { timestampIn } from '@/lib/dateTime'
import { dataUrlToFile } from '@/lib/images'

// Survives the reload to the login page, which shows it once.
const NOTICE_KEY = 'kortesitos-session-notice'

export const useSessionStore = defineStore('session', () => {
  const user = ref(null)
  const restoreError = ref('')
  const loggingOut = ref(false)
  const verification = ref(null)
  const verificationLoading = ref(false)
  const verificationError = ref('')
  const isAdmin = computed(() => user.value?.role === 'admin')
  const isWorker = computed(() => user.value?.role === 'worker')
  let restored = false
  let restoreRequest
  const { announce } = useSessionSync(() => user.value?.id)

  async function loadUser() {
    restoreError.value = ''
    try {
      const { data } = await authService.me()
      user.value = data
    } catch (error) {
      // 403: the account was turned off; the login page says so.
      if (error.status !== 401) restoreError.value = error.message
    } finally {
      restoreError.value ||= takeNotice()
      restored = true
    }
  }

  function takeNotice() {
    const notice = sessionStorage.getItem(NOTICE_KEY) ?? ''
    sessionStorage.removeItem(NOTICE_KEY)
    return notice
  }

  // A 403 while signed in: if the server already closed the session, reload on the login page.
  let checking = false
  authService.onForbidden(async (message) => {
    if (!user.value || checking) return
    checking = true
    try {
      await authService.me()
    } catch (error) {
      if (error.status === 401 || error.status === 403) {
        sessionStorage.setItem(NOTICE_KEY, message ?? '')
        announce(null)
        window.location.replace('/login')
      }
    } finally {
      checking = false
    }
  })

  async function restore() {
    if (restored) return

    restoreRequest ??= loadUser()
    await restoreRequest
  }

  // A person signed in from this tab; the other tabs are told.
  function signIn(data) {
    user.value = data
    restored = true
    announce(data?.id)
  }

  function applyAuthResult(data) {
    if (data?.verification) {
      setVerification(data.verification)
      return true
    }
    signIn(data)
    return false
  }

  async function login(email, password) {
    await restoreRequest
    restoreError.value = ''
    const { data, message } = await authService.login(email, password)
    return { message, needsVerification: applyAuthResult(data) }
  }

  async function register(account) {
    await restoreRequest
    restoreError.value = ''
    const { data, message } = await authService.register(account)
    return { message, needsVerification: applyAuthResult(data) }
  }

  async function loginWithGoogle(credential) {
    await restoreRequest
    restoreError.value = ''
    const { data, message } = await authService.loginWithGoogle(credential)
    return { message, needsVerification: applyAuthResult(data) }
  }

  async function registerWithGoogle(details) {
    await restoreRequest
    restoreError.value = ''
    const { data, message } = await authService.registerWithGoogle(details)
    return { message, needsVerification: applyAuthResult(data) }
  }

  async function acceptInvitation(details) {
    await restoreRequest
    restoreError.value = ''
    const { data, message } = await workerService.acceptInvitation(details)
    signIn(data)
    return message
  }

  function setVerification(data) {
    verification.value = {
      email: data.email,
      limitReached: data.resend_in === null,
      resendAvailableAt: timestampIn(data.resend_in ?? 0),
    }
  }

  async function loadVerification() {
    verificationLoading.value = true
    verificationError.value = ''
    try {
      const { data } = await authService.verification()
      setVerification(data)
    } catch (error) {
      verification.value = null
      if (error.status !== 404) verificationError.value = error.message
    } finally {
      verificationLoading.value = false
    }
  }

  async function verifyEmail(code) {
    const { data, message } = await authService.verifyEmail(code)
    signIn(data)
    return message
  }

  async function resendVerificationCode() {
    const { data, message } = await authService.resendVerificationCode()
    setVerification(data)
    return message
  }

  // A 401 means the session ended: reload on the login page to empty every store.
  async function updateSignedInUser(request) {
    try {
      const { data, message } = await request()
      user.value = data
      return message
    } catch (error) {
      if (error.status === 401) {
        const returnTo = window.location.pathname + window.location.search
        window.location.replace(`/login?returnTo=${encodeURIComponent(returnTo)}`)
      }
      throw error
    }
  }

  const updateAccount = (details) => updateSignedInUser(() => authService.updateAccount(details))
  const changePassword = (details) => updateSignedInUser(() => authService.changePassword(details))
  const loadPhoto = async () => dataUrlToFile((await authService.getAccountPhoto()).data.image)
  // Without an image, the photo is removed.
  const savePhoto = (image, onUploadProgress) => updateSignedInUser(() => (image
    ? authService.saveAccountPhoto(image, onUploadProgress)
    : authService.removeAccountPhoto()))

  // Another screen changed the signed-in person, such as their own page in «Equipo».
  function syncUser(changes) {
    if (user.value) user.value = { ...user.value, ...changes }
  }

  // Full reload: empties every store. beforeReload lets the loading screen be seen first.
  async function logout({ beforeReload } = {}) {
    loggingOut.value = true
    try {
      await authService.logout()
    } catch (error) {
      if (error.status !== 401) {
        loggingOut.value = false
        throw error
      }
    }

    announce(null)
    await beforeReload?.()
    window.location.replace('/')
  }

  return {
    user,
    isAdmin,
    isWorker,
    restoreError,
    loggingOut,
    verification,
    verificationLoading,
    verificationError,
    restore,
    login,
    register,
    loginWithGoogle,
    registerWithGoogle,
    acceptInvitation,
    updateAccount,
    changePassword,
    loadPhoto,
    savePhoto,
    syncUser,
    logout,
    loadVerification,
    verifyEmail,
    resendVerificationCode,
  }
})
