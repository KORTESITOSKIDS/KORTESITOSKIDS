<script setup>
// Adapted from Dock by Vue Bits (MIT + Commons Clause, © David Haz).
import { useMotionValue, useReducedMotion } from 'motion-v'
import DockItem from '@/components/ui/DockItem.vue'

defineProps({
  items: { type: Array, required: true }, // { to, label, icon }
  current: { type: Number, default: -1 },
  panelHeight: { type: Number, default: 68 },
  baseItemSize: { type: Number, default: 48 },
  magnification: { type: Number, default: 62 },
  distance: { type: Number, default: 120 },
  ariaLabel: { type: String, default: 'Navegación del panel' },
})

const mouseX = useMotionValue(Infinity)
const reducedMotion = useReducedMotion()
</script>

<template>
  <nav
    :aria-label="ariaLabel"
    class="dock-glass pointer-events-auto flex items-end rounded-pill border border-surface/85 px-3 pb-2.5"
    :style="{ height: `${panelHeight}px` }"
    @mousemove="(event) => !reducedMotion && mouseX.set(event.clientX)"
    @mouseleave="mouseX.set(Infinity)"
  >
    <ul class="flex items-end gap-2.5">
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
/* Glass matching TabBar: solid fallback when blur is unsupported or reduced transparency is active. */
.dock-glass {
  background: var(--color-surface);
  box-shadow:
    0 2px 8px color-mix(in srgb, var(--color-ink) 8%, transparent),
    0 12px 32px color-mix(in srgb, var(--color-primary) 12%, transparent),
    inset 0 1px 1px var(--color-surface);
}

@supports (backdrop-filter: blur(1px)) or (-webkit-backdrop-filter: blur(1px)) {
  .dock-glass {
    background: color-mix(in srgb, var(--color-surface) 72%, transparent);
    -webkit-backdrop-filter: blur(24px) saturate(180%);
    backdrop-filter: blur(24px) saturate(180%);
  }
}

@media (prefers-reduced-transparency: reduce) {
  .dock-glass {
    background: var(--color-surface);
    -webkit-backdrop-filter: none;
    backdrop-filter: none;
  }
}
</style>
