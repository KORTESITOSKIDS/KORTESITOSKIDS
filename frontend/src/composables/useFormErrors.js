import { nextTick } from 'vue'
import { useToast } from '@/composables/useToast'
import { errorSummary } from '@/lib/formErrors'

// One toast per attempt; the first field with an error gets the focus.
export function useFormErrors() {
  const toast = useToast()

  async function reportErrors(errors, container, { message = errorSummary(errors), ...options } = {}) {
    toast.error(message, options)
    await nextTick()
    container?.querySelector('[aria-invalid="true"]')?.focus()
  }

  return { reportErrors }
}
