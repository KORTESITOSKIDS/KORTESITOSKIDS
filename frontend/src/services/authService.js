import apiClient from '@/config/apiClient'
import { API_ENDPOINTS } from '@/config/apiEndpoints'

export async function login(email, password) {
  await apiClient.get(API_ENDPOINTS.auth.csrfCookie)

  const { data } = await apiClient.post(API_ENDPOINTS.auth.login, { email, password })
  return data
}

export async function me() {
  const { data } = await apiClient.get(API_ENDPOINTS.auth.me)
  return data
}

export async function logout() {
  await apiClient.delete(API_ENDPOINTS.auth.logout)
}
