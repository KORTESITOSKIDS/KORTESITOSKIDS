<script setup>
import { PhArrowDownLeft, PhArrowsLeftRight, PhArrowUpRight } from '@phosphor-icons/vue'
import { movementType } from '@/lib/inventory'

const STYLES = {
  entry: { icon: PhArrowDownLeft, tone: 'bg-success-bg text-success' },
  sale: { icon: PhArrowUpRight, tone: 'bg-primary-soft text-primary-hover' },
  internal_use: { icon: PhArrowUpRight, tone: 'bg-sky/15 text-ink' },
  adjustment: { icon: PhArrowsLeftRight, tone: 'bg-yellow/25 text-ink' },
}

defineProps({
  type: { type: String, required: true },
  short: { type: Boolean, default: false }, // "Venta" instead of "Salida · Venta"
})
</script>

<template>
  <span class="inline-flex items-center gap-1.5 rounded-pill px-3 py-1 text-sm font-medium whitespace-nowrap" :class="STYLES[type].tone">
    <component :is="STYLES[type].icon" :size="14" weight="bold" aria-hidden="true" />
    {{ short ? movementType(type).short : movementType(type).label }}
  </span>
</template>
