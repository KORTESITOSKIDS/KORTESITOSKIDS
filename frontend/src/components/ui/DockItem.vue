<script setup>
// Adapted from Dock by Vue Bits (MIT + Commons Clause, © David Haz).
import { motion, useSpring, useTransform } from 'motion-v'
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'

const props = defineProps({
  item: { type: Object, required: true }, // { to, label, icon }
  active: { type: Boolean, default: false },
  mouseX: { type: Object, required: true },
  baseSize: { type: Number, default: 48 },
  magnification: { type: Number, default: 62 },
  distance: { type: Number, default: 120 },
  reducedMotion: { type: Boolean, default: false },
})

const itemRef = ref(null)
const hovered = ref(false)
const focused = ref(false)

const mouseDistance = useTransform(props.mouseX, (val) => {
  if (props.reducedMotion || !Number.isFinite(val)) return Infinity
  const el = itemRef.value
  if (!el) return Infinity
  const rect = el.getBoundingClientRect()
  return val - rect.left - rect.width / 2
})

const targetSize = useTransform(
  mouseDistance,
  [-props.distance, 0, props.distance],
  [props.baseSize, props.magnification, props.baseSize],
)

const springSize = useSpring(targetSize, { mass: 0.1, stiffness: 150, damping: 12 })
const sizePx = useTransform(springSize, (value) => `${value}px`)
const showLabel = computed(() => hovered.value || focused.value)
</script>

<template>
  <li
    ref="itemRef"
    class="relative flex items-end"
    @mouseenter="hovered = true"
    @mouseleave="hovered = false"
  >
    <span
      v-if="showLabel"
      role="tooltip"
      class="pointer-events-none absolute bottom-full left-1/2 mb-2.5 -translate-x-1/2 rounded-sm bg-ink px-2.5 py-1 text-xs font-medium whitespace-nowrap text-surface shadow-[0_2px_8px_color-mix(in_srgb,var(--color-ink)_16%,transparent)]"
    >
      {{ item.label }}
    </span>

    <motion.div
      :style="reducedMotion ? { width: `${baseSize}px`, height: `${baseSize}px` } : { width: sizePx, height: sizePx }"
      class="flex items-center justify-center"
    >
      <RouterLink
        :to="item.to"
        :aria-label="item.label"
        :aria-current="active ? 'page' : undefined"
        class="flex size-full items-center justify-center rounded-full border transition-colors"
        :class="
          active
            ? 'border-primary/25 bg-primary-soft text-primary-hover shadow-[inset_0_1px_0_var(--color-surface)]'
            : 'border-border/80 bg-surface/85 text-ink-soft hover:border-primary/30 hover:text-ink'
        "
        @focus="focused = true"
        @blur="focused = false"
      >
        <component :is="item.icon" :size="24" :weight="active ? 'fill' : 'regular'" aria-hidden="true" />
      </RouterLink>
    </motion.div>
  </li>
</template>
