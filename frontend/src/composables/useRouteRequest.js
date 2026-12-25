import { onBeforeUnmount } from 'vue'
import { useRoute } from 'vue-router'

export function useRouteRequest() {
  const route = useRoute()
  let revision = 0
  let active = true

  onBeforeUnmount(() => { active = false })

  return async function run(request) {
    if (!active) return false

    const current = ++revision
    const path = route.path
    await request()

    return active && current === revision && path === route.path
  }
}
