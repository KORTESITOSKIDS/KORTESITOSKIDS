// Services and prices (RQ-04).
import { notConnected } from '@/services/notConnected'
import apiClient from '@/config/apiClient'
import { API_ENDPOINTS } from '@/config/apiEndpoints'

export const getServices = async () => []
export const listServices = async () => []
export const saveService = () => notConnected()

export async function listAdminServices(page) {
  return apiClient.get(API_ENDPOINTS.services.adminList, { params: { page } })
}
