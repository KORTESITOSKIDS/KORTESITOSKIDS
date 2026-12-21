import { defineStore } from 'pinia'
import { ref } from 'vue'
import * as workerService from '@/services/workerService'

export const useWorkerStore = defineStore('worker', () => {
  const types = ref([])
  const typesLoading = ref(false)
  const typesError = ref('')

  async function loadTypes() {
    if (types.value.length || typesLoading.value) return

    typesLoading.value = true
    typesError.value = ''
    try {
      const { data } = await workerService.listWorkerTypes()
      types.value = data
    } catch (cause) {
      typesError.value = cause.message
    } finally {
      typesLoading.value = false
    }
  }

  async function invite(details) {
    const { message } = await workerService.inviteStaff(details)
    return message
  }

  return { types, typesLoading, typesError, loadTypes, invite }
})
