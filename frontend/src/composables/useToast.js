import { toast } from 'vue-sonner'

const UNEXPECTED_ERROR = 'Ocurrió un error inesperado.'

const resolve = (text, value) => (typeof text === 'function' ? text(value) : text)

export function useToast() {
  return {
    success: (message) => toast.success(message, { duration: 3000 }),
    error: (message) => toast.error(message || UNEXPECTED_ERROR, { duration: 6000 }),
    info: (message) => toast.info(message, { duration: 4000 }),
    warning: (message) => toast.warning(message, { duration: 5000 }),
    promise: (promise, { loading, success, error }) =>
      toast.promise(promise, {
        loading,
        success: (result) => resolve(success, result),
        error: (cause) => resolve(error, cause) || cause?.message || UNEXPECTED_ERROR,
      }),
  }
}
