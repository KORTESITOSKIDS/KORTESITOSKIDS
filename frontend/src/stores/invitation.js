import { defineStore } from 'pinia'
import { ref } from 'vue'
import * as workerService from '@/services/workerService'

// Only in memory: who was invited and what the page still has to ask for.
export const useInvitationStore = defineStore('invitation', () => {
  const invitation = ref(null)
  const loading = ref(false)
  const error = ref(null)

  async function check(code) {
    loading.value = true
    error.value = null
    try {
      const { data } = await workerService.checkInvitation(code)
      invitation.value = data
    } catch (cause) {
      invitation.value = null
      error.value = { message: cause.message, status: cause.status }
    } finally {
      loading.value = false
    }
  }

  function reset() {
    invitation.value = null
    loading.value = false
    error.value = null
  }

  return { invitation, loading, error, check, reset }
})
