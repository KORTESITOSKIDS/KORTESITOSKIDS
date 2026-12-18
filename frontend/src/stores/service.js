import { defineStore } from 'pinia'
import { ref } from 'vue'
import { getPublicServices, listAdminServices } from '@/services/serviceService'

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

  const publicServices = ref([])
  const publicLoaded = ref(false)
  const publicError = ref('')
  let publicRequest

  // Asked once and shared by every page that shows the catalog.
  async function loadPublic() {
    if (publicLoaded.value) return
    publicRequest ??= fetchPublic()
    return publicRequest
  }

  async function fetchPublic() {
    publicError.value = ''
    try {
      const { data } = await getPublicServices()
      publicServices.value = data.map(({ category_slug, duration_min, image_url, ...service }) => ({
        ...service, categorySlug: category_slug, durationMin: duration_min, image: image_url,
      }))
      publicLoaded.value = true
    } catch (cause) {
      publicError.value = cause.message
    } finally {
      publicRequest = null
    }
  }

  return {
    adminPageServices,
    adminPagination,
    adminPageLoading,
    adminPageError,
    loadAdminPage,
    publicServices,
    publicLoaded,
    publicError,
    loadPublic,
  }
})
