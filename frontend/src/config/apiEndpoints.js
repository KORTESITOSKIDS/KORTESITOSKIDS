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
}
