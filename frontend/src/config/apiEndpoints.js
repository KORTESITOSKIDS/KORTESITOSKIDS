const sessionUrl = '/auth/session'

export const API_ENDPOINTS = {
  auth: {
    get csrfCookie() {
      const apiUrl = new URL(import.meta.env.VITE_API_URL || '/', window.location.origin)
      return new URL('/sanctum/csrf-cookie', apiUrl).href
    },
    login: sessionUrl,
    me: sessionUrl,
    logout: sessionUrl,
    register: '/auth/account',
    verification: '/auth/verification',
    verificationCode: '/auth/verification/code',
  },
  countries: {
    list: '/countries',
  },
  business: {
    show: '/business',
    manage: '/admin/business',
  },
}
