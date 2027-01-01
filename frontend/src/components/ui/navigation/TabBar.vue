<script setup>
import { onBeforeUnmount, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'

const STRETCH_MS = 180

const props = defineProps({
  items: { type: Array, required: true }, // { label, icon, to? }
  current: { type: Number, default: -1 }, // index of the active tab; -1 when none
})

const emit = defineEmits(['action'])

const stretching = ref(false)
let timer = null

// The pill stretches like a drop while it travels to the new tab.
watch(
  () => props.current,
  (now, before) => {
    if (now < 0 || before < 0) return
    stretching.value = true
    clearTimeout(timer)
    timer = setTimeout(() => (stretching.value = false), STRETCH_MS)
  },
)

onBeforeUnmount(() => clearTimeout(timer))
</script>

<template>
  <nav
    aria-label="Principal"
    class="tab-bar fixed inset-x-3 bottom-[calc(0.75rem+env(safe-area-inset-bottom))] z-30 mx-auto max-w-md rounded-pill border border-surface/85 p-1.5"
  >
    <span class="pointer-events-none absolute inset-0 rounded-pill bg-linear-to-b from-surface/70 to-transparent to-55%" aria-hidden="true" />
    <span
      class="pointer-events-none absolute top-1.5 left-1.5 h-14 rounded-pill bg-primary-soft/80 shadow-[inset_0_1px_0_var(--color-surface)] transition-[translate,scale,opacity] duration-[450ms] ease-sheet motion-reduce:transition-none"
      :class="[current < 0 && 'opacity-0', stretching && 'motion-safe:scale-x-130 motion-safe:scale-y-85']"
      :style="{ width: `calc((100% - 0.75rem) / ${items.length})`, translate: `${Math.max(current, 0) * 100}% 0` }"
      aria-hidden="true"
    />
    <ul class="relative grid" :style="{ gridTemplateColumns: `repeat(${items.length}, minmax(0, 1fr))` }">
      <li v-for="(item, index) in items" :key="item.label">
        <component
          :is="item.to ? RouterLink : 'button'"
          v-bind="item.to
            ? { to: item.to, 'aria-current': index === current ? 'page' : undefined }
            : { type: 'button', 'aria-haspopup': 'dialog', 'aria-expanded': item.expanded }"
          class="flex min-h-14 w-full flex-col items-center justify-center gap-0.5 rounded-pill text-xs whitespace-nowrap text-ink transition-colors focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ink"
          :class="index === current ? 'font-semibold' : 'font-medium'"
          @click="item.to || emit('action')"
        >
          <component :is="item.icon" :size="24" :weight="index === current ? 'fill' : 'regular'" aria-hidden="true" />
          {{ item.label }}
        </component>
      </li>
    </ul>
  </nav>
</template>

<style scoped>
/* Glass where the browser can blur; solid when it can't or the phone asks for less transparency. */
.tab-bar {
  background: var(--color-surface);
  box-shadow:
    0 2px 8px color-mix(in srgb, var(--color-ink) 8%, transparent),
    0 12px 32px color-mix(in srgb, var(--color-primary) 12%, transparent),
    inset 0 1px 1px var(--color-surface);
}

@supports (backdrop-filter: blur(1px)) or (-webkit-backdrop-filter: blur(1px)) {
  .tab-bar {
    background: color-mix(in srgb, var(--color-surface) 92%, transparent);
    -webkit-backdrop-filter: blur(24px) saturate(180%);
    backdrop-filter: blur(24px) saturate(180%);
  }
}

@media (prefers-reduced-transparency: reduce) {
  .tab-bar {
    background: var(--color-surface);
    -webkit-backdrop-filter: none;
    backdrop-filter: none;
  }
}
</style>
