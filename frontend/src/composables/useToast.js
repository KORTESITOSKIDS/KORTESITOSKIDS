import { toast } from 'vue-sonner'

const UNEXPECTED_ERROR = 'Ocurrió un error inesperado.'
export const SERVICE_UNDO_UNAVAILABLE = 'Ya no se puede deshacer este movimiento.'
export const COPY_FAILED = 'No pudimos copiar. Selecciónalo y cópialo a mano.'
export const COPIED = { email: 'Copiamos el correo.', whatsapp: 'Copiamos el WhatsApp.', id: 'Copiamos el ID.' }

const resolve = (text, value) => (typeof text === 'function' ? text(value) : text)

// options.action = { label, onClick } shows a button inside the toast (retry, go to login…).
export function useToast() {
  return {
    success: (message, options) => toast.success(message, { duration: 3000, ...options }),
    error: (message, options) => toast.error(message || UNEXPECTED_ERROR, { duration: 6000, ...options }),
    info: (message, options) => toast.info(message, { duration: 4000, ...options }),
    warning: (message, options) => toast.warning(message, { duration: 5000, ...options }),
    promise: (promise, { loading, success, error }) =>
      toast.promise(promise, {
        loading,
        success: (result) => resolve(success, result),
        error: (cause) => resolve(error, cause) || cause?.message || UNEXPECTED_ERROR,
      }),
  }
}
