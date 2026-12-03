import apiClient from '@/config/apiClient'
import { API_ENDPOINTS } from '@/config/apiEndpoints'

export async function login(email, password) {
  await apiClient.get(API_ENDPOINTS.auth.csrfCookie)
  return apiClient.post(API_ENDPOINTS.auth.login, { email, password })
}

export async function register(account) {
  await apiClient.get(API_ENDPOINTS.auth.csrfCookie)
  return apiClient.post(API_ENDPOINTS.auth.register, account)
}

export async function me() {
  return apiClient.get(API_ENDPOINTS.auth.me)
}

export async function logout() {
  return apiClient.delete(API_ENDPOINTS.auth.logout)
}
