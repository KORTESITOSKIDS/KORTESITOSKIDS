// Smooth scroll for the whole app. Native touch scrolling is kept on phones.
// Scrollable inner areas (modals, chat, slot lists) need data-lenis-prevent.
import Lenis from 'lenis'
import 'lenis/dist/lenis.css'

let lenis = null

export function startLenis() {
  if (lenis || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return
  lenis = new Lenis({ autoRaf: true })
}

export function lockScroll() {
  lenis?.stop()
  document.documentElement.style.overflow = 'hidden'
}

export function unlockScroll() {
  document.documentElement.style.overflow = ''
  lenis?.start()
}

export function scrollToTop() {
  if (lenis) lenis.scrollTo(0, { immediate: true })
  else window.scrollTo(0, 0)
}
