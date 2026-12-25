<script setup>
// The business week as a board: one row per day, on a ruler from 6:00 am to 10:00 pm.
import { computed, ref } from 'vue'
import { BOARD_MARKS, toWeek } from '@/lib/businessHours'
import WeekDaySheet from '@/components/admin/business/WeekDaySheet.vue'
import WeekHoursRow from '@/components/admin/business/WeekHoursRow.vue'

const props = defineProps({
  hours: { type: Array, required: true },
  version: { type: String, default: null },
})

const week = computed(() => toWeek(props.hours))
const sheetOpen = ref(false)
const editing = ref(null)

// The first and last marks sit inside the ruler; the others are centered on their hour.
const markClass = (index) =>
  index === 0 ? '' : index === BOARD_MARKS.length - 1 ? '-translate-x-full' : '-translate-x-1/2'

function openDay(day) {
  editing.value = day
  sheetOpen.value = true
}
</script>

<template>
  <section aria-labelledby="week-hours-title" class="space-y-3">
    <div>
      <h2 id="week-hours-title" class="text-xl font-semibold">Semana</h2>
      <p class="text-sm text-ink-soft">Toca un día para cambiarlo. Los clientes lo ven en la web.</p>
    </div>

    <div class="grid px-2 lg:grid-cols-[7rem_minmax(0,1fr)_11rem] lg:gap-x-4" aria-hidden="true">
      <div class="relative h-4 text-xs text-ink-soft lg:col-start-2">
        <span
          v-for="(mark, index) in BOARD_MARKS"
          :key="mark.time"
          class="absolute whitespace-nowrap"
          :class="markClass(index)"
          :style="{ left: `${mark.offset}%` }"
        >
          {{ mark.label }}
        </span>
      </div>
    </div>

    <ul class="divide-y divide-border border-y border-border">
      <li v-for="day in week" :key="day.weekday">
        <WeekHoursRow :day="day" @open="openDay(day)" />
      </li>
    </ul>

    <WeekDaySheet v-model:open="sheetOpen" :day="editing" :week="week" :version="version" />
  </section>
</template>
