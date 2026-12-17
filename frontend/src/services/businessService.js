// Business information (RQ-06) and testimonials (replaced by Google reviews in RQ-19).
import apiClient from '@/config/apiClient'
import { API_ENDPOINTS } from '@/config/apiEndpoints'

export async function getBusiness() {
  return apiClient.get(API_ENDPOINTS.business.show)
}

export async function getManagedBusiness() {
  return apiClient.get(API_ENDPOINTS.business.manage)
}

export async function updateBusiness(business) {
  return apiClient.put(API_ENDPOINTS.business.manage, business)
}

export const getTestimonials = async () => []
