// Team members, invitations and their ratings (RQ-05, RQ-16).
import apiClient from '@/config/apiClient'
import { API_ENDPOINTS } from '@/config/apiEndpoints'

const { workers } = API_ENDPOINTS

export const getWorkers = async () => []

export const listTeam = () => apiClient.get(workers.team)
export const getTeamMember = (id) => apiClient.get(workers.member(id))
export const updateTeamMember = (id, details) => apiClient.put(workers.member(id), details)
export const setTeamMemberStatus = (id, payload) => apiClient.put(workers.memberStatus(id), payload)

export const getTeamMemberPhoto = (id) => apiClient.get(workers.memberPhoto(id))

export function saveTeamMemberPhoto(id, image, onUploadProgress) {
  const payload = new FormData()
  payload.set('image', image)
  return apiClient.post(workers.memberPhoto(id), payload, { onUploadProgress })
}

export const removeTeamMemberPhoto = (id) => apiClient.delete(workers.memberPhoto(id))

// The whole week at once; expectedUpdatedAt is the version the screen loaded.
export const saveTeamMemberShifts = (id, shifts, expectedUpdatedAt) =>
  apiClient.put(workers.memberShifts(id), { shifts, expected_updated_at: expectedUpdatedAt })

export const getOwnSchedule = () => apiClient.get(workers.ownSchedule)

export const listWorkerTypes = () => apiClient.get(workers.types)
export const createWorkerType = (details) => apiClient.post(workers.types, details)
export const updateWorkerType = (id, details) => apiClient.put(workers.type(id), details)
export const deleteWorkerType = (id) => apiClient.delete(workers.type(id))

export const inviteStaff = (details) => apiClient.post(workers.invitations, details)
export const resendInvitation = (id) => apiClient.put(workers.invitation(id))
export const cancelInvitation = (id) => apiClient.delete(workers.invitation(id))

export async function checkInvitation(code) {
  await apiClient.get(API_ENDPOINTS.auth.csrfCookie)
  return apiClient.post(workers.invitationCheck, { code })
}

export const acceptInvitation = (details) => apiClient.put(workers.invitationAcceptance, details)
