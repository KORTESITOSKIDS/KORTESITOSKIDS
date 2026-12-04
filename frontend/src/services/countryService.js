import apiClient from '@/config/apiClient'
import { API_ENDPOINTS } from '@/config/apiEndpoints'

export async function getCountries() {
  return apiClient.get(API_ENDPOINTS.countries.list)
}
