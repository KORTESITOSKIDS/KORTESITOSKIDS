<script setup>
// The times of the chosen day; only the free ones can be tapped.
import { formatClockTime } from '@/lib/dateTime'

const props = defineProps({
  slots: { type: Array, required: true },
  holding: { type: String, default: null },
})
const emit = defineEmits(['choose'])

function tone(slot) {
  if (slot.state !== 'free') return 'border-border bg-bg text-ink-soft line-through'
  if (slot.startsAt === props.holding) return 'border-primary bg-primary-soft text-ink'
  return 'border-field-border bg-surface text-ink hover:border-primary hover:bg-primary-soft disabled:opacity-60'
}
</script>

<template>
  <div class="grid grid-cols-3 gap-2 sm:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6" role="group" aria-label="Horarios del día" :aria-busy="Boolean(holding)">
    <button
      v-for="slot in slots"
      :key="slot.startsAt"
      type="button"
      class="min-h-12 rounded-sm border font-medium transition-colors"
      :class="tone(slot)"
      :disabled="slot.state !== 'free' || Boolean(holding)"
      @click="emit('choose', slot)"
    >
      {{ formatClockTime(slot.startsAt) }}<span v-if="slot.state !== 'free'" class="sr-only">, no disponible</span>
    </button>
  </div>
</template>
