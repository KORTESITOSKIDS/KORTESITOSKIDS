<script setup>
// The days of the week as buttons, to see one day of the shift calendar on a phone.
import { PhWarningCircle } from '@phosphor-icons/vue'
import { dayName } from '@/lib/businessHours'
import { weekdayShort } from '@/lib/dateTime'
import { dayShiftsLabel } from '@/lib/workerShifts'

defineProps({
  week: { type: Array, required: true },
  label: { type: String, required: true },
})
const shown = defineModel({ type: Number, required: true })

const summary = (day) => `${dayName(day.weekday)}: ${dayShiftsLabel(day)}${day.outside ? '. Fuera del horario del local' : ''}`
</script>

<template>
  <div role="group" :aria-label="label" class="grid grid-cols-7 gap-1">
    <button
      v-for="day in week"
      :key="day.weekday"
      type="button"
      class="flex h-14 min-w-0 flex-col items-center justify-center gap-1 rounded-sm text-sm transition-colors"
      :class="day.weekday === shown ? 'bg-primary font-semibold text-white' : 'border border-border bg-surface font-medium text-ink hover:bg-bg'"
      :aria-label="summary(day)"
      :aria-pressed="day.weekday === shown"
      @click="shown = day.weekday"
    >
      <span aria-hidden="true">{{ weekdayShort(day.weekday) }}</span>
      <PhWarningCircle v-if="day.outside" :size="14" weight="fill" :class="day.weekday === shown ? 'text-white' : 'text-error'" aria-hidden="true" />
      <span v-else-if="day.shifts.length" class="size-1.5 rounded-pill" :class="day.weekday === shown ? 'bg-white' : 'bg-primary'" aria-hidden="true" />
      <span v-else class="h-1.5" aria-hidden="true" />
    </button>
  </div>
</template>
