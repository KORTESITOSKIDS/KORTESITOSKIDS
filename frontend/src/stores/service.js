import { defineStore } from 'pinia'
import { ref } from 'vue'
import { createService, getAdminService, getPublicServices, listAdminServices, listBoardServices, listServiceWorkers, updateService, updateServiceCategory } from '@/services/serviceService'

export const useServiceStore = defineStore('service', () => {
  const services = ref([])
  const loading = ref(false)
  const loaded = ref(false)
  const error = ref('')
  const moving = ref(new Set())
  const adminPageServices = ref([])
  const adminPagination = ref(null)
  const adminPageLoading = ref(false)
  const adminPageError = ref('')
  const workerOptions = ref([])
  const workersLoading = ref(false)
  const workersError = ref('')
  const adminDetail = ref(null)
  const detailLoading = ref(false)
  const detailError = ref('')
  let request
  let adminPageRequest
  let workersRequest
  let detailRequest = 0

  async function loadAdmin() {
    if (request) return request
    if (loaded.value) return

    request = fetchServices()
    return request
  }

  async function fetchServices() {
    loading.value = true
    error.value = ''
    try {
      const { data } = await listBoardServices()
      services.value = data
      loaded.value = true
    } catch (cause) {
      error.value = cause.status === 404 ? 'El catálogo de servicios aún no está disponible.' : cause.message
    } finally {
      loading.value = false
      request = null
    }
  }

  async function loadAdminPage(page = adminPagination.value?.page ?? 1) {
    if (adminPageRequest) return adminPageRequest

    adminPageRequest = fetchAdminPage(page)
    return adminPageRequest
  }

  async function fetchAdminPage(page) {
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
      adminPageRequest = null
    }
  }

  async function loadWorkerOptions() {
    if (workersRequest) return workersRequest

    workersRequest = fetchWorkerOptions()
    return workersRequest
  }

  async function fetchWorkerOptions() {
    workersLoading.value = true
    workersError.value = ''
    try {
      const { data } = await listServiceWorkers()
      workerOptions.value = data
    } catch (cause) {
      workersError.value = cause.message
    } finally {
      workersLoading.value = false
      workersRequest = null
    }
  }

  async function create(fields, onUploadProgress) {
    const response = await createService(fields, onUploadProgress)
    invalidatePublic()
    await Promise.all([request, adminPageRequest])
    loaded.value = false
    return response
  }

  async function loadDetail(id) {
    const current = ++detailRequest
    adminDetail.value = null
    detailLoading.value = true
    detailError.value = ''
    try {
      const { data } = await getAdminService(id)
      if (current === detailRequest) adminDetail.value = data
    } catch (cause) {
      if (current === detailRequest) detailError.value = cause.message
    } finally {
      if (current === detailRequest) detailLoading.value = false
    }
  }

  async function update(id, fields, onUploadProgress) {
    const response = await updateService(id, fields, onUploadProgress)
    invalidatePublic()
    await Promise.all([request, adminPageRequest])
    loaded.value = false
    const listed = adminPageServices.value.find((entry) => entry.id === id)
    if (listed) Object.assign(listed, response.data)
    if (adminDetail.value?.id === id) adminDetail.value = response.data
    return response
  }

  async function move(id, categoryId) {
    const service = services.value.find((entry) => entry.id === id)
    if (!service || moving.value.has(id) || service.category_id === categoryId) return

    const previousCategory = service.category_id
    const updatedAt = service.updated_at
    moving.value.add(id)
    service.category_id = categoryId

    try {
      const { data, message } = await updateServiceCategory(id, categoryId, previousCategory, updatedAt)
      applyService(service, data)
      invalidatePublic()
      return { message, previousCategory, categoryId: data.category_id, updatedAt: data.updated_at }
    } catch (cause) {
      service.category_id = previousCategory
      if (cause.status === 409) await refreshService(service)
      throw cause
    } finally {
      moving.value.delete(id)
    }
  }

  function applyService(service, data) {
    Object.assign(service, data)
    const listed = adminPageServices.value.find((entry) => entry.id === service.id)
    if (listed) Object.assign(listed, data)
  }

  async function refreshService(service) {
    try {
      const { data } = await getAdminService(service.id)
      applyService(service, data)
    } catch {
      // The move still reports the original conflict if the refresh fails.
    }
  }

  function unassignCategory(id) {
    for (const service of [...services.value, ...adminPageServices.value]) {
      if (service.category_id === id) service.category_id = null
    }
  }

  const publicServices = ref([])
  const publicLoaded = ref(false)
  const publicError = ref('')
  let publicRequest
  let publicVersion = 0

  function invalidatePublic() {
    publicVersion += 1
    publicRequest = null
    publicLoaded.value = false
    publicServices.value = []
    publicError.value = ''
  }

  // Shared across public pages until a catalog mutation invalidates it.
  async function loadPublic() {
    if (publicLoaded.value) return
    publicRequest ??= fetchPublic(publicVersion)
    return publicRequest
  }

  async function fetchPublic(version) {
    publicError.value = ''
    try {
      const { data } = await getPublicServices()
      if (version !== publicVersion) return
      publicServices.value = data.map(({ category_slug, duration_min, image_url, ...service }) => ({
        ...service, categorySlug: category_slug, durationMin: duration_min, image: image_url,
      }))
      publicLoaded.value = true
    } catch (cause) {
      if (version === publicVersion) publicError.value = cause.message
    } finally {
      if (version === publicVersion) publicRequest = null
    }
  }

  return {
    services,
    loading,
    loaded,
    error,
    moving,
    adminPageServices,
    adminPagination,
    adminPageLoading,
    adminPageError,
    workerOptions,
    workersLoading,
    workersError,
    adminDetail,
    detailLoading,
    detailError,
    loadAdmin,
    loadAdminPage,
    loadWorkerOptions,
    create,
    loadDetail,
    update,
    move,
    unassignCategory,
    publicServices,
    publicLoaded,
    publicError,
    loadPublic,
    invalidatePublic,
  }
})
