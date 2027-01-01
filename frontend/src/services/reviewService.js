// Google rating and reviews of the business (RQ-19). The server asks Google; the key never reaches the browser.
import apiClient from '@/config/apiClient'
import { API_ENDPOINTS } from '@/config/apiEndpoints'

export async function getReviews() {
  return apiClient.get(API_ENDPOINTS.reviews.show)
}
