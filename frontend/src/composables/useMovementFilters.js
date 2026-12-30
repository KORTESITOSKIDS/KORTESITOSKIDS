import { useRoute, useRouter } from 'vue-router'
import { MOVEMENT_FILTER_KEYS } from '@/lib/inventory'

// Movement filters live in the address, so links and the back button keep them.
export function useMovementFilters() {
  const route = useRoute()
  const router = useRouter()

  // Choosing a filter replaces the address; a searched serial adds a step to go back to.
  function apply(changes, mode = 'replace') {
    const query = { ...route.query }
    for (const [key, value] of Object.entries(changes)) query[key] = value || undefined
    void router[mode]({ query })
  }

  function clear() {
    const query = Object.fromEntries(Object.entries(route.query).filter(([key]) => !MOVEMENT_FILTER_KEYS.includes(key)))
    void router.replace({ query })
  }

  return { apply, clear }
}
