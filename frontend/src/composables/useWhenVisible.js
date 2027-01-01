import { onBeforeUnmount, onMounted } from 'vue'

// Runs the callback once, when a part of the element is on screen (or right away without IntersectionObserver).
export function useWhenVisible(target, callback, { threshold = 0.15 } = {}) {
  let observer = null

  onMounted(() => {
    if (!target.value) return
    if (!('IntersectionObserver' in window)) {
      callback()
      return
    }
    observer = new IntersectionObserver((entries) => {
      if (!entries.some((entry) => entry.isIntersecting)) return
      observer.disconnect()
      observer = null
      callback()
    }, { threshold })
    observer.observe(target.value)
  })

  onBeforeUnmount(() => observer?.disconnect())
}
