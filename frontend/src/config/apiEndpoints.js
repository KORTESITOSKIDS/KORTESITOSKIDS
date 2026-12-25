const sessionUrl = '/auth/session'
const accountUrl = '/auth/account'

export const API_ENDPOINTS = {
  auth: {
    get csrfCookie() {
      const apiUrl = new URL(import.meta.env.VITE_API_URL || '/', window.location.origin)
      return new URL('/sanctum/csrf-cookie', apiUrl).href
    },
    login: sessionUrl,
    me: sessionUrl,
    logout: sessionUrl,
    register: accountUrl,
    account: accountUrl,
    accountPassword: '/auth/account/password',
    emailCheck: '/auth/email-check',
    verification: '/auth/verification',
    verificationCode: '/auth/verification/code',
    googleLogin: '/auth/google/session',
    googleRegistration: '/auth/google/registration',
    googleRegister: '/auth/google/account',
    passwordReset: '/auth/password-reset',
    password: '/auth/password',
  },
  countries: {
    list: '/countries',
  },
  business: {
    show: '/business',
    manage: '/admin/business',
  },
  categories: {
    publicList: '/categories',
    adminList: '/admin/categories',
    manage: (slug) => `/admin/categories/${encodeURIComponent(slug)}`,
    order: '/admin/category-order',
  },
  services: {
    publicList: '/services',
    adminList: '/admin/services',
    counts: '/admin/services/counts',
    workers: '/admin/services/workers',
    board: '/admin/services/board',
    manage: (reference) => `/admin/services/${encodeURIComponent(reference)}`,
    category: (reference) => `/admin/services/category/${encodeURIComponent(reference)}`,
  },
}
