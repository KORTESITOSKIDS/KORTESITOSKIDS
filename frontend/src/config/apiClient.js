// The only HTTP client of the app (rules.md, 1.5). Only files in src/services/ import it.
import axios from 'axios'

const apiClient = axios.create({
  baseURL: import.meta.env.VITE_API_URL,
  withCredentials: true,
  withXSRFToken: true,
  headers: { Accept: 'application/json' },
})

// Screens receive plain data, or an Error whose message can be shown as is.
// `fields` carries Laravel's per-field validation errors.
apiClient.interceptors.response.use(
  (response) => response.data,
  (error) => {
    const message = error.response?.data?.message ?? 'No pudimos conectar con el servidor. Intenta de nuevo.'
    return Promise.reject(
      Object.assign(new Error(message), {
        status: error.response?.status,
        fields: error.response?.data?.errors,
      }),
    )
  },
)

export default apiClient
