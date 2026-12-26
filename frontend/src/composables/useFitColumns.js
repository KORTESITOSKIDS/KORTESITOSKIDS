import { onBeforeUnmount, ref, watch } from 'vue'

// Fits as many columns as the element's width allows, each at least `min` rem wide.
export function useFitColumns(target, { min, gap }) {
  const count = ref(3)
  const width = ref(null)
  let observer

  function measure(element) {
    const rem = parseFloat(getComputedStyle(document.documentElement).fontSize)
    const space = element.clientWidth
    const fit = Math.max(1, Math.floor((space + gap * rem) / ((min + gap) * rem)))
    count.value = fit
    width.value = `${(space - gap * rem * (fit - 1)) / fit}px`
  }

  watch(target, (element) => {
    observer?.disconnect()
    if (!element) return
    measure(element)
    observer = new ResizeObserver(() => measure(element))
    observer.observe(element)
  }, { immediate: true, flush: 'post' })

  onBeforeUnmount(() => observer?.disconnect())
  return { count, width }
}
