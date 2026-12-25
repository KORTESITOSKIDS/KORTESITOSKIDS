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

// RQ-05: the week and the special dates; a change sends the version it loaded.
export async function saveHours(hours, expectedUpdatedAt) {
  return apiClient.put(API_ENDPOINTS.business.hours, { hours, expected_updated_at: expectedUpdatedAt })
}

export async function createSpecialDate(day) {
  return apiClient.post(API_ENDPOINTS.business.specialDates, day)
}

export async function updateSpecialDate(id, day, expectedUpdatedAt) {
  return apiClient.put(API_ENDPOINTS.business.specialDate(id), { ...day, expected_updated_at: expectedUpdatedAt })
}

export async function deleteSpecialDate(id) {
  return apiClient.delete(API_ENDPOINTS.business.specialDate(id))
}

export const getTestimonials = async () => []
