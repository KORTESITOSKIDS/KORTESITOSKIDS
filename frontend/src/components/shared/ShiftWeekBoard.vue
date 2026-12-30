<script setup>
// A worker's week as a calendar: on a computer the seven days side by side, on a phone one day at a time.
import { computed, ref } from 'vue'
import { weekdayName } from '@/lib/dateTime'
import { dayHours, dayName } from '@/lib/businessHours'
import { calendarDay, calendarHours, calendarMarks, calendarRange } from '@/lib/workerShifts'
import AppButton from '@/components/ui/controls/AppButton.vue'
import ShiftDayColumn from '@/components/shared/ShiftDayColumn.vue'
import ShiftDayPicker from '@/components/shared/ShiftDayPicker.vue'

const props = defineProps({
  week: { type: Array, required: true },
  businessWeek: { type: Array, required: true },
  label: { type: String, required: true },
  editable: Boolean,
  picked: { type: Object, default: null }, // { weekday, index }
})
const emit = defineEmits(['day', 'shift'])

const range = computed(() => calendarRange(props.week, props.businessWeek))
const hours = computed(() => calendarHours(range.value))
const marks = computed(() => calendarMarks(range.value))
const days = computed(() =>
  props.week.map((day) => ({
    ...day,
    ...calendarDay(day, props.businessWeek.find((entry) => entry.weekday === day.weekday), range.value),
  })),
)

// On a phone it opens on the first day with shifts.
const shown = ref(props.week.find((day) => day.shifts.length)?.weekday ?? 1)
const shownDay = computed(() => days.value.find((day) => day.weekday === shown.value))
const shownHours = computed(() => {
  const business = props.businessWeek.find((entry) => entry.weekday === shown.value)
  return business?.opens_at ? `El local abre de ${dayHours(business)}.` : `El local está cerrado el ${weekdayName(shown.value)}.`
})
</script>

<template>
  <div>
    <div class="hidden overflow-x-auto rounded-sm border border-border lg:block">
      <div role="group" :aria-label="label" class="grid min-w-[40rem] grid-cols-[3.25rem_repeat(7,minmax(0,1fr))] pb-2">
        <div class="pt-11" aria-hidden="true">
          <div class="relative h-[calc(var(--hours)*3rem)]" :style="{ '--hours': hours }">
            <span
              v-for="mark in marks"
              :key="mark.key"
              class="absolute right-2 -translate-y-1/2 text-xs whitespace-nowrap text-ink-soft"
              :style="{ top: mark.top }"
            >
              {{ mark.label }}
            </span>
          </div>
        </div>
        <ShiftDayColumn
          v-for="day in days"
          :key="day.weekday"
          class="border-l border-border"
          header
          :day="day"
          :hours="hours"
          :editable="editable"
          :picked="picked"
          @day="emit('day', day)"
          @shift="emit('shift', day, $event)"
        />
      </div>
    </div>

    <div class="space-y-4 lg:hidden">
      <ShiftDayPicker v-model="shown" :week="week" :label="`${label}: elige un día`" />
      <div>
        <p class="text-lg font-semibold">{{ dayName(shown) }}</p>
        <p class="text-sm text-ink-soft">{{ shownHours }}</p>
      </div>
      <div class="grid grid-cols-[3rem_minmax(0,1fr)] rounded-sm border border-border py-2.5 pr-2.5">
        <div class="relative h-[calc(var(--hours)*2.5rem)]" :style="{ '--hours': hours }" aria-hidden="true">
          <span
            v-for="mark in marks"
            :key="mark.key"
            class="absolute right-2 -translate-y-1/2 text-xs whitespace-nowrap text-ink-soft"
            :style="{ top: mark.top }"
          >
            {{ mark.label }}
          </span>
        </div>
        <ShiftDayColumn
          :day="shownDay"
          :hours="hours"
          :editable="editable"
          :picked="picked"
          @day="emit('day', shownDay)"
          @shift="emit('shift', shownDay, $event)"
        />
      </div>
      <AppButton v-if="editable" block @click="emit('day', shownDay)">Cambiar el {{ weekdayName(shown) }}</AppButton>
    </div>
  </div>
</template>
