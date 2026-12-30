import { onScopeDispose, ref } from 'vue'

// Same width as Tailwind's lg breakpoint; "80rem" is xl.
export function useIsDesktop(minWidth = '64rem') {
  const query = window.matchMedia(`(min-width: ${minWidth})`)
  const isDesktop = ref(query.matches)
  const update = (event) => (isDesktop.value = event.matches)

  query.addEventListener('change', update)
  onScopeDispose(() => query.removeEventListener('change', update))

  return isDesktop
}
