// Online booking (RQ-09).
import apiClient from '@/config/apiClient'
import { API_ENDPOINTS } from '@/config/apiEndpoints'

export async function getBookingServices() {
  return apiClient.get(API_ENDPOINTS.booking.services)
}

export async function getBookingWorkers(service) {
  return apiClient.get(API_ENDPOINTS.booking.workers, { params: { service } })
}

export async function getBookingDays(service, worker) {
  return apiClient.get(API_ENDPOINTS.booking.days, { params: { service, worker } })
}

export async function getBookingSlots(service, worker, date) {
  return apiClient.get(API_ENDPOINTS.booking.slots, { params: { service, worker, date } })
}

export async function holdSlot(fields) {
  return apiClient.post(API_ENDPOINTS.booking.hold, fields)
}

export async function releaseHold() {
  return apiClient.delete(API_ENDPOINTS.booking.hold)
}

export async function confirmAppointment(fields) {
  return apiClient.post(API_ENDPOINTS.booking.appointments, fields)
}
