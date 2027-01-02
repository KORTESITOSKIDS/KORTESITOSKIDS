<script setup>
// The days left in the week; a day without times looks off and still opens, to say why.
import { dayLabel, dayOfMonth, formatDateLong } from '@/lib/dateTime'

defineProps({
  days: { type: Array, required: true },
  selected: { type: String, default: null },
})
const emit = defineEmits(['pick'])
</script>

<template>
  <div class="no-scrollbar -mx-4 flex gap-2 overflow-x-auto px-4 lg:mx-0 lg:flex-wrap lg:px-0" role="group" aria-label="Elige el día">
    <button
      v-for="day in days"
      :key="day.date"
      type="button"
      class="flex min-h-16 min-w-16 shrink-0 flex-col items-center justify-center rounded-md border px-2 font-medium capitalize transition-colors"
      :class="[
        selected === day.date ? 'border-primary bg-primary-soft text-ink' : 'hover:border-primary',
        selected !== day.date && (day.reason ? 'border-dashed border-field-border text-ink-soft' : 'border-border bg-surface text-ink'),
      ]"
      :aria-pressed="selected === day.date"
      :aria-label="day.reason ? `${formatDateLong(day.date)}: ${day.note}` : formatDateLong(day.date)"
      @click="emit('pick', day)"
    >
      <span class="text-sm">{{ dayLabel(day.date) }}</span>
      <span class="text-lg font-bold" :class="{ 'line-through': day.reason }">{{ dayOfMonth(day.date) }}</span>
    </button>
  </div>
</template>
