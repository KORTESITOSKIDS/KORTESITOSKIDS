import { computed } from 'vue'
import { DEFAULT_CROP, clampCrop, cropBox } from '@/lib/images'

const KEY_STEP = 0.02
const KEY_ZOOM = 0.1
const WHEEL_SPEED = 0.0015
const WHEEL_UNITS = [1, 16, 400] // pixels, lines (Firefox) and pages

// Drag, pinch, wheel and keys that move and zoom a photo inside a square frame.
export function useImageCrop(frame, size, crop) {
  const pointers = new Map()
  let last = null

  function commit(next) {
    if (size.value) crop.value = clampCrop(size.value.width, size.value.height, next)
  }

  // The point under the fingers or the cursor stays in place while zooming.
  function zoomAt(zoom, point = { x: 0, y: 0 }, base = crop.value) {
    if (!size.value) return
    const next = clampCrop(size.value.width, size.value.height, { ...base, zoom })
    const ratio = next.zoom / base.zoom
    commit({ ...next, x: point.x - (point.x - base.x) * ratio, y: point.y - (point.y - base.y) * ratio })
  }

  function toFrame(event) {
    const box = frame.value.getBoundingClientRect()
    return { x: (event.clientX - box.left) / box.width - 0.5, y: (event.clientY - box.top) / box.height - 0.5 }
  }

  function gesture() {
    const [first, second] = [...pointers.values()]
    if (!second) return { ...first, distance: 0 }
    return {
      x: (first.x + second.x) / 2,
      y: (first.y + second.y) / 2,
      distance: Math.hypot(first.x - second.x, first.y - second.y),
    }
  }

  function onPointerdown(event) {
    if (!size.value || pointers.size >= 2) return
    event.currentTarget.setPointerCapture?.(event.pointerId)
    pointers.set(event.pointerId, toFrame(event))
    last = gesture()
  }

  function onPointermove(event) {
    if (!pointers.has(event.pointerId)) return
    pointers.set(event.pointerId, toFrame(event))
    const now = gesture()
    const moved = { ...crop.value, x: crop.value.x + now.x - last.x, y: crop.value.y + now.y - last.y }

    if (now.distance && last.distance) zoomAt(moved.zoom * (now.distance / last.distance), now, moved)
    else commit(moved)
    last = now
  }

  function onPointerup(event) {
    pointers.delete(event.pointerId)
    last = pointers.size ? gesture() : null
  }

  function onWheel(event) {
    if (!size.value) return
    event.preventDefault()
    const delta = event.deltaY * (WHEEL_UNITS[event.deltaMode] ?? 1)
    zoomAt(crop.value.zoom * Math.exp(-delta * WHEEL_SPEED), toFrame(event))
  }

  function onKeydown(event) {
    const moves = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] }
    const zooms = { '+': 1, '=': 1, '-': -1, _: -1 }

    if (moves[event.key]) {
      const [dx, dy] = moves[event.key]
      commit({ ...crop.value, x: crop.value.x + dx * KEY_STEP, y: crop.value.y + dy * KEY_STEP })
    } else if (zooms[event.key]) {
      zoomAt(crop.value.zoom + zooms[event.key] * KEY_ZOOM)
    } else {
      return
    }
    event.preventDefault()
  }

  // Turns clockwise around the frame's center, so the framed face stays in the middle.
  function rotate() {
    const { x, y, rotation } = crop.value
    commit({ ...crop.value, rotation: (rotation + 90) % 360, x: -y, y: x })
  }

  function reset() {
    pointers.clear()
    last = null
    crop.value = { ...DEFAULT_CROP }
  }

  const framed = computed(() => {
    const { zoom, x, y, rotation } = crop.value
    return zoom !== 1 || x !== 0 || y !== 0 || rotation !== 0
  })

  const imageStyle = computed(() => {
    if (!size.value) return { visibility: 'hidden' }
    const { zoom, x, y, rotation } = crop.value
    const box = cropBox(size.value.width, size.value.height, zoom)
    return {
      width: `${box.width * 100}%`,
      height: `${box.height * 100}%`,
      left: `${(0.5 + x) * 100}%`,
      top: `${(0.5 + y) * 100}%`,
      transform: `translate(-50%, -50%) rotate(${rotation}deg)`,
    }
  })

  return {
    handlers: { onPointerdown, onPointermove, onPointerup, onPointercancel: onPointerup, onLostpointercapture: onPointerup },
    onWheel,
    onKeydown,
    zoomAt,
    rotate,
    reset,
    framed,
    imageStyle,
  }
}
