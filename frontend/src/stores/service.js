import { defineStore } from 'pinia'
import { ref } from 'vue'
import { listAdminServices } from '@/services/serviceService'

export const useServiceStore = defineStore('service', () => {
  const adminPageServices = ref([])
  const adminPagination = ref(null)
  const adminPageLoading = ref(false)
  const adminPageError = ref('')

  async function loadAdminPage(page = adminPagination.value?.page ?? 1) {
    if (adminPageLoading.value) return

    adminPageLoading.value = true
    adminPageError.value = ''
    try {
      const { data, meta } = await listAdminServices(page)
      adminPageServices.value = data
      adminPagination.value = meta
    } catch (cause) {
      adminPageError.value = cause.message
    } finally {
      adminPageLoading.value = false
    }
  }

  return {
    adminPageServices,
    adminPagination,
    adminPageLoading,
    adminPageError,
    loadAdminPage,
  }
})
