<script setup>
// Adapted from CodeSlots by Vue Bits (MIT + Commons Clause, © David Haz).
import { PhCheck } from '@phosphor-icons/vue'
import { animate, motion, motionValue, useMotionValue, useReducedMotion, useTransform } from 'motion-v'
import { computed, onMounted, onUnmounted, ref, useId, watch } from 'vue'
import CodeSlot from '@/components/ui/forms/CodeSlot.vue'

const EASE_OUT = [0.23, 1, 0.32, 1]
const BOUNCE = 0.2
const SETTLE = 0.3
const CASCADE_MS = 20
const WASH_IN = 0.3
const WASH_OUT = 0.2
const SINK_DELAY = 0.06
const SINK_STEP = 0.03
const CHECK_DELAY = 0.28
const CHECK_RISE = 8

const props = defineProps({
  length: { type: Number, default: 6 },
  status: { type: String, default: 'idle' }, // idle | pending | error | success
  disabled: { type: Boolean, default: false },
  autoFocus: { type: Boolean, default: false },
  ariaLabel: { type: String, default: 'Código de verificación' },
})

const emit = defineEmits(['change', 'complete'])

const clamp01 = (value) => Math.min(1, Math.max(0, value))
const digitsOf = (raw) => String(raw ?? '').replace(/\D/g, '')
const firstEmptyOf = (slots) => {
  const index = slots.indexOf('')
  return index === -1 ? slots.length - 1 : index
}
const isFull = (slots) => slots.every(Boolean)

const uid = useId()
const reduce = useReducedMotion()
const inputRef = ref(null)
const rowRef = ref(null)
const geometry = ref({ pitch: 0, width: 0, height: 0, radius: 0 })

let cur = Array.from({ length: props.length }, () => '')
const slots = ref(cur)
const active = ref(0)
const focused = ref(false)
const veiled = ref(props.status === 'success')
const activeMv = useMotionValue(0)
const pitchMv = useMotionValue(0)
const openMv = useMotionValue(props.status === 'success' ? 1 : 0)
const checkMv = useMotionValue(props.status === 'success' ? 1 : 0)
const mvs = Array.from({ length: props.length }, () => motionValue(0))
const drops = Array.from({ length: props.length }, () => motionValue(props.status === 'success' ? 1 : 0))

const glide = new Set()
let target = []
let draining = false
let drainTimer
let prevStatus = props.status
let resizeObserver

const setSlots = (next) => {
  cur = next
  slots.value = next
}

const drive = (i, to, delayMs = 0) => {
  target[i] = to
  if (reduce.value) {
    mvs[i].jump(to)
    return
  }
  animate(mvs[i], to, { type: 'spring', duration: SETTLE, bounce: BOUNCE, delay: delayMs / 1000 })
}
const land = (i, delayMs = 0) => {
  if (mvs[i].get() > 0) mvs[i].jump(0)
  drive(i, 1, delayMs)
}
const moveActive = (next, crossed) => {
  crossed.forEach((j) => glide.add(j))
  activeMv.jump(next)
  active.value = next
}
const jumpActive = (next) => {
  glide.clear()
  activeMv.jump(next)
  active.value = next
}

const caretX = useTransform(() => {
  const pitch = pitchMv.get()
  const a = activeMv.get()
  let x = a * pitch
  for (let j = 0; j < mvs.length; j++) {
    const height = clamp01(mvs[j].get())
    if (!glide.has(j)) continue
    const to = target[j]
    if (to === undefined || height === clamp01(to)) {
      glide.delete(j)
      continue
    }
    x += j < a ? -(1 - height) * pitch : height * pitch
  }
  return Math.min(Math.max(x, 0), (mvs.length - 1) * pitch)
})
const caretTransform = useTransform(caretX, (x) => `translateX(${x}px)`)
const washClip = useTransform(openMv, (o) => `inset(0 ${(1 - clamp01(o)) * 50}% round ${geometry.value.radius}px)`)
const checkTransform = useTransform(
  checkMv,
  (c) => `translateY(${(1 - c) * CHECK_RISE}px) scale(${0.85 + 0.15 * Math.max(c, 0)})`,
)
const checkOpacity = useTransform(checkMv, clamp01)

const commit = (next) => {
  const prev = cur
  setSlots(next)
  const code = next.join('')
  emit('change', code)
  if (!isFull(prev) && isFull(next)) emit('complete', code)
}

const insert = (raw, from = active.value) => {
  const digits = digitsOf(raw)
  if (!digits) return
  const next = [...cur]
  const crossed = []
  const step = reduce.value ? 0 : CASCADE_MS
  let i = from
  for (const char of digits) {
    if (i >= props.length) break
    next[i] = char
    land(i, (i - from) * step)
    crossed.push(i)
    i += 1
  }
  if (!crossed.length) return
  commit(next)
  moveActive(Math.min(i, props.length - 1), crossed)
}

const clearSlot = (i, stepBack = false) => {
  if (!cur[i]) {
    if (stepBack) jumpActive(i)
    return
  }
  const next = [...cur]
  next[i] = ''
  drive(i, 0)
  commit(next)
  if (stepBack) moveActive(i, [i])
}

const locked = () => props.status === 'success' || props.status === 'pending'
const busy = () => props.disabled || draining || locked()

const KEY_MOVES = {
  ArrowLeft: (a) => Math.max(a - 1, 0),
  ArrowRight: (a, n) => Math.min(a + 1, n - 1),
  Home: () => 0,
  End: (a, n) => n - 1,
}

function onKeyDown(event) {
  if (busy() || event.metaKey || event.ctrlKey || event.altKey) return
  const { key } = event
  if (/^[0-9]$/.test(key)) {
    event.preventDefault()
    insert(key)
  } else if (key === 'Backspace') {
    event.preventDefault()
    if (cur[active.value]) clearSlot(active.value)
    else if (active.value > 0) clearSlot(active.value - 1, true)
  } else if (key === 'Delete') {
    event.preventDefault()
    clearSlot(active.value)
  } else if (KEY_MOVES[key]) {
    event.preventDefault()
    jumpActive(KEY_MOVES[key](active.value, props.length))
  }
}

function onPaste(event) {
  if (busy()) return
  event.preventDefault()
  insert(event.clipboardData?.getData('text') ?? '')
}

function onInput(event) {
  const digits = digitsOf(event.target.value)
  event.target.value = ''
  if (busy() || !digits) return
  insert(digits, digits.length === 1 ? active.value : 0)
}

function onRowMouseDown(event) {
  if (props.disabled) return
  event.preventDefault()
  const row = rowRef.value
  if (row && geometry.value.pitch && !draining && !locked()) {
    const rect = row.getBoundingClientRect()
    const zoom = rect.width / (row.offsetWidth || rect.width) || 1
    const i = Math.floor((event.clientX - rect.left) / zoom / geometry.value.pitch)
    jumpActive(Math.max(0, Math.min(i, firstEmptyOf(cur))))
  }
  inputRef.value?.focus()
}

function syncSuccess(status) {
  if (status === 'success') {
    veiled.value = true
    if (reduce.value) {
      openMv.jump(1)
      drops.forEach((d) => d.jump(1))
      checkMv.jump(1)
      return
    }
    animate(openMv, 1, { duration: WASH_IN, ease: EASE_OUT })
    drops.forEach((d, k) =>
      animate(d, 1, { type: 'spring', duration: 0.3, bounce: 0, delay: SINK_DELAY + k * SINK_STEP }),
    )
    animate(checkMv, 1, { type: 'spring', duration: 0.35, bounce: BOUNCE, delay: CHECK_DELAY })
    return
  }
  if (prevStatus !== 'success') return
  if (reduce.value) {
    openMv.jump(0)
    checkMv.jump(0)
    drops.forEach((d) => d.jump(0))
    veiled.value = false
    return
  }
  animate(checkMv, 0, { duration: 0.15, ease: EASE_OUT })
  animate(openMv, 0, { duration: WASH_OUT, ease: EASE_OUT, delay: 0.06 }).then(() => {
    if (openMv.get() === 0) veiled.value = false
  })
  drops.forEach((d) => animate(d, 0, { type: 'spring', duration: 0.3, bounce: 0, delay: 0.1 }))
}

function syncError(status) {
  if (status !== 'error') return
  const filled = cur.map((char, i) => (char ? i : -1)).filter((i) => i >= 0)
  if (!filled.length) return
  filled.reverse()
  draining = true
  const step = reduce.value ? 0 : CASCADE_MS
  filled.forEach((i, k) => drive(i, 0, k * step))
  moveActive(
    0,
    cur.map((_, j) => j),
  )
  clearTimeout(drainTimer)
  drainTimer = setTimeout(
    () => {
      draining = false
      commit(Array.from({ length: props.length }, () => ''))
    },
    reduce.value ? 300 : (filled.length - 1) * step + SETTLE * 1000,
  )
}

watch(
  () => props.status,
  (status) => {
    syncSuccess(status)
    syncError(status)
    prevStatus = status
  },
  { immediate: true },
)

function measure() {
  const [first, second] = rowRef.value?.querySelectorAll('[data-slot]') ?? []
  if (!first) return
  geometry.value = {
    pitch: second ? second.offsetLeft - first.offsetLeft : first.offsetWidth,
    width: first.offsetWidth,
    height: first.offsetHeight,
    radius: parseFloat(getComputedStyle(first).borderTopLeftRadius) || 0,
  }
  pitchMv.set(geometry.value.pitch)
}

onMounted(() => {
  measure()
  resizeObserver = new ResizeObserver(measure)
  resizeObserver.observe(rowRef.value)
  if (props.autoFocus) inputRef.value?.focus()
})

onUnmounted(() => {
  clearTimeout(drainTimer)
  resizeObserver?.disconnect()
})

const showCaret = computed(
  () =>
    focused.value &&
    !props.disabled &&
    !veiled.value &&
    !locked() &&
    (props.status === 'error' || !slots.value[active.value]),
)
const filledCount = computed(() => slots.value.filter(Boolean).length)
</script>

<template>
  <div class="relative w-fit max-w-full">
    <div
      ref="rowRef"
      class="group/row relative flex cursor-text touch-manipulation gap-2 transition-opacity duration-200 data-[disabled]:cursor-not-allowed data-[disabled]:opacity-50"
      :data-status="status"
      :data-disabled="disabled ? '' : undefined"
      @mousedown="onRowMouseDown"
    >
      <input
        ref="inputRef"
        class="absolute inset-0 z-[4] m-0 cursor-[inherit] appearance-none border-0 bg-transparent p-0 text-base text-transparent caret-transparent opacity-0 outline-0"
        type="text"
        inputmode="numeric"
        autocomplete="one-time-code"
        pattern="[0-9]*"
        value=""
        :maxlength="length"
        :aria-label="ariaLabel"
        :aria-invalid="status === 'error'"
        :aria-describedby="`${uid}-count`"
        :disabled="disabled"
        :readonly="locked()"
        @keydown="onKeyDown"
        @paste="onPaste"
        @input="onInput"
        @focus="focused = true"
        @blur="focused = false"
      />
      <CodeSlot
        v-for="(char, i) in slots"
        :key="i"
        :mv="mvs[i]"
        :drop="drops[i]"
        :char="char"
        :active="focused && i === active"
        :sink="Math.round(geometry.height * 0.5)"
      />
      <motion.span
        class="pointer-events-none absolute inset-0 z-[1] grid place-items-center rounded-sm bg-success text-surface motion-reduce:opacity-0 motion-reduce:transition-opacity motion-reduce:duration-200 motion-reduce:in-data-[status=success]:opacity-100"
        aria-hidden="true"
        :style="{ clipPath: washClip }"
      >
        <motion.span
          class="grid place-items-center motion-reduce:transform-none!"
          :style="{ transform: checkTransform, opacity: checkOpacity }"
        >
          <PhCheck :size="28" weight="bold" />
        </motion.span>
      </motion.span>
      <motion.span
        class="pointer-events-none absolute top-1/4 z-[3] h-1/2 w-0.5 opacity-0 data-[show]:opacity-100"
        aria-hidden="true"
        :data-show="showCaret ? '' : undefined"
        :style="{ left: `${geometry.width / 2 - 1}px`, transform: caretTransform }"
      >
        <span
          :key="active"
          class="block h-full w-full animate-[code-slots-blink_1s_linear_infinite] bg-ink motion-reduce:animate-none"
        />
      </motion.span>
    </div>
    <span :id="`${uid}-count`" class="sr-only" aria-live="polite">
      {{ status === 'success' ? 'Código aceptado' : `${filledCount} de ${length} dígitos` }}
    </span>
  </div>
</template>

<style>
@keyframes code-slots-blink {
  0%,
  49.9% {
    opacity: 1;
  }
  50%,
  100% {
    opacity: 0;
  }
}
</style>
