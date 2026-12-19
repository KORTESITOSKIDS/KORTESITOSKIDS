<script setup>
const TONES = {
  soft: ['bg-primary-soft', 'text-primary-hover'],
  error: ['bg-error-bg', 'text-error'],
  yellow: ['bg-yellow', 'text-ink'],
  aqua: ['bg-aqua', 'text-ink'],
  plain: ['border border-border bg-surface', 'text-ink-soft'],
}

defineProps({
  label: { type: String, required: true },
  value: { type: [String, Number], default: null }, // null: still loading
  note: { type: String, default: '' },
  tone: { type: String, default: 'plain' },
})
</script>

<template>
  <div class="flex min-w-0 flex-col rounded-md p-4" :class="TONES[tone][0]">
    <dt class="text-sm font-medium" :class="TONES[tone][1]">{{ label }}</dt>
    <dd class="mt-1">
      <span v-if="value === null" class="block h-8 w-24 max-w-full rounded-pill bg-surface/70 motion-safe:animate-pulse"><span class="sr-only">Cargando…</span></span>
      <span v-else class="block text-xl font-bold wrap-anywhere sm:text-2xl">{{ value }}</span>
      <span v-if="note" class="mt-1 block text-sm" :class="tone === 'yellow' || tone === 'aqua' ? 'text-ink' : 'text-ink-soft'">{{ note }}</span>
    </dd>
  </div>
</template>
