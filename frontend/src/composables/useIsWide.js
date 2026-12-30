import { onScopeDispose, ref } from 'vue'

// Same width as Tailwind's 2xl breakpoint.
const WIDE_QUERY = '(min-width: 96rem)'

export function useIsWide() {
  const query = window.matchMedia(WIDE_QUERY)
  const isWide = ref(query.matches)
  const update = (event) => (isWide.value = event.matches)

  query.addEventListener('change', update)
  onScopeDispose(() => query.removeEventListener('change', update))

  return isWide
}
