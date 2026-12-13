import { onScopeDispose, ref } from 'vue'

// Same width as Tailwind's lg breakpoint.
const DESKTOP_QUERY = '(min-width: 64rem)'

export function useIsDesktop() {
  const query = window.matchMedia(DESKTOP_QUERY)
  const isDesktop = ref(query.matches)
  const update = (event) => (isDesktop.value = event.matches)

  query.addEventListener('change', update)
  onScopeDispose(() => query.removeEventListener('change', update))

  return isDesktop
}
