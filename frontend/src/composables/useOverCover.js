import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'

// True while the header floats over the dark cover of the home page, so it shows its light version.
export function useOverCover(limit = 420) {
  const route = useRoute()
  const scrolled = ref(0)
  const sync = () => (scrolled.value = window.scrollY)

  onMounted(() => {
    sync()
    window.addEventListener('scroll', sync, { passive: true })
  })
  onBeforeUnmount(() => window.removeEventListener('scroll', sync))

  return computed(() => route.name === 'home' && scrolled.value < limit)
}
