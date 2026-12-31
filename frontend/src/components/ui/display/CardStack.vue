<script setup>
// Adapted from Stack by Vue Bits (MIT + Commons Clause, © David Haz).
// A fan of cards: drag the top one away or use the arrows to see the next. Each card comes from the slot.
import { PhArrowLeft, PhArrowRight } from '@phosphor-icons/vue'
import { useReducedMotion } from 'motion-v'
import { computed, ref } from 'vue'
import { useCardStack } from '@/composables/useCardStack'

const props = defineProps({
  items: { type: Array, required: true },
  itemKey: { type: Function, default: (item, index) => index },
  itemLabel: { type: String, default: 'Tarjeta' }, // «Reseña» → «Reseña 2 de 5»
  label: { type: String, default: 'Tarjetas' },
  visible: { type: Number, default: 4 },
  spread: { type: Number, default: 0.5 },
  depth: { type: Number, default: 0.5 },
  tilt: { type: Number, default: 30 },
  threshold: { type: Number, default: 90 },
  speed: { type: Number, default: 1 },
  stackClass: { type: String, default: 'h-72' }, // the cards are absolutely placed: the stack needs a height
})

const root = ref(null)
const reducedMotion = useReducedMotion()
const count = computed(() => props.items.length)

const { order, dragging, bindElement, onDown, next, previous } = useCardStack({
  count,
  root,
  settings: () => ({
    visible: Math.min(Math.max(Math.round(props.visible), 1), Math.max(count.value, 1)),
    spread: Math.min(Math.max(props.spread, 0), 2),
    depth: Math.min(Math.max(props.depth, 0), 1),
    tilt: Math.min(Math.max(props.tilt, 0), 89),
    threshold: Math.max(props.threshold, 0),
    speed: Math.min(Math.max(props.speed, 0.2), 4),
    reduceMotion: Boolean(reducedMotion.value),
  }),
})

const top = computed(() => order.value[0] ?? 0)
const status = computed(() => `${props.itemLabel} ${top.value + 1} de ${count.value}`)

</script>

<template>
  <div class="space-y-5" role="region" aria-roledescription="carrusel" :aria-label="label">
    <div ref="root" class="relative" :class="stackClass">
      <div
        v-for="(item, index) in items"
        :key="itemKey(item, index)"
        :ref="(element) => bindElement(index, 'card', element)"
        class="absolute inset-0 touch-pan-y select-none [-webkit-tap-highlight-color:transparent]"
        :class="order[0] === index ? (dragging ? 'cursor-grabbing' : 'cursor-grab') : ''"
        :inert="order[0] !== index ? '' : undefined"
        :aria-hidden="order[0] === index ? undefined : true"
        role="group"
        aria-roledescription="tarjeta"
        :aria-label="`${itemLabel} ${index + 1} de ${count}`"
        @pointerdown="(event) => onDown(event, index)"
        @dragstart.prevent
      >
        <div :ref="(element) => bindElement(index, 'face', element)" class="absolute inset-0 overflow-hidden rounded-lg shadow-lg">
          <slot :item="item" :index="index" :top="order[0] === index" />
          <div :ref="(element) => bindElement(index, 'shade', element)" class="pointer-events-none absolute inset-0 rounded-lg bg-primary opacity-0" />
        </div>
      </div>
    </div>

    <div v-if="count > 1" class="flex items-center justify-center gap-4">
      <button type="button" class="grid size-12 place-items-center rounded-full border border-border bg-surface text-ink transition-colors hover:bg-sand" :aria-label="`${itemLabel} anterior`" @click="previous">
        <PhArrowLeft :size="20" aria-hidden="true" />
      </button>
      <p class="min-w-14 text-center text-sm font-medium text-ink-soft" aria-live="polite">
        <span aria-hidden="true">{{ top + 1 }} / {{ count }}</span>
        <span class="sr-only">{{ status }}</span>
      </p>
      <button type="button" class="grid size-12 place-items-center rounded-full border border-border bg-surface text-ink transition-colors hover:bg-sand" :aria-label="`${itemLabel} siguiente`" @click="next()">
        <PhArrowRight :size="20" aria-hidden="true" />
      </button>
    </div>
  </div>
</template>
