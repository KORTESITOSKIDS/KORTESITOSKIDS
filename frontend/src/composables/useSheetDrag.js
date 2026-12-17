import { ref } from 'vue'

const CLOSE_DISTANCE = 120
const CLOSE_SPEED = 0.5
const MIN_FLICK_DISTANCE = 24

// Drag a sheet down by its handle; a long or fast drag closes it, a short one snaps it back.
export function useSheetDrag(onClose) {
  const offset = ref(0)
  const dragging = ref(false)
  let start = null

  function onPointerdown(event) {
    start = { y: event.clientY, time: performance.now() }
    dragging.value = true
    event.currentTarget.setPointerCapture?.(event.pointerId)
  }

  function onPointermove(event) {
    if (!start) return
    offset.value = Math.max(0, event.clientY - start.y)
  }

  function onPointerup() {
    if (!start) return
    const distance = offset.value
    const speed = distance / Math.max(1, performance.now() - start.time)
    start = null
    dragging.value = false

    if (distance > CLOSE_DISTANCE || (speed > CLOSE_SPEED && distance > MIN_FLICK_DISTANCE)) {
      onClose()
      return
    }
    offset.value = 0
  }

  function reset() {
    start = null
    dragging.value = false
    offset.value = 0
  }

  return {
    offset,
    dragging,
    reset,
    handlers: { onPointerdown, onPointermove, onPointerup, onPointercancel: onPointerup },
  }
}
