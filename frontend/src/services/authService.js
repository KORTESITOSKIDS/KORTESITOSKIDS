import apiClient, { FORBIDDEN_EVENT } from '@/config/apiClient'
import { API_ENDPOINTS } from '@/config/apiEndpoints'

export async function login(email, password) {
  await apiClient.get(API_ENDPOINTS.auth.csrfCookie)
  return apiClient.post(API_ENDPOINTS.auth.login, { email, password })
}

export async function register(account) {
  await apiClient.get(API_ENDPOINTS.auth.csrfCookie)
  return apiClient.post(API_ENDPOINTS.auth.register, account)
}

export async function loginWithGoogle(credential) {
  await apiClient.get(API_ENDPOINTS.auth.csrfCookie)
  return apiClient.post(API_ENDPOINTS.auth.googleLogin, { credential })
}

export async function startGoogleRegistration(credential) {
  await apiClient.get(API_ENDPOINTS.auth.csrfCookie)
  return apiClient.post(API_ENDPOINTS.auth.googleRegistration, { credential })
}

export async function registerWithGoogle(details) {
  return apiClient.post(API_ENDPOINTS.auth.googleRegister, details)
}

export async function requestPasswordReset(email) {
  await apiClient.get(API_ENDPOINTS.auth.csrfCookie)
  return apiClient.post(API_ENDPOINTS.auth.passwordReset, { email })
}

export async function resetPassword(details) {
  await apiClient.get(API_ENDPOINTS.auth.csrfCookie)
  return apiClient.put(API_ENDPOINTS.auth.password, details)
}

export async function checkEmail(email) {
  return apiClient.post(API_ENDPOINTS.auth.emailCheck, { email })
}

export async function me() {
  return apiClient.get(API_ENDPOINTS.auth.me)
}

export async function updateAccount(details) {
  return apiClient.put(API_ENDPOINTS.auth.account, details)
}

export async function changePassword(details) {
  return apiClient.put(API_ENDPOINTS.auth.accountPassword, details)
}

export async function getAccountPhoto() {
  return apiClient.get(API_ENDPOINTS.auth.accountPhoto)
}

export async function saveAccountPhoto(image, onUploadProgress) {
  const payload = new FormData()
  payload.set('image', image)
  return apiClient.post(API_ENDPOINTS.auth.accountPhoto, payload, { onUploadProgress })
}

export async function removeAccountPhoto() {
  return apiClient.delete(API_ENDPOINTS.auth.accountPhoto)
}

export async function logout() {
  return apiClient.delete(API_ENDPOINTS.auth.logout)
}

export async function verification() {
  return apiClient.get(API_ENDPOINTS.auth.verification)
}

export async function verifyEmail(code) {
  return apiClient.post(API_ENDPOINTS.auth.verification, { code })
}

export async function resendVerificationCode() {
  return apiClient.post(API_ENDPOINTS.auth.verificationCode)
}

// The callback gets the message of every 403 the server answers.
export function onForbidden(callback) {
  window.addEventListener(FORBIDDEN_EVENT, (event) => callback(event.detail))
}
