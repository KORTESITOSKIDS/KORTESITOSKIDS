import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'

export const COVER_ID = 'home-cover'

// Where the floating header is: over the dark home cover (light version) or over scrolled content (cream band).
export function useOverCover() {
  const route = useRoute()
  const overCover = ref(false)
  const scrolled = ref(false)

  function sync() {
    const cover = route.name === 'home' ? document.getElementById(COVER_ID) : null
    // The header ends about 5rem below the top of the screen.
    const headerEnd = parseFloat(getComputedStyle(document.documentElement).fontSize) * 5
    overCover.value = Boolean(cover) && cover.getBoundingClientRect().bottom > headerEnd
    scrolled.value = window.scrollY > 8
  }

  watch(() => route.fullPath, () => nextTick(sync))
  onMounted(() => {
    sync()
    window.addEventListener('scroll', sync, { passive: true })
    window.addEventListener('resize', sync, { passive: true })
  })
  onBeforeUnmount(() => {
    window.removeEventListener('scroll', sync)
    window.removeEventListener('resize', sync)
  })

  return { overCover, scrolled }
}
