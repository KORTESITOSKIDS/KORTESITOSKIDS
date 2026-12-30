import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { useIsDesktop } from '@/composables/useIsDesktop'

// The page stays still and only its list scrolls: on every size (true) or only from 1024 px ('desktop').
export function useFitViewport() {
  const route = useRoute()
  const isDesktop = useIsDesktop()

  return computed(() => route.meta.fitViewport === true || (route.meta.fitViewport === 'desktop' && isDesktop.value))
}
