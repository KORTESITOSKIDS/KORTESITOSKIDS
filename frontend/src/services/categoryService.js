import apiClient, { getConditional } from '@/config/apiClient'
import { API_ENDPOINTS } from '@/config/apiEndpoints'

export async function getCategories(etag) {
  return getConditional(API_ENDPOINTS.categories.publicList, etag)
}

export async function listCategories() {
  return apiClient.get(API_ENDPOINTS.categories.adminList)
}

export async function saveCategory(slug, { name, active, image, removeImage }, onUploadProgress) {
  const path = slug ? API_ENDPOINTS.categories.manage(slug) : API_ENDPOINTS.categories.adminList

  if (image instanceof File) {
    const payload = new FormData()
    payload.set('name', name)
    payload.set('active', active ? '1' : '0')
    payload.set('image', image)
    if (slug) payload.set('_method', 'PUT')

    return apiClient.post(path, payload, { onUploadProgress })
  }

  const payload = { name, active, remove_image: removeImage }
  return slug ? apiClient.put(path, payload) : apiClient.post(path, payload)
}

export async function deleteCategory(slug) {
  return apiClient.delete(API_ENDPOINTS.categories.manage(slug))
}

export async function saveCategoryOrder(slugs) {
  return apiClient.put(API_ENDPOINTS.categories.order, { slugs })
}
