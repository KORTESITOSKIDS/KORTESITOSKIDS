<script setup>
// One day of the shift calendar: its hour lines, its closed hours and its shifts; the admin taps the day or a shift to change it.
import { PhWarningCircle } from '@phosphor-icons/vue'
import { computed } from 'vue'
import { weekdayName } from '@/lib/dateTime'
import { dayName } from '@/lib/businessHours'
import { dayShiftsLabel } from '@/lib/workerShifts'

const OUTSIDE = 'Fuera del horario del local'

const props = defineProps({
  day: { type: Object, required: true }, // a toShiftWeek day with its calendarDay
  hours: { type: Number, required: true },
  editable: Boolean,
  header: Boolean,
  picked: { type: Object, default: null }, // { weekday, index }
})
const emit = defineEmits(['day', 'shift'])

const name = computed(() => weekdayName(props.day.weekday))
const isPicked = computed(() => props.editable && props.picked?.weekday === props.day.weekday)
const summary = computed(() => `${dayShiftsLabel(props.day)}${props.day.outside ? `. ${OUTSIDE}` : ''}`)

function blockClass(block) {
  const on = isPicked.value && props.picked.index === block.index
  if (block.outside) return on ? 'border-error bg-error text-white' : 'border-error bg-error-bg text-error'
  return on ? 'border-primary bg-primary text-white' : 'border-primary bg-primary-soft text-ink'
}

// Short shifts get smaller text, and a 30-minute one only its start, so the time is never cut.
const tiny = (block) => block.minutes <= 30
const compact = (block) => block.minutes <= 60
// The note needs room: narrow week columns from 3 hours, a single day from 1 h 30; shorter shifts show only the icon, in the corner.
const roomy = (block) => block.minutes >= (props.header ? 180 : 90)
const sizeClass = (block) => (tiny(block) ? 'justify-center py-0 text-xs leading-none' : compact(block) ? 'py-1 text-xs leading-tight' : 'py-1.5 text-sm')

// A little air between shifts that follow each other.
const blockStyle = ({ style }) => ({ top: `calc(${style.top} + 2px)`, height: `calc(${style.height} - 4px)` })
</script>

<template>
  <div class="relative min-w-0" :class="{ 'bg-bg': isPicked }">
    <span v-if="!editable" class="sr-only">{{ dayName(day.weekday) }}: {{ summary }}</span>
    <component
      :is="editable ? 'button' : 'div'"
      :type="editable ? 'button' : undefined"
      class="flex w-full flex-col text-left focus-visible:-outline-offset-3"
      :class="{ 'hover:bg-bg': editable }"
      :aria-label="editable ? `Cambiar el ${name}: ${summary}` : undefined"
      :aria-pressed="editable ? isPicked : undefined"
      :aria-hidden="editable ? undefined : 'true'"
      @click="editable && emit('day')"
    >
      <span
        v-if="header"
        class="flex h-11 items-center border-b border-border px-2 text-sm font-semibold"
        :class="{ 'bg-primary-soft text-primary-hover': isPicked }"
      >
        {{ dayName(day.weekday) }}
      </span>
      <span
        class="relative block h-[calc(var(--hours)*2.5rem)] w-full bg-[linear-gradient(to_bottom,var(--color-border)_1px,transparent_1px)] bg-size-[100%_2.5rem] lg:h-[calc(var(--hours)*3rem)] lg:bg-size-[100%_3rem]"
        :style="{ '--hours': hours }"
      >
        <span
          v-for="zone in day.closed"
          :key="zone.key"
          class="absolute inset-x-0 flex items-center justify-center bg-[repeating-linear-gradient(135deg,var(--color-bg)_0_6px,var(--color-border)_6px_12px)]"
          :style="zone.style"
        >
          <span class="rounded-pill bg-surface px-2 text-xs text-ink-soft">{{ zone.label }}</span>
        </span>
        <span v-if="day.free" class="absolute inset-x-0 top-3 text-center text-sm text-ink-soft">Libre</span>
      </span>
    </component>

    <div class="pointer-events-none absolute inset-x-0 bottom-0" :class="header ? 'top-11' : 'top-0'" :aria-hidden="editable ? undefined : 'true'">
      <component
        :is="editable ? 'button' : 'div'"
        v-for="block in day.blocks"
        :key="block.key"
        :type="editable ? 'button' : undefined"
        class="pointer-events-auto absolute inset-x-0.5 flex flex-col items-start overflow-hidden rounded-sm border-[1.5px] px-1.5 text-left focus-visible:-outline-offset-3"
        :class="[blockClass(block), sizeClass(block)]"
        :style="blockStyle(block)"
        :aria-label="editable ? `Cambiar el ${name}, franja ${block.index + 1}: ${block.range}${block.outside ? `. ${OUTSIDE}` : ''}` : undefined"
        :aria-pressed="editable ? isPicked && picked.index === block.index : undefined"
        @click="editable && emit('shift', block.index)"
      >
        <span class="flex gap-x-1" :class="header ? 'flex-col' : 'flex-wrap'">
          <span class="font-semibold">{{ block.from }}</span>
          <span v-if="!tiny(block)">a {{ block.to }}</span>
        </span>
        <PhWarningCircle
          v-if="block.outside && !roomy(block)"
          :size="12"
          weight="fill"
          class="absolute right-0.5"
          :class="tiny(block) ? 'top-1/2 -translate-y-1/2' : 'top-0.5'"
          aria-hidden="true"
        />
        <span v-if="block.outside && roomy(block)" class="mt-1 flex items-start gap-1 text-xs leading-tight font-medium">
          <PhWarningCircle :size="16" weight="fill" class="shrink-0" aria-hidden="true" />
          {{ OUTSIDE }}
        </span>
      </component>
    </div>
  </div>
</template>
