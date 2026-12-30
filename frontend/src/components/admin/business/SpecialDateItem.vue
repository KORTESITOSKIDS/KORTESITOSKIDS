<script setup>
// One upcoming special date as a calendar page; tapping it opens its sheet.
import { computed } from 'vue'
import { dayOfMonth, formatDateLong, formatMonthName, formatWeekdayLong } from '@/lib/dateTime'
import { dayHours } from '@/lib/businessHours'

const props = defineProps({
  day: { type: Object, required: true },
})
const emit = defineEmits(['open'])

const hours = computed(() => dayHours(props.day))
</script>

<template>
  <button
    type="button"
    class="flex h-full w-full flex-col overflow-hidden rounded-md border border-border bg-surface text-left hover:border-primary"
    aria-haspopup="dialog"
    :aria-label="`Cambiar el día especial del ${formatDateLong(day.date)}: ${day.reason}, ${hours}`"
    @click="emit('open')"
  >
    <span class="block w-full bg-primary px-3 py-1 text-sm font-semibold text-white">{{ formatMonthName(day.date) }}</span>
    <span class="flex w-full flex-col gap-0.5 px-3 pt-2.5 pb-3">
      <span class="text-3xl leading-none font-bold tabular-nums">{{ dayOfMonth(day.date) }}</span>
      <span class="text-sm text-ink-soft">{{ formatWeekdayLong(day.date) }}</span>
      <span class="mt-1.5 font-semibold wrap-break-word">{{ day.reason }}</span>
      <span
        v-if="!day.opens_at"
        class="mt-1 self-start rounded-pill bg-primary-soft px-2.5 py-0.5 text-sm font-medium text-primary-hover"
      >
        Cerrado
      </span>
      <span v-else class="mt-1 text-sm font-medium">{{ hours }}</span>
    </span>
  </button>
</template>
