import apiClient from '@/config/apiClient'
import { API_ENDPOINTS } from '@/config/apiEndpoints'

export async function getCategories() {
  return apiClient.get(API_ENDPOINTS.categories.publicList)
}

export async function listCategories() {
  return apiClient.get(API_ENDPOINTS.categories.adminList)
}

export async function saveCategory(id, { name, active, image, removeImage }, onUploadProgress) {
  const path = id ? API_ENDPOINTS.categories.manage(id) : API_ENDPOINTS.categories.adminList

  if (image instanceof File) {
    const payload = new FormData()
    payload.set('name', name)
    payload.set('active', active ? '1' : '0')
    payload.set('image', image)
    if (id) payload.set('_method', 'PUT')

    return apiClient.post(path, payload, { onUploadProgress })
  }

  const payload = { name, active, remove_image: removeImage }
  return id ? apiClient.put(path, payload) : apiClient.post(path, payload)
}

export async function deleteCategory(id) {
  return apiClient.delete(API_ENDPOINTS.categories.manage(id))
}
