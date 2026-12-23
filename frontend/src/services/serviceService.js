// Services and prices (RQ-04).
import apiClient, { getConditional } from '@/config/apiClient'
import { API_ENDPOINTS } from '@/config/apiEndpoints'

export const listServices = async () => []

export async function getPublicServices(etag) {
  return getConditional(API_ENDPOINTS.services.publicList, etag)
}

export async function listAdminServices(params) {
  return apiClient.get(API_ENDPOINTS.services.adminList, { params })
}

export async function getServiceCounts() {
  return apiClient.get(API_ENDPOINTS.services.counts)
}

export async function listBoardServices() {
  return apiClient.get(API_ENDPOINTS.services.board)
}

export async function getAdminService(reference) {
  return apiClient.get(API_ENDPOINTS.services.manage(reference))
}

export async function listServiceWorkers() {
  return apiClient.get(API_ENDPOINTS.services.workers)
}

export async function createService(fields, onUploadProgress) {
  return saveService(null, fields, onUploadProgress)
}

export async function updateService(reference, fields, onUploadProgress) {
  return saveService(reference, fields, onUploadProgress)
}

async function saveService(reference, { image, video, ...fields }, onUploadProgress) {
  const path = reference ? API_ENDPOINTS.services.manage(reference) : API_ENDPOINTS.services.adminList
  if (!(image instanceof File) && !(video instanceof File)) {
    return reference ? apiClient.put(path, fields) : apiClient.post(path, fields)
  }

  const payload = new FormData()
  payload.set('name', fields.name)
  payload.set('description', fields.description ?? '')
  payload.set('price', String(fields.price))
  payload.set('duration_min', String(fields.duration_min))
  payload.set('active', fields.active ? '1' : '0')
  if (fields.featured !== undefined) payload.set('featured', fields.featured ? '1' : '0')
  if (fields.category_slug) payload.set('category_slug', fields.category_slug)
  if (fields.worker_ids !== undefined) payload.set('worker_ids', JSON.stringify(fields.worker_ids))
  if (image instanceof File) payload.set('image', image)
  if (video instanceof File) payload.set('video', video)
  if (fields.remove_image) payload.set('remove_image', '1')
  if (fields.remove_video) payload.set('remove_video', '1')
  if (fields.expected_version !== undefined) payload.set('expected_version', String(fields.expected_version))
  if (reference) payload.set('_method', 'PUT')

  return apiClient.post(path, payload, { onUploadProgress })
}

export async function updateServiceCategory(reference, categorySlug, previousCategory, version) {
  return apiClient.patch(API_ENDPOINTS.services.category(reference), {
    category_slug: categorySlug,
    expected_category_slug: previousCategory,
    expected_version: version,
  })
}
