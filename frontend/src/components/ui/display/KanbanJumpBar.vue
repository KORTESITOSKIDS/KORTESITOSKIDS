<script setup>
import { PhCaretLeft, PhCaretRight } from '@phosphor-icons/vue'
import { nextTick, onBeforeUnmount, ref, watch } from 'vue'

const props = defineProps({
  columns: { type: Array, required: true },
  scroller: { type: Object, default: null },
  reduceMotion: Boolean,
  itemLabels: { type: Array, required: true },
})

const strip = ref(null)
const inView = ref(new Set())
const atStart = ref(true)
const atEnd = ref(true)
const arrow = 'grid size-12 shrink-0 place-items-center rounded-pill border border-border bg-surface text-primary-hover transition-colors hover:bg-primary-soft disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:bg-surface'
let frame = 0
let resizeObserver

const behavior = () => (props.reduceMotion ? 'auto' : 'smooth')
const columnElement = (key) => props.scroller?.querySelector(`[data-column-key="${CSS.escape(key)}"]`)

function revealChip(key) {
  const chip = strip.value?.querySelector(`[data-chip-key="${CSS.escape(key)}"]`)
  if (!chip) return
  const { scrollLeft, clientWidth } = strip.value
  if (chip.offsetLeft < scrollLeft || chip.offsetLeft + chip.offsetWidth > scrollLeft + clientWidth) {
    strip.value.scrollTo({ left: chip.offsetLeft, behavior: behavior() })
  }
}

// A column counts as in view when most of it is visible.
function update() {
  frame = 0
  const root = props.scroller
  if (!root) return
  const left = root.scrollLeft
  const right = left + root.clientWidth
  const visible = new Set()
  for (const element of root.querySelectorAll('[data-column-key]')) {
    const shown = Math.min(right, element.offsetLeft + element.offsetWidth) - Math.max(left, element.offsetLeft)
    if (shown >= element.offsetWidth * 0.6) visible.add(element.dataset.columnKey)
  }
  atStart.value = left <= 1
  atEnd.value = right >= root.scrollWidth - 1
  const first = props.columns.find((column) => visible.has(column.key))
  const changed = first && !inView.value.has(first.key)
  inView.value = visible
  if (changed) revealChip(first.key)
}

function schedule() {
  if (!frame) frame = requestAnimationFrame(update)
}

function goTo(key) {
  const element = columnElement(key)
  if (!element) return
  props.scroller.scrollTo({ left: element.offsetLeft, behavior: behavior() })
  element.focus({ preventScroll: true })
}

function step(direction) {
  const root = props.scroller
  const element = root?.querySelector('[data-column-key]')
  if (!element) return
  const gap = Number.parseFloat(getComputedStyle(root).columnGap) || 0
  root.scrollBy({ left: direction * (element.offsetWidth + gap), behavior: behavior() })
}

function detach(root) {
  root?.removeEventListener('scroll', schedule)
  resizeObserver?.disconnect()
}

watch(() => props.scroller, (root, previous) => {
  detach(previous)
  if (!root) return
  root.addEventListener('scroll', schedule, { passive: true })
  resizeObserver = new ResizeObserver(schedule)
  resizeObserver.observe(root)
  schedule()
}, { immediate: true })

watch(() => props.columns.map((column) => column.key).join(), async () => {
  await nextTick()
  schedule()
})

onBeforeUnmount(() => {
  detach(props.scroller)
  cancelAnimationFrame(frame)
})
</script>

<template>
  <div class="flex shrink-0 items-center gap-3">
    <span class="text-sm font-medium whitespace-nowrap text-ink-soft" aria-hidden="true">Ir a</span>
    <nav ref="strip" aria-label="Ir a una categoría" class="jump-strip relative flex min-w-0 flex-1 gap-2 overflow-x-auto" data-lenis-prevent-horizontal>
      <button
        v-for="column in columns"
        :key="column.key"
        type="button"
        :data-chip-key="column.key"
        class="inline-flex min-h-12 max-w-64 shrink-0 items-center gap-1.5 rounded-pill border px-4 font-medium transition-colors focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-ink"
        :class="inView.has(column.key) ? 'border-primary-soft bg-primary-soft text-primary-hover' : 'border-border bg-surface text-ink hover:bg-primary-soft'"
        :title="column.name"
        @click="goTo(column.key)"
      >
        <span class="truncate">{{ column.name }}</span>
        <span v-if="column.count != null" class="font-semibold" :class="inView.has(column.key) ? 'text-primary-hover' : 'text-ink-soft'">
          {{ column.count }}<span class="sr-only"> {{ itemLabels[column.count === 1 ? 0 : 1] }}</span>
        </span>
      </button>
    </nav>
    <button type="button" :class="arrow" aria-label="Categorías anteriores" :disabled="atStart" @click="step(-1)">
      <PhCaretLeft :size="20" aria-hidden="true" />
    </button>
    <button type="button" :class="arrow" aria-label="Categorías siguientes" :disabled="atEnd" @click="step(1)">
      <PhCaretRight :size="20" aria-hidden="true" />
    </button>
  </div>
</template>

<style scoped>
.jump-strip {
  scrollbar-width: none;
}

.jump-strip::-webkit-scrollbar {
  display: none;
}
</style>
