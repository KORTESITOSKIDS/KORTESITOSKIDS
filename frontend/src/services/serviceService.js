// Services and prices (RQ-04).
import apiClient, { getConditional } from '@/config/apiClient'
import { API_ENDPOINTS } from '@/config/apiEndpoints'

export const listServices = async () => []

export async function getPublicServices(etag) {
  return getConditional(API_ENDPOINTS.services.publicList, etag)
}

export async function listAdminServices(page) {
  return apiClient.get(API_ENDPOINTS.services.adminList, { params: { page } })
}

export async function listBoardServices() {
  return apiClient.get(API_ENDPOINTS.services.board)
}

export async function getAdminService(id) {
  return apiClient.get(API_ENDPOINTS.services.manage(id))
}

export async function listServiceWorkers() {
  return apiClient.get(API_ENDPOINTS.services.workers)
}

export async function createService(fields, onUploadProgress) {
  return saveService(null, fields, onUploadProgress)
}

export async function updateService(id, fields, onUploadProgress) {
  return saveService(id, fields, onUploadProgress)
}

async function saveService(id, { image, video, ...fields }, onUploadProgress) {
  const path = id ? API_ENDPOINTS.services.manage(id) : API_ENDPOINTS.services.adminList
  if (!(image instanceof File) && !(video instanceof File)) {
    return id ? apiClient.put(path, fields) : apiClient.post(path, fields)
  }

  const payload = new FormData()
  payload.set('name', fields.name)
  payload.set('description', fields.description ?? '')
  payload.set('price', String(fields.price))
  payload.set('duration_min', String(fields.duration_min))
  payload.set('active', fields.active ? '1' : '0')
  if (fields.featured !== undefined) payload.set('featured', fields.featured ? '1' : '0')
  if (fields.category_id) payload.set('category_id', fields.category_id)
  if (fields.worker_ids !== undefined) payload.set('worker_ids', JSON.stringify(fields.worker_ids))
  if (image instanceof File) payload.set('image', image)
  if (video instanceof File) payload.set('video', video)
  if (fields.remove_image) payload.set('remove_image', '1')
  if (fields.remove_video) payload.set('remove_video', '1')
  if (id) payload.set('_method', 'PUT')

  return apiClient.post(path, payload, { onUploadProgress })
}

export async function updateServiceCategory(id, categoryId, previousCategory, version) {
  return apiClient.patch(API_ENDPOINTS.services.category(id), {
    category_id: categoryId,
    expected_category_id: previousCategory,
    expected_version: version,
  })
}
