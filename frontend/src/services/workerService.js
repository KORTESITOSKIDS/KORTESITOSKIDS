// Team members, invitations and their ratings (RQ-05, RQ-16).
import apiClient from '@/config/apiClient'
import { API_ENDPOINTS } from '@/config/apiEndpoints'

export const getWorkers = async () => []
export const listWorkers = async () => []

export const listWorkerTypes = () => apiClient.get(API_ENDPOINTS.workers.types)

export const inviteStaff = (details) => apiClient.post(API_ENDPOINTS.workers.invitations, details)

export async function checkInvitation(code) {
  await apiClient.get(API_ENDPOINTS.auth.csrfCookie)
  return apiClient.post(API_ENDPOINTS.workers.invitationCheck, { code })
}

export const acceptInvitation = (details) => apiClient.put(API_ENDPOINTS.workers.invitationAcceptance, details)
