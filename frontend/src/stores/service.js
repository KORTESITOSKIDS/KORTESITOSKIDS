import { defineStore } from 'pinia'
import { ref } from 'vue'
import { useCachedQuery } from '@/composables/useCachedQuery'
import { SERVICE_MOVE_CONFIRMED, SERVICE_MOVE_UNCONFIRMED } from '@/composables/useToast'
import { createService, getAdminService, getPublicServices, getServiceCounts, listAdminServices, listBoardServices, listServiceWorkers, updateService, updateServiceCategory } from '@/services/serviceService'

// Value of the category filter that lists the services without a category.
export const UNCATEGORIZED = ':none'

export const toCatalogService = ({ category_slug, duration_min, image_url, video_url, ...service }) => ({
  ...service, categorySlug: category_slug, durationMin: duration_min, image: image_url, video: video_url,
})

function listParams({ page, search, status, category }) {
  const params = { page }
  if (search.trim()) params.search = search.trim()
  if (status) params.status = status
  if (category === UNCATEGORIZED) params.uncategorized = 1
  else if (category) params.category = category
  return JSON.stringify(params)
}

export const useServiceStore = defineStore('service', () => {
  const moving = ref(new Set())
  const adminPagination = ref(null)
  const adminQuery = ref({ page: 1, search: '', status: '', category: '' })
  const board = useCachedQuery(listBoardServices, {
    select: ({ data }) => {
      const existing = new Map(board.data.value.map((service) => [service.reference, service]))
      return data.map((incoming) => {
        const service = existing.get(incoming.reference)
        if (!service) return incoming
        if (!moving.value.has(service.reference)) Object.assign(service, incoming)
        return service
      })
    },
    errorMessage: (cause) => cause.status === 404 ? 'El catálogo de servicios aún no está disponible.' : cause.message,
  })
  const page = useCachedQuery((key) => listAdminServices(JSON.parse(key)), {
    select: ({ data, meta }) => {
      adminPagination.value = meta
      return data
    },
  })
  const counts = useCachedQuery(getServiceCounts, { initialValue: () => null })
  const workers = useCachedQuery(listServiceWorkers)
  const publicCatalog = useCachedQuery((_, etag) => getPublicServices(etag), {
    select: ({ data }) => data.map(toCatalogService),
  })

  const services = board.data
  const adminPageServices = page.data
  const adminDetail = ref(null)
  const detailLoading = ref(false)
  const detailError = ref('')
  let detailRequest = 0

  const loadAdmin = () => board.load()
  const loadCounts = () => counts.load()

  function loadAdminPage(changes = {}) {
    adminQuery.value = { ...adminQuery.value, ...changes }
    return page.load(listParams(adminQuery.value))
  }
  const loadWorkerOptions = () => workers.load()
  const loadPublic = () => publicCatalog.load()

  function invalidatePublic() {
    publicCatalog.invalidate({ clear: true, refreshPending: true })
  }

  function invalidateLists() {
    board.invalidate({ refreshPending: true })
    page.invalidate({ refreshPending: true })
    counts.invalidate({ refreshPending: true })
  }

  async function create(fields, onUploadProgress) {
    const response = await createService(fields, onUploadProgress)
    invalidatePublic()
    invalidateLists()
    return response
  }

  async function loadDetail(reference) {
    const current = ++detailRequest
    adminDetail.value = null
    detailLoading.value = true
    detailError.value = ''
    try {
      const { data } = await getAdminService(reference)
      if (current === detailRequest) adminDetail.value = data
    } catch (cause) {
      if (current === detailRequest) detailError.value = cause.message
    } finally {
      if (current === detailRequest) detailLoading.value = false
    }
  }

  async function update(reference, fields, onUploadProgress) {
    const response = await updateService(reference, fields, onUploadProgress)
    invalidatePublic()
    invalidateLists()
    const listed = adminPageServices.value.find((entry) => entry.reference === reference)
    if (listed) Object.assign(listed, response.data)
    if (adminDetail.value?.reference === reference) adminDetail.value = response.data
    return response
  }

  async function move(reference, categorySlug, expectedVersion = null) {
    const service = services.value.find((entry) => entry.reference === reference)
    if (!service || moving.value.has(reference) || service.category_slug === categorySlug) return

    const previousCategory = service.category_slug
    const version = expectedVersion ?? service.version
    if (!Number.isInteger(version) || version < 1 || service.version !== version) {
      await refreshService(service)
      throw new Error('El servicio cambió. Revisa su categoría actual e inténtalo de nuevo.')
    }
    moving.value.add(reference)
    service.category_slug = categorySlug

    try {
      const { data, message } = await updateServiceCategory(reference, categorySlug, previousCategory, version)
      applyService(service, data)
      invalidatePublic()
      return { message, previousCategory, categorySlug: data.category_slug, version: data.version }
    } catch (cause) {
      // Without an answer the move may have been saved: ask where the service is.
      if (cause.status === undefined) return await confirmMove(service, categorySlug, previousCategory, cause)
      service.category_slug = previousCategory
      if (cause.status === 409) await refreshService(service)
      throw cause
    } finally {
      // A read started during a move cannot replace its confirmed result.
      invalidateLists()
      moving.value.delete(reference)
    }
  }

  async function confirmMove(service, categorySlug, previousCategory, cause) {
    let data
    try {
      ;({ data } = await getAdminService(service.reference))
    } catch {
      service.category_slug = previousCategory
      throw Object.assign(new Error(SERVICE_MOVE_UNCONFIRMED), { unconfirmed: true })
    }
    applyService(service, data)
    if (data.category_slug !== categorySlug) throw cause
    invalidatePublic()
    return { message: SERVICE_MOVE_CONFIRMED, previousCategory, categorySlug: data.category_slug, version: data.version }
  }

  function applyService(service, data) {
    Object.assign(service, data)
    const listed = adminPageServices.value.find((entry) => entry.reference === service.reference)
    if (listed) Object.assign(listed, data)
  }

  async function refreshService(service) {
    try {
      const { data } = await getAdminService(service.reference)
      applyService(service, data)
    } catch {
      // The move still reports the original conflict if the refresh fails.
    }
  }

  function unassignCategory(slug) {
    if (adminQuery.value.category === slug) adminQuery.value = { ...adminQuery.value, category: '', page: 1 }
    invalidateLists()
    for (const service of [...services.value, ...adminPageServices.value]) {
      if (service.category_slug === slug) {
        service.category_slug = null
        service.version = null
      }
    }
    return loadAdmin()
  }

  function renameCategory(from, to) {
    if (adminQuery.value.category === from) adminQuery.value = { ...adminQuery.value, category: to }
    for (const service of [...services.value, ...adminPageServices.value]) {
      if (service.category_slug === from) service.category_slug = to
    }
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
    adminQuery,
    serviceCounts: counts.data,
    countsError: counts.error,
    workerOptions: workers.data,
    workersLoaded: workers.loaded,
    workersLoading: workers.loading,
    workersError: workers.error,
    adminDetail,
    detailLoading,
    detailError,
    loadAdmin,
    loadAdminPage,
    loadCounts,
    loadWorkerOptions,
    create,
    loadDetail,
    update,
    move,
    unassignCategory,
    renameCategory,
    publicServices: publicCatalog.data,
    publicLoaded: publicCatalog.loaded,
    publicError: publicCatalog.error,
    loadPublic,
    invalidatePublic,
  }
})
