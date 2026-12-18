<script setup>
// Adapted from SlideCommit by Vue Bits (MIT + Commons Clause, © David Haz).
import { PhCaretRight, PhCheck } from '@phosphor-icons/vue'
import { animate, motionValue, useReducedMotion } from 'motion-v'
import { computed, onMounted, onUnmounted, ref, watchPostEffect } from 'vue'

const props = defineProps({
  label: { type: String, required: true },
  ariaLabel: { type: String, default: '' },
  doneLabel: { type: String, default: '¡Listo!' },
  pendingLabel: { type: String, default: 'Un momento…' },
  confirm: { type: Function, default: null },
  holdMs: { type: Number, default: 1500 },
  disabled: { type: Boolean, default: false },
})
const emit = defineEmits(['done', 'error', 'progress'])

const PAD = 4
const GRIP = 52
const TAP_SLOP = 6
const MIN_PENDING = 300
const EASE_OUT = [0.23, 1, 0.32, 1]
const SHAKE = [0, -5, 5, -3, 3, -1, 0]
const STIFFNESS = 580
const MASS = 0.9
const CRITICAL = 2 * Math.sqrt(STIFFNESS * MASS)
const commitSpring = { type: 'spring', stiffness: STIFFNESS, damping: CRITICAL, mass: MASS }
const homeSpring = { ...commitSpring, damping: CRITICAL * 0.62 }

const clamp = (value, min, max) => Math.min(max, Math.max(min, value))
const velocityOf = (hist) => {
  if (hist.length < 2) return 0
  const [t0, x0] = hist[0]
  const [t1, x1] = hist[hist.length - 1]
  return ((x1 - x0) / Math.max(1, t1 - t0)) * 1000
}

const reduce = useReducedMotion()
const phase = ref('idle')
const held = ref(false)
const width = ref(0)
const trackRef = ref(null)
const capsuleRef = ref(null)
const contentRef = ref(null)
const labelRef = ref(null)
const iconRef = ref(null)
const spinRef = ref(null)
let grip = null
let timer
let homeTimer
let run = 0
let lastPercent = -1
let resizer
const offs = []

const inner = computed(() => Math.max(GRIP, width.value - PAD * 2))
const travel = computed(() => Math.max(1, inner.value - GRIP))

const x = motionValue(0)
const anchor = motionValue(0)
const shown = motionValue(1)
const spin = motionValue(0)
const pulse = motionValue(1)
const shake = motionValue(0)
const values = [x, anchor, shown, spin, pulse, shake]

// Writes the styles by hand, so dragging never waits for a Vue render.
function paint() {
  const T = travel.value
  const W = inner.value
  const v = clamp(x.get(), 0, T)
  const edge = v + GRIP + clamp(anchor.get() - v, 0, T)
  const q = 1 - Math.min(0.08, Math.max(0, -x.get()) / 110)
  const cap = capsuleRef.value
  if (cap) {
    cap.style.clipPath = `inset(0 ${W - edge}px 0 ${v}px round ${GRIP / 2}px)`
    cap.style.transform = `scale(${q}, ${1 / q})`
    cap.style.transformOrigin = `${v}px 50%`
    const percent = Math.round((Math.max(v, clamp(anchor.get(), 0, T)) / T) * 100)
    if (percent !== lastPercent) {
      lastPercent = percent
      cap.setAttribute('aria-valuenow', String(percent))
      emit('progress', percent)
    }
  }
  if (contentRef.value) contentRef.value.style.transform = `translateX(${(v + edge) / 2 - W / 2}px)`
  if (labelRef.value) labelRef.value.style.opacity = String(shown.get() * clamp(1 - v / (T * 0.55), 0, 1))
  if (iconRef.value) iconRef.value.style.opacity = String(shown.get())
  if (spinRef.value) spinRef.value.style.opacity = String(spin.get())
  if (trackRef.value) trackRef.value.style.transform = `translateX(${shake.get()}px) scale(${pulse.get()})`
}
watchPostEffect(paint)

onMounted(() => {
  values.forEach((value) => offs.push(value.on('change', paint)))
  resizer = new ResizeObserver(([entry]) => {
    width.value = entry.contentRect.width
  })
  resizer.observe(trackRef.value)
})

onUnmounted(() => {
  clearTimeout(timer)
  clearTimeout(homeTimer)
  resizer?.disconnect()
  offs.forEach((off) => off())
  values.forEach((value) => value.stop())
  run += 1
})

const local = (clientX) => clientX - (trackRef.value?.getBoundingClientRect().left ?? 0)

function goHome(velocity = 0) {
  if (reduce.value) animate(x, 0, { duration: 0.2, ease: EASE_OUT })
  else animate(x, 0, { ...homeSpring, velocity: Math.min(0, velocity) })
}

function settle() {
  phase.value = 'idle'
  animate(shown, 1, { duration: 0.2, delay: 0.12 })
  if (reduce.value) anchor.set(0)
  else animate(anchor, 0, { type: 'spring', duration: 0.3, bounce: 0 })
}

function resolve(viaKey) {
  phase.value = 'done'
  anchor.set(travel.value)
  animate(spin, 0, { duration: 0.12 })
  if (reduce.value) x.set(0)
  else {
    animate(x, 0, commitSpring)
    if (!viaKey) animate(pulse, [1, 0.974, 1], { duration: 0.46, times: [0, 0.62, 1], ease: EASE_OUT, delay: 0.1 })
  }
  emit('done')
  if (props.holdMs > 0) timer = setTimeout(settle, props.holdMs)
}

function reject(reason) {
  phase.value = 'error'
  emit('error', reason)
  animate(spin, 0, { duration: 0.12 })
  animate(shown, 1, { duration: 0.2, delay: 0.12 })
  if (reduce.value) goHome()
  else {
    animate(shake, SHAKE, { duration: 0.45, ease: EASE_OUT })
    homeTimer = setTimeout(() => {
      if (!grip) goHome()
    }, 300)
  }
  timer = setTimeout(() => (phase.value = 'idle'), Math.max(props.holdMs, 1500))
}

function commit(viaKey) {
  clearTimeout(timer)
  const id = ++run
  x.set(travel.value)
  let out
  try {
    out = props.confirm?.()
  } catch (reason) {
    reject(reason)
    return
  }
  if (typeof out?.then !== 'function') {
    animate(shown, 0, { duration: 0.12 })
    resolve(viaKey)
    return
  }
  phase.value = 'pending'
  animate(shown, 0, { duration: 0.2 })
  animate(spin, 1, { duration: 0.2 })
  const t0 = performance.now()
  const later = (fn) =>
    setTimeout(() => {
      if (id === run) fn()
    }, Math.max(0, MIN_PENDING - (performance.now() - t0)))
  out.then(
    () => later(() => resolve(viaKey)),
    (reason) => later(() => reject(reason)),
  )
}

// A tap or a key slides the handle to the end before committing.
function slideAndCommit(viaKey) {
  if (reduce.value) return commit(viaKey)
  const id = ++run
  phase.value = 'pending'
  animate(x, travel.value, { duration: 0.3, ease: EASE_OUT }).finished.then(() => {
    if (id === run) commit(viaKey)
  })
}

const busy = () => props.disabled || phase.value !== 'idle'

function down(e) {
  if (busy() || grip || e.button !== 0) return
  x.stop()
  grip = { id: e.pointerId, start: e.clientX, grab: local(e.clientX) - x.get(), moved: false, hist: [] }
  held.value = true
  trackRef.value?.setPointerCapture(e.pointerId)
}

function move(e) {
  const g = grip
  if (!g || g.id !== e.pointerId) return
  if (Math.abs(e.clientX - g.start) > TAP_SLOP) g.moved = true
  if (!g.moved) return
  const next = clamp(local(e.clientX) - g.grab, 0, travel.value)
  g.hist.push([e.timeStamp, next])
  if (g.hist.length > 4) g.hist.shift()
  x.set(next)
}

function up(e) {
  const g = grip
  if (!g || g.id !== e.pointerId) return
  grip = null
  held.value = false
  if (trackRef.value?.hasPointerCapture(e.pointerId)) trackRef.value.releasePointerCapture(e.pointerId)
  if (e.type === 'pointercancel') goHome()
  else if (x.get() >= travel.value - 1) commit(false)
  else if (g.moved) goHome(velocityOf(g.hist))
  else slideAndCommit(false)
}

function onKeyDown(e) {
  if (busy()) return
  const step = travel.value / 10
  if (['Enter', ' ', 'End'].includes(e.key)) {
    e.preventDefault()
    slideAndCommit(true)
  } else if (e.key === 'ArrowRight' || e.key === 'ArrowUp') {
    e.preventDefault()
    const next = Math.min(travel.value, x.get() + step)
    x.set(next)
    if (next >= travel.value) commit(true)
  } else if (e.key === 'ArrowLeft' || e.key === 'ArrowDown') {
    e.preventDefault()
    x.set(Math.max(0, x.get() - step))
  } else if (e.key === 'Home' || e.key === 'Escape') {
    e.preventDefault()
    x.set(0)
  }
}

const layer = 'pointer-events-none absolute inset-0 flex items-center justify-center'
</script>

<template>
  <div
    ref="trackRef"
    class="relative h-15 w-full touch-none rounded-pill bg-primary text-white select-none has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-ink"
    :class="disabled ? 'pointer-events-none opacity-55' : phase !== 'idle' ? '' : held ? 'cursor-grabbing' : 'cursor-grab'"
    :data-phase="phase"
    @pointerdown="down"
    @pointermove="move"
    @pointerup="up"
    @pointercancel="up"
  >
    <span ref="labelRef" :class="layer" class="gap-2.5 pl-11 text-lg font-semibold whitespace-nowrap" aria-hidden="true">
      {{ label }}
      <span class="flex max-[374px]:hidden">
        <PhCaretRight :size="16" weight="bold" class="-mr-1.5 opacity-55" />
        <PhCaretRight :size="16" weight="bold" class="-mr-1.5 opacity-80" />
        <PhCaretRight :size="16" weight="bold" />
      </span>
    </span>
    <div
      ref="capsuleRef"
      role="slider"
      :tabindex="disabled ? -1 : 0"
      :aria-label="ariaLabel || label"
      aria-valuemin="0"
      aria-valuemax="100"
      aria-valuenow="0"
      :aria-busy="phase === 'pending' || undefined"
      :aria-disabled="disabled || undefined"
      class="absolute inset-1 rounded-pill outline-none transition-colors duration-200"
      :class="phase === 'done' ? 'bg-success text-white' : 'bg-surface text-primary'"
      @keydown="onKeyDown"
    >
      <div ref="contentRef" class="absolute inset-0">
        <span ref="iconRef" :class="layer" aria-hidden="true"><slot name="icon" /></span>
        <span ref="spinRef" :class="layer" style="opacity: 0" aria-hidden="true">
          <svg
            viewBox="0 0 24 24"
            class="size-6"
            :class="phase === 'pending' ? 'motion-safe:animate-spin motion-reduce:animate-pulse' : ''"
          >
            <circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2.4" stroke-opacity="0.25" />
            <path d="M12 3a9 9 0 0 1 9 9" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" />
          </svg>
        </span>
        <span
          :class="[layer, phase === 'done' ? 'scale-100 opacity-100' : 'scale-95 opacity-0']"
          class="gap-2 text-lg font-semibold transition duration-200 ease-out motion-reduce:scale-100"
          aria-hidden="true"
        >
          <PhCheck :size="24" weight="bold" />
          {{ doneLabel }}
        </span>
      </div>
    </div>
    <span class="sr-only" aria-live="polite">{{ phase === 'pending' ? pendingLabel : phase === 'done' ? doneLabel : '' }}</span>
  </div>
</template>
