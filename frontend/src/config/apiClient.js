import axios from 'axios'
import { API_ENDPOINTS } from '@/config/apiEndpoints'

const CONNECTION_ERROR = 'No pudimos conectar con el servidor. Intenta de nuevo.'
const READ_TIMEOUT = 10_000

const apiClient = axios.create({
  baseURL: import.meta.env.VITE_API_URL,
  withCredentials: true,
  withXSRFToken: true,
  headers: { Accept: 'application/json' },
})

apiClient.interceptors.request.use((config) => {
  if ((config.method === 'get' || config.method === 'head') && config.timeout === 0) {
    config.timeout = READ_TIMEOUT
  }
  return config
})

apiClient.interceptors.response.use(
  (response) => {
    if (!response.config.conditional) return response.data

    const notModified = response.status === 304
    return {
      ...(notModified ? {} : response.data),
      etag: response.headers.get('etag') ?? null,
      notModified,
    }
  },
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

export async function getConditional(url, etag, options = {}) {
  return apiClient.get(url, {
    ...options,
    conditional: true,
    headers: {
      ...options.headers,
      ...(etag ? { 'If-None-Match': etag } : {}),
    },
    validateStatus: (status) => (status >= 200 && status < 300) || (Boolean(etag) && status === 304),
  })
}

export default apiClient
