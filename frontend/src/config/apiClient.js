import axios from 'axios'
import { API_ENDPOINTS } from '@/config/apiEndpoints'

const CONNECTION_ERROR = 'No pudimos conectar con el servidor. Intenta de nuevo.'

const apiClient = axios.create({
  baseURL: import.meta.env.VITE_API_URL,
  withCredentials: true,
  withXSRFToken: true,
  headers: { Accept: 'application/json' },
})

apiClient.interceptors.response.use(
  (response) => response.data,
  async (error) => {
    const { config, response } = error

    if (response?.status === 419 && config && !config.csrfRetried) {
      config.csrfRetried = true
      await apiClient.get(API_ENDPOINTS.auth.csrfCookie)
      return apiClient(config)
    }

    return Promise.reject(
      Object.assign(new Error(response?.data?.message ?? CONNECTION_ERROR), {
        status: response?.status,
        fields: response?.data?.errors,
      }),
    )
  },
)

export default apiClient
