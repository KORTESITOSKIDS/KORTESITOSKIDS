<script setup>
// Adapted from Dock by Vue Bits (MIT + Commons Clause, © David Haz).
import { useMotionValue, useReducedMotion } from 'motion-v'
import { watch } from 'vue'
import DockItem from '@/components/ui/DockItem.vue'

defineProps({
  items: { type: Array, required: true }, // { to, label, icon }
  current: { type: Number, default: -1 },
  panelHeight: { type: Number, default: 64 },
  baseItemSize: { type: Number, default: 48 },
  magnification: { type: Number, default: 62 },
  distance: { type: Number, default: 120 },
  ariaLabel: { type: String, default: 'Navegación del panel' },
})

const mouseX = useMotionValue(Infinity)
const reducedMotion = useReducedMotion()

function onMouseMove(event) {
  if (!reducedMotion.value) mouseX.set(event.clientX)
}

watch(reducedMotion, (reduced) => {
  if (reduced) mouseX.set(Infinity)
})
</script>

<template>
  <nav
    :aria-label="ariaLabel"
    class="glass-dock pointer-events-auto relative flex items-end rounded-pill border border-surface/90 px-2.5 pb-2"
    :style="{ height: `${panelHeight}px` }"
    @mousemove="onMouseMove"
    @mouseleave="mouseX.set(Infinity)"
  >
    <span class="pointer-events-none absolute inset-0 rounded-pill bg-linear-to-b from-surface/35 to-transparent to-45%" aria-hidden="true" />
    <ul class="relative flex items-end gap-1.5">
      <DockItem
        v-for="(item, index) in items"
        :key="item.to ?? item.label"
        :item="item"
        :active="index === current"
        :mouse-x="mouseX"
        :base-size="baseItemSize"
        :magnification="magnification"
        :distance="distance"
        :reduced-motion="Boolean(reducedMotion)"
      />
    </ul>
  </nav>
</template>

<style scoped>
/* Desktop liquid glass: lower white opacity so blur reads clearly over light panel surfaces. */
.glass-dock {
  background: var(--color-surface);
  box-shadow:
    0 4px 16px color-mix(in srgb, var(--color-ink) 10%, transparent),
    0 14px 36px color-mix(in srgb, var(--color-primary) 14%, transparent),
    inset 0 1px 1px var(--color-surface),
    inset 0 -1px 1px color-mix(in srgb, var(--color-ink) 5%, transparent);
}

@supports (backdrop-filter: blur(1px)) or (-webkit-backdrop-filter: blur(1px)) {
  .glass-dock {
    background: color-mix(in srgb, var(--color-surface) 42%, transparent);
    -webkit-backdrop-filter: blur(20px) saturate(200%);
    backdrop-filter: blur(20px) saturate(200%);
  }
}

@media (prefers-reduced-transparency: reduce) {
  .glass-dock {
    background: var(--color-surface);
    -webkit-backdrop-filter: none;
    backdrop-filter: none;
  }
}
</style>
