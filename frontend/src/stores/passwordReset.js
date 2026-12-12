import { defineStore } from 'pinia'
import { ref } from 'vue'
import * as authService from '@/services/authService'
import { timestampIn } from '@/lib/dateTime'

// Only in memory: the email and the wait before asking for another link.
export const usePasswordResetStore = defineStore('passwordReset', () => {
  const email = ref('')
  const availableAt = ref(0)
  const limitReached = ref(false)
  const expiresIn = ref(0)

  async function requestLink(address) {
    const { data, message } = await authService.requestPasswordReset(address)
    email.value = address
    limitReached.value = data.resend_in === null
    availableAt.value = timestampIn(data.resend_in ?? 0)
    expiresIn.value = data.expires_in
    return message
  }

  async function resetPassword(details) {
    const { message } = await authService.resetPassword(details)
    return message
  }

  function reset() {
    email.value = ''
    availableAt.value = 0
    limitReached.value = false
    expiresIn.value = 0
  }

  return { email, availableAt, limitReached, expiresIn, requestLink, resetPassword, reset }
})
