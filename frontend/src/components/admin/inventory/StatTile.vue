<script setup>
import { PhArrowDown, PhArrowUp, PhEquals } from '@phosphor-icons/vue'

// Background, label color and loading bar color of each tone.
const TONES = {
  soft: ['bg-primary-soft', 'text-primary-hover', 'bg-surface/70'],
  error: ['bg-error-bg', 'text-error', 'bg-surface/70'],
  yellow: ['bg-yellow', 'text-ink', 'bg-surface/70'],
  aqua: ['bg-aqua', 'text-ink', 'bg-surface/70'],
  plain: ['border border-border bg-surface', 'text-ink-soft', 'bg-primary-soft'],
}

defineProps({
  label: { type: String, required: true },
  value: { type: [String, Number], default: null }, // null: still loading
  note: { type: String, default: '' },
  tone: { type: String, default: 'plain' },
  trend: { type: Object, default: null }, // { text, direction: 'up' | 'down' | 'same' | 'none' }
})

const TRENDS = { up: [PhArrowUp, 'text-success'], down: [PhArrowDown, 'text-error'], same: [PhEquals, 'text-ink-soft'], none: [null, 'text-ink-soft'] }
</script>

<template>
  <div class="flex min-w-0 flex-col rounded-md p-4" :class="TONES[tone][0]">
    <dt class="text-sm font-medium" :class="TONES[tone][1]">{{ label }}</dt>
    <dd class="mt-1">
      <span v-if="value === null" class="block h-8 w-24 max-w-full rounded-pill motion-safe:animate-pulse" :class="TONES[tone][2]"><span class="sr-only">Cargando…</span></span>
      <span v-else class="block text-xl font-bold wrap-anywhere sm:text-2xl">{{ value }}</span>
      <span v-if="note" class="mt-1 block text-sm" :class="tone === 'yellow' || tone === 'aqua' ? 'text-ink' : 'text-ink-soft'">{{ note }}</span>
      <span v-if="trend" class="mt-2 inline-flex items-center gap-1 rounded-pill bg-surface px-2 py-0.5 text-sm font-semibold" :class="TRENDS[trend.direction][1]">
        <component :is="TRENDS[trend.direction][0]" v-if="TRENDS[trend.direction][0]" :size="14" weight="bold" aria-hidden="true" />{{ trend.text }}
      </span>
    </dd>
  </div>
</template>
