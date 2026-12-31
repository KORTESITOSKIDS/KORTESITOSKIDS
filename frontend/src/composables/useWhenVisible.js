import { onBeforeUnmount, onMounted } from 'vue'

// Runs the callback once, when the element first reaches the screen (or right away without IntersectionObserver).
export function useWhenVisible(target, callback) {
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
    })
    observer.observe(target.value)
  })

  onBeforeUnmount(() => observer?.disconnect())
}
