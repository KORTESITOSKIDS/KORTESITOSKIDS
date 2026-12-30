<script setup>
import { PhCaretLeft, PhCaretRight } from '@phosphor-icons/vue'
import { computed } from 'vue'
import { currentMonth, formatMonth, shiftMonth } from '@/lib/dateTime'

// "2026-12"; months after the current one are not offered.
const month = defineModel({ type: String, required: true })
defineProps({ label: { type: String, default: 'Mes' } })
const isCurrent = computed(() => month.value >= currentMonth())
</script>

<template>
  <nav class="flex items-center gap-1 rounded-pill border border-border bg-surface px-1" :aria-label="label">
    <button type="button" class="grid size-12 place-items-center rounded-full text-primary-hover hover:bg-primary-soft" aria-label="Mes anterior" @click="month = shiftMonth(month, -1)">
      <PhCaretLeft :size="18" weight="bold" aria-hidden="true" />
    </button>
    <p class="min-w-40 text-center font-medium first-letter:uppercase" aria-live="polite">{{ formatMonth(month) }}</p>
    <button type="button" class="grid size-12 place-items-center rounded-full text-primary-hover hover:bg-primary-soft disabled:opacity-40" :disabled="isCurrent" aria-label="Mes siguiente" @click="month = shiftMonth(month, 1)">
      <PhCaretRight :size="18" weight="bold" aria-hidden="true" />
    </button>
  </nav>
</template>
