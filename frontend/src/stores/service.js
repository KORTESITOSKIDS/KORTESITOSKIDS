import { defineStore } from 'pinia'
import { ref } from 'vue'
import { useCachedQuery } from '@/composables/useCachedQuery'
import { createService, getAdminService, getPublicServices, listAdminServices, listBoardServices, listServiceWorkers, updateService, updateServiceCategory } from '@/services/serviceService'

export const useServiceStore = defineStore('service', () => {
  const moving = ref(new Set())
  const adminPagination = ref(null)
  const board = useCachedQuery(listBoardServices, {
    select: ({ data }) => {
      const existing = new Map(board.data.value.map((service) => [service.id, service]))
      return data.map((incoming) => {
        const service = existing.get(incoming.id)
        if (!service) return incoming
        if (!moving.value.has(service.id)) Object.assign(service, incoming)
        return service
      })
    },
    errorMessage: (cause) => cause.status === 404 ? 'El catálogo de servicios aún no está disponible.' : cause.message,
  })
  const page = useCachedQuery(listAdminServices, {
    select: ({ data, meta }) => {
      adminPagination.value = meta
      return data
    },
  })
  const workers = useCachedQuery(listServiceWorkers)
  const publicCatalog = useCachedQuery((_, etag) => getPublicServices(etag), {
    select: ({ data }) => data.map(({ category_slug, duration_min, image_url, video_url, ...service }) => ({
      ...service, categorySlug: category_slug, durationMin: duration_min, image: image_url, video: video_url,
    })),
  })

  const services = board.data
  const adminPageServices = page.data
  const adminDetail = ref(null)
  const detailLoading = ref(false)
  const detailError = ref('')
  let detailRequest = 0

  const loadAdmin = () => board.load()
  const loadAdminPage = (number = adminPagination.value?.page ?? 1) => page.load(number)
  const loadWorkerOptions = () => workers.load()
  const loadPublic = () => publicCatalog.load()

  function invalidatePublic() {
    publicCatalog.invalidate({ clear: true, refreshPending: true })
  }

  function invalidateLists() {
    board.invalidate({ refreshPending: true })
    page.invalidate({ refreshPending: true })
  }

  async function create(fields, onUploadProgress) {
    const response = await createService(fields, onUploadProgress)
    invalidatePublic()
    invalidateLists()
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
    invalidateLists()
    const listed = adminPageServices.value.find((entry) => entry.id === id)
    if (listed) Object.assign(listed, response.data)
    if (adminDetail.value?.id === id) adminDetail.value = response.data
    return response
  }

  async function move(id, categoryId, expectedVersion = null) {
    const service = services.value.find((entry) => entry.id === id)
    if (!service || moving.value.has(id) || service.category_id === categoryId) return

    const previousCategory = service.category_id
    const version = expectedVersion ?? service.version
    if (!Number.isInteger(version) || version < 1 || service.version !== version) {
      await refreshService(service)
      throw new Error('El servicio cambió. Revisa su categoría actual e inténtalo de nuevo.')
    }
    moving.value.add(id)
    service.category_id = categoryId

    try {
      const { data, message } = await updateServiceCategory(id, categoryId, previousCategory, version)
      applyService(service, data)
      invalidatePublic()
      return { message, previousCategory, categoryId: data.category_id, version: data.version }
    } catch (cause) {
      service.category_id = previousCategory
      if (cause.status === 409) await refreshService(service)
      throw cause
    } finally {
      // A read started during a move cannot replace its confirmed result.
      invalidateLists()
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
    invalidateLists()
    for (const service of [...services.value, ...adminPageServices.value]) {
      if (service.category_id === id) {
        service.category_id = null
        service.version = null
      }
    }
    return loadAdmin()
  }

  return {
    services,
    loading: board.loading,
    loaded: board.loaded,
    error: board.error,
    moving,
    adminPageServices,
    adminPagination,
    adminPageLoading: page.loading,
    adminPageError: page.error,
    workerOptions: workers.data,
    workersLoaded: workers.loaded,
    workersLoading: workers.loading,
    workersError: workers.error,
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
    publicServices: publicCatalog.data,
    publicLoaded: publicCatalog.loaded,
    publicError: publicCatalog.error,
    loadPublic,
    invalidatePublic,
  }
})
