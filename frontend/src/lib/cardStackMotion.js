// Pure math of the card stack (adapted from Stack by Vue Bits, MIT + Commons Clause, © David Haz).

export const ORIGIN = [0.9, 0.9] // the fan opens from the bottom right corner
export const EXIT = [1, -0.3] // where the top card flies when sent to the back
export const CLICK_SLOP = 6 // px before a press counts as a drag, so links keep working
export const FLICK_SPEED = 650
export const LEAN_SPEED = 1300
export const LEAN_REACH = 260
export const PRESS_SCALE = 1.035

const SPRINGS = {
  place: [260, 24],
  settle: [320, 34],
  tuck: [240, 28],
  face: [240, 30],
  lean: [240, 28],
  press: [420, 34],
  fling: [650, 42],
}

export const clamp = (value, min, max) => Math.min(max, Math.max(min, value))
export const mix = (a, b, t) => a + (b - a) * t

// Where a card rests at a position of the fan (0 is the top card).
export const placement = (position, spread, depth) => ({
  x: 0,
  y: 0,
  rotate: position * spread * 8,
  scale: 1 - position * depth * 0.12,
})

// Pointer speed over the last 100 ms, from [x, y, time] samples.
export function releaseVelocity(samples, time) {
  const recent = samples.filter((sample) => time - sample[2] <= 100)
  if (recent.length < 2) return [0, 0]
  const first = recent[0]
  const last = recent[recent.length - 1]
  const elapsed = Math.max((last[2] - first[2]) / 1000, 0.008)
  return [(last[0] - first[0]) / elapsed, (last[1] - first[1]) / elapsed]
}

// With reduced motion every change is a short fade-like tween instead of a spring.
export function springFor(kind, { reduceMotion, speed }, extra = {}) {
  if (reduceMotion) return { duration: 0.2, ease: 'easeOut', delay: extra.delay || 0 }
  const [stiffness, damping] = SPRINGS[kind]
  return { type: 'spring', stiffness: stiffness * speed * speed, damping: damping * speed, restDelta: 0.01, restSpeed: 0.5, ...extra }
}

// The new order after the top card goes to the back, or the last card comes back to the top.
export const sendTopBack = (order) => (order.length < 2 ? order : [...order.slice(1), order[0]])
export const bringLastFront = (order) => (order.length < 2 ? order : [order[order.length - 1], ...order.slice(0, -1)])
