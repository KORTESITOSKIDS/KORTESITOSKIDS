<script setup>
// One day of the board: tapping it opens its sheet; the bar repeats the hours for the eye only.
import { PhCaretRight } from '@phosphor-icons/vue'
import { computed } from 'vue'
import { weekdayName } from '@/lib/dateTime'
import { dayHours, dayName, hoursBar } from '@/lib/businessHours'

const props = defineProps({
  day: { type: Object, required: true },
})
const emit = defineEmits(['open'])

const hours = computed(() => dayHours(props.day))
const bar = computed(() => hoursBar(props.day))
</script>

<template>
  <button
    type="button"
    class="grid w-full grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-2 rounded-sm px-2 py-3 text-left hover:bg-bg xl:grid-cols-[7rem_minmax(0,1fr)_11rem] xl:gap-x-4"
    aria-haspopup="dialog"
    :aria-label="`Cambiar el ${weekdayName(day.weekday)}: ${hours}`"
    @click="emit('open')"
  >
    <span class="text-lg font-semibold">{{ dayName(day.weekday) }}</span>
    <span class="flex items-center justify-end gap-1 xl:order-last xl:justify-between" :class="{ 'text-ink-soft': !bar }">
      {{ hours }}
      <PhCaretRight :size="20" class="shrink-0 text-ink-soft" aria-hidden="true" />
    </span>
    <span
      class="relative col-span-2 h-3 rounded-pill border border-border bg-bg xl:col-span-1 xl:h-5 xl:bg-[linear-gradient(to_right,var(--color-border)_1px,transparent_1px)] xl:bg-size-[6.25%_100%]"
      aria-hidden="true"
    >
      <span v-if="bar" class="absolute -inset-y-px rounded-pill bg-primary" :style="bar" />
    </span>
  </button>
</template>
