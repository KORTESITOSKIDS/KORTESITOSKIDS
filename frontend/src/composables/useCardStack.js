// Motion of CardStack: drag the top card away to send it back (adapted from Stack by Vue Bits, MIT + Commons Clause, © David Haz).
import { animate, cancelFrame, frame as frameloop, motionValue } from 'motion-v'
import { onBeforeUnmount, onMounted, ref, shallowRef, watch } from 'vue'
import {
  bringLastFront, clamp, CLICK_SLOP, EXIT, FLICK_SPEED, LEAN_REACH, LEAN_SPEED, mix,
  ORIGIN, placement, PRESS_SCALE, releaseVelocity, sendTopBack, springFor,
} from '@/lib/cardStackMotion'

export function useCardStack({ count, root, settings: readSettings }) {
  const order = shallowRef(Array.from({ length: count.value }, (_, index) => index))
  const dragging = ref(false)
  const values = new Map()
  const elements = new Map()
  const flying = new Map()
  const unsubscribers = []
  const timers = new Set()
  let drag = null
  let alive = true
  let mounted = false

  const settings = () => ({ ...readSettings(), count: count.value })
  const entryFor = (index) => elements.get(index) ?? elements.set(index, {}).get(index)

  function render(index) {
    const v = values.get(index)
    const entry = elements.get(index)
    if (!v || !entry) return
    if (entry.card) {
      const style = entry.card.style
      style.transform = `translateX(${v.x.get()}px) translateY(${v.y.get()}px) scale(${v.scale.get()}) rotate(${v.rotate.get()}deg)`
      style.transformOrigin = `${ORIGIN[0] * 100}% ${ORIGIN[1] * 100}% 0`
      style.zIndex = String(Math.round(v.z.get()))
      style.opacity = String(v.opacity.get())
    }
    if (entry.face) {
      entry.face.style.transform = `perspective(800px) scale(${v.lift.get()}) rotate(${v.spin.get()}deg) rotateX(${v.tiltX.get()}deg) rotateY(${v.tiltY.get()}deg)`
      entry.face.style.transformOrigin = `${v.grabX.get() * 100}% ${v.grabY.get() * 100}% 0`
    }
    if (entry.shade) entry.shade.style.opacity = String(v.shade.get())
  }

  function valuesFor(index) {
    if (values.has(index)) return values.get(index)
    const s = settings()
    const position = Math.max(0, order.value.indexOf(index))
    const start = placement(s.reduceMotion ? Math.min(position, s.visible - 1) : 0, s.spread, s.depth)
    const v = {
      x: motionValue(start.x), y: motionValue(start.y), rotate: motionValue(start.rotate), scale: motionValue(start.scale),
      tiltX: motionValue(0), tiltY: motionValue(0), spin: motionValue(0), lift: motionValue(1),
      grabX: motionValue(0.5), grabY: motionValue(0.5), z: motionValue(s.count - position),
      opacity: motionValue(position < s.visible ? 1 : 0), shade: motionValue(0),
    }
    values.set(index, v)
    const entry = entryFor(index)
    entry.render = () => render(index)
    Object.values(v).forEach((value) => unsubscribers.push(value.on('change', () => entry.render && frameloop.render(entry.render))))
    return v
  }

  function bindElement(index, part, element) {
    const entry = entryFor(index)
    if (element instanceof HTMLElement) {
      if (entry[part] === element) return
      entry[part] = element
      valuesFor(index)
      render(index)
    } else delete entry[part]
  }

  function settleFace(v, s, delay = 0) {
    const transition = springFor('face', s, { delay })
    animate(v.tiltX, 0, transition)
    animate(v.tiltY, 0, transition)
    animate(v.spin, 0, transition)
    animate(v.lift, 1, transition)
  }

  function placeCard(index, position, { delay = 0, lift = 0, kind = 'place', velocity = null, keepZ = false } = {}) {
    const s = settings()
    const v = valuesFor(index)
    const shown = Math.min(position, s.visible - 1)
    const target = placement(shown, s.spread, s.depth)
    if (lift > 0 && shown > 0) {
      const ahead = placement(shown - 1, s.spread, s.depth)
      for (const key of ['x', 'y', 'rotate', 'scale']) target[key] = mix(target[key], ahead[key], lift)
    }
    const spring = springFor(kind, s, { delay })
    const fade = { duration: s.reduceMotion ? 0.2 : 0.35 / s.speed, ease: 'easeOut', delay }
    if (!keepZ) v.z.set(s.count - position)
    animate(v.x, target.x, velocity ? { ...spring, velocity: velocity[0] } : spring)
    animate(v.y, target.y, velocity ? { ...spring, velocity: velocity[1] } : spring)
    animate(v.rotate, target.rotate, spring)
    animate(v.scale, target.scale, spring)
    settleFace(v, s, delay)
    animate(v.opacity, position < s.visible ? 1 : 0, fade)
    animate(v.shade, Math.min(0.6, shown * s.depth * 0.14 * (1 - lift)), fade)
  }

  function placeAll({ stagger = 0, lift = 0, released = -1, velocity = null, kind = 'place' } = {}) {
    order.value.forEach((index, position) => {
      const flight = flying.get(index)
      if (flight && !flight.turned) return
      if (drag?.moved && drag.card === index) return
      placeCard(index, position, {
        delay: position * stagger,
        lift: position > 0 ? lift : 0,
        kind: flight ? 'tuck' : index === released ? 'settle' : kind,
        velocity: index === released ? velocity : null,
        keepZ: Boolean(flight),
      })
    })
  }

  // The top card flies out, then tucks in at the back once it clears the pile.
  function next(direction = null, velocity = null) {
    const s = settings()
    const top = order.value[0]
    if (order.value.length < 2 || flying.has(top)) return
    const after = sendTopBack(order.value)
    if (s.reduceMotion) {
      order.value = after
      return
    }
    let [dx, dy] = direction || EXIT
    const length = Math.hypot(dx, dy) || 1
    dx /= length
    dy /= length
    const bounds = root.value?.getBoundingClientRect()
    const clearance = Math.min((bounds?.width || 240) / Math.max(Math.abs(dx), 0.01), (bounds?.height || 240) / Math.max(Math.abs(dy), 0.01))
    const home = placement(0, s.spread, s.depth)
    const travel = clearance * 1.12 + 40
    const out = [home.x + dx * travel, home.y + dy * travel]
    const v = valuesFor(top)
    const launch = springFor('fling', s)
    const flight = { turned: false }
    flying.set(top, flight)
    v.z.set(s.count + 1)
    animate(v.x, out[0], velocity ? { ...launch, velocity: velocity[0] } : launch)
    animate(v.y, out[1], velocity ? { ...launch, velocity: velocity[1] } : launch)
    settleFace(v, s)
    order.value = after
    const span = Math.max(Math.hypot(out[0] - v.x.get(), out[1] - v.y.get()), 1)
    let landed = false
    const turn = () => {
      flight.turned = true
      const position = order.value.indexOf(top)
      if (position >= 0) placeCard(top, position, { kind: 'tuck', keepZ: !landed })
    }
    const land = () => {
      landed = true
      if (flying.get(top) === flight) flying.delete(top)
      const position = order.value.indexOf(top)
      if (position >= 0) v.z.set(settings().count - position)
    }
    const fallback = setTimeout(() => {
      timers.delete(fallback)
      if (!flight.turned) turn()
      if (!landed) land()
    }, 1500 / s.speed)
    timers.add(fallback)
    const clearOfPile = () => {
      const mine = elements.get(top)?.card?.getBoundingClientRect()
      if (!mine) return true
      for (const [index, entry] of elements) {
        if (!entry.card || index === top || flying.has(index) || valuesFor(index).opacity.get() < 0.5) continue
        const box = entry.card.getBoundingClientRect()
        if (mine.left < box.right && mine.right > box.left && mine.top < box.bottom && mine.bottom > box.top) return false
      }
      return true
    }
    const watchFlight = () => {
      if (!alive || (flight.turned && landed)) {
        timers.delete(fallback)
        return clearTimeout(fallback)
      }
      const outward = v.x.getVelocity() * dx + v.y.getVelocity() * dy
      if (!flight.turned && (Math.hypot(out[0] - v.x.get(), out[1] - v.y.get()) <= span * 0.06 || outward < 0)) turn()
      if (!landed && (clearOfPile() || (flight.turned && outward < 0))) land()
      requestAnimationFrame(watchFlight)
    }
    requestAnimationFrame(watchFlight)
  }

  // The card at the back comes to the top again.
  function previous() {
    if (order.value.length < 2 || flying.size) return
    order.value = bringLastFront(order.value)
  }

  function lean(state) {
    const s = settings()
    if (s.reduceMotion) return
    const v = valuesFor(state.card)
    const offsetX = v.x.get() - state.homeX
    const offsetY = v.y.get() - state.homeY
    const sideways = clamp(state.vx / LEAN_SPEED, -1, 1) * 0.7 + clamp(offsetX / LEAN_REACH, -1, 1) * 0.3
    const upward = clamp(-state.vy / LEAN_SPEED, -1, 1) * 0.7 + clamp(-offsetY / LEAN_REACH, -1, 1) * 0.3
    const follow = springFor('lean', s)
    animate(v.tiltY, sideways * s.tilt, follow)
    animate(v.tiltX, upward * s.tilt, follow)
    animate(v.spin, clamp(offsetX / LEAN_REACH, -1, 1) * 6, follow)
  }

  function onMove(event) {
    if (!drag || event.pointerId !== drag.id) return
    const s = settings()
    const dx = event.clientX - drag.startX
    const dy = event.clientY - drag.startY
    const v = valuesFor(drag.card)
    if (!drag.moved) {
      if (Math.hypot(dx, dy) < CLICK_SLOP) return
      drag.moved = true
      v.x.stop()
      v.y.stop()
      drag.originX = v.x.get() - dx
      drag.originY = v.y.get() - dy
      try { drag.element.setPointerCapture(drag.id) } catch { /* the pointer already left */ }
      dragging.value = true
    }
    v.x.set(drag.originX + dx)
    v.y.set(drag.originY + dy)
    drag.samples.push([event.clientX, event.clientY, event.timeStamp])
    if (drag.samples.length > 12) drag.samples.shift()
    ;[drag.vx, drag.vy] = releaseVelocity(drag.samples, event.timeStamp)
    lean(drag)
    clearTimeout(drag.idle)
    const state = drag
    drag.idle = setTimeout(() => {
      if (drag !== state) return
      state.vx = 0
      state.vy = 0
      lean(state)
    }, 70)
    const progress = clamp(Math.hypot(dx, dy) / Math.max(s.threshold, 1), 0, 1)
    if (Math.abs(progress - drag.progress) > 0.05) {
      drag.progress = progress
      placeAll({ lift: progress * 0.4, kind: 'settle' })
    }
  }

  function stopListening() {
    window.removeEventListener('pointermove', onMove)
    window.removeEventListener('pointerup', onUp)
    window.removeEventListener('pointercancel', onUp)
  }

  // A drag that ends over a link must not open it: the browser still sends the click.
  function swallowClick(element) {
    const block = (event) => {
      event.preventDefault()
      event.stopPropagation()
    }
    element.addEventListener('click', block, { capture: true, once: true })
    const timer = setTimeout(() => {
      timers.delete(timer)
      element.removeEventListener('click', block, { capture: true })
    }, 400)
    timers.add(timer)
  }

  function onUp(event) {
    if (!drag || event.pointerId !== drag.id) return
    const state = drag
    drag = null
    clearTimeout(state.idle)
    stopListening()
    try { state.element.releasePointerCapture(state.id) } catch { /* already released */ }
    const s = settings()
    if (!state.moved) return settleFace(valuesFor(state.card), s)
    dragging.value = false
    swallowClick(state.element)
    const dx = event.clientX - state.startX
    const dy = event.clientY - state.startY
    const [vx, vy] = releaseVelocity(state.samples, event.timeStamp)
    const distance = Math.hypot(dx, dy)
    const pace = Math.hypot(vx, vy)
    const flick = pace > FLICK_SPEED && distance > 16 && vx * dx + vy * dy > 0
    if (event.type === 'pointerup' && s.count > 1 && (distance > s.threshold || flick)) next(pace > 300 ? [vx, vy] : [dx, dy], [vx, vy])
    else placeAll({ released: state.card, velocity: [clamp(vx, -3000, 3000), clamp(vy, -3000, 3000)] })
  }

  function onDown(event, index) {
    if (event.button !== 0 || drag || order.value[0] !== index || flying.has(index)) return
    const s = settings()
    const v = valuesFor(index)
    const home = placement(0, s.spread, s.depth)
    const bounds = event.currentTarget.getBoundingClientRect()
    v.grabX.set(clamp((event.clientX - bounds.left) / Math.max(bounds.width, 1), 0, 1))
    v.grabY.set(clamp((event.clientY - bounds.top) / Math.max(bounds.height, 1), 0, 1))
    if (!s.reduceMotion) animate(v.lift, PRESS_SCALE, springFor('press', s))
    drag = {
      card: index, id: event.pointerId, element: event.currentTarget, startX: event.clientX, startY: event.clientY,
      originX: 0, originY: 0, homeX: home.x, homeY: home.y, vx: 0, vy: 0, idle: 0, moved: false, progress: 0,
      samples: [[event.clientX, event.clientY, event.timeStamp]],
    }
    window.addEventListener('pointermove', onMove)
    window.addEventListener('pointerup', onUp)
    window.addEventListener('pointercancel', onUp)
  }

  watch(count, (value) => {
    if (order.value.length === value) return
    order.value = Array.from({ length: value }, (_, index) => index)
  }, { flush: 'sync' })

  watch([order, count], () => mounted && placeAll(), { flush: 'post' })

  onMounted(() => {
    placeAll({ stagger: 0.06 })
    mounted = true
  })

  onBeforeUnmount(() => {
    alive = false
    if (drag) clearTimeout(drag.idle)
    timers.forEach((timer) => clearTimeout(timer))
    stopListening()
    elements.forEach((entry) => entry.render && cancelFrame(entry.render))
    unsubscribers.forEach((unsubscribe) => unsubscribe())
    values.forEach((group) => Object.values(group).forEach((value) => value.stop()))
  })

  return { order, dragging, bindElement, onDown, next, previous }
}
