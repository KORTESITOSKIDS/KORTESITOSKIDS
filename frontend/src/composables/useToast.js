import { toast } from 'vue-sonner'

const UNEXPECTED_ERROR = 'Ocurrió un error inesperado.'
export const SERVICE_UNDO_UNAVAILABLE = 'Ya no se puede deshacer este movimiento.'
export const SERVICE_UNDO_CONFLICT = 'El servicio cambió después del movimiento. Ya no se puede deshacer.'
export const SERVICE_MOVE_CONFIRMED = 'Categoría del servicio actualizada.'
export const SERVICE_MOVE_UNCONFIRMED = 'No pudimos confirmar si el servicio se movió. Recarga el tablero para ver dónde quedó.'
export const REFERENCE_COPIED = 'Referencia copiada.'
export const REFERENCE_COPY_FAILED = 'No se pudo copiar la referencia. Cópiala a mano.'
export const COPY_FAILED = 'No pudimos copiar. Selecciónalo y cópialo a mano.'
export const COPIED = { email: 'Copiamos el correo.', whatsapp: 'Copiamos el WhatsApp.', id: 'Copiamos el ID.' }
export const SPREADSHEET_FAILED = 'No se pudo crear el archivo de Excel. Inténtalo de nuevo.'
export const SPREADSHEET_WITHOUT_STOCK = 'El Excel se descargó sin las hojas del inventario de hoy porque no se pudieron cargar los productos.'
export const BOOKING_SERVICE_UNAVAILABLE = 'Por ahora este servicio no se puede reservar en línea. Elige otro.'

const resolve = (text, value) => (typeof text === 'function' ? text(value) : text)

// options.action = { label, onClick } shows a button inside the toast (retry, go to login…).
export function useToast() {
  return {
    success: (message, options) => toast.success(message, { duration: 3000, ...options }),
    // Same text, same toast: sections that fail together show a single error.
    error: (message, options) => toast.error(message || UNEXPECTED_ERROR, { id: message || UNEXPECTED_ERROR, duration: 6000, ...options }),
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
