import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'

export const COVER_ID = 'home-cover'

const ALWAYS_SHOWN = 80 // px from the top where the header never hides
const STOP_DELAY = 1000 // ms without scrolling that count as a stop
const JITTER = 4 // px ignored, so tiny moves do not flicker

// Floating header state: over the dark home cover, over scrolled content (cream band), hidden while going down.
export function useHeaderScroll() {
  const route = useRoute()
  const overCover = ref(false)
  const scrolled = ref(false)
  const hidden = ref(false)
  let lastY = 0
  let stopTimer = null

  function sync() {
    const cover = route.name === 'home' ? document.getElementById(COVER_ID) : null
    // The header ends about 5rem below the top of the screen.
    const headerEnd = parseFloat(getComputedStyle(document.documentElement).fontSize) * 5
    overCover.value = Boolean(cover) && cover.getBoundingClientRect().bottom > headerEnd
    scrolled.value = window.scrollY > 8
  }

  function onScroll() {
    sync()
    const y = window.scrollY
    if (y < ALWAYS_SHOWN || y < lastY - JITTER) hidden.value = false
    else if (y > lastY + JITTER) hidden.value = true
    if (Math.abs(y - lastY) > JITTER || y < ALWAYS_SHOWN) lastY = y
    clearTimeout(stopTimer)
    stopTimer = setTimeout(() => (hidden.value = false), STOP_DELAY)
  }

  watch(() => route.fullPath, () => {
    hidden.value = false
    nextTick(sync)
  })
  onMounted(() => {
    lastY = window.scrollY
    sync()
    window.addEventListener('scroll', onScroll, { passive: true })
    window.addEventListener('resize', sync, { passive: true })
  })
  onBeforeUnmount(() => {
    clearTimeout(stopTimer)
    window.removeEventListener('scroll', onScroll)
    window.removeEventListener('resize', sync)
  })

  return { overCover, scrolled, hidden }
}
