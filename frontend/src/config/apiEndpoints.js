// Every backend route the frontend uses, grouped by theme (rules.md, 1.5).
// Each requirement adds its routes here when the backend creates them in routes/api.php.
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
  },
}
