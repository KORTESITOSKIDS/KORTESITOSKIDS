<script setup>
// Business hours as a list: one row per group of days, then the special dates of the coming month.
import { PhClock } from '@phosphor-icons/vue'
import { computed, useId } from 'vue'
import { groupWeek, upcomingSpecialDates } from '@/lib/businessHours'

const props = defineProps({
  hours: { type: Array, default: () => [] },
  specialDates: { type: Array, default: () => [] },
  iconSize: { type: Number, default: 20 },
})

const rows = computed(() => groupWeek(props.hours))
const specialRows = computed(() => upcomingSpecialDates(props.specialDates))
const specialTitleId = useId()
</script>

<template>
  <div class="flex items-start gap-2">
    <PhClock :size="iconSize" class="mt-0.5 shrink-0 text-primary" aria-hidden="true" />
    <div class="space-y-4">
      <dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1">
        <template v-for="row in rows" :key="row.days">
          <dt class="whitespace-nowrap font-medium">{{ row.days }}</dt>
          <dd class="whitespace-nowrap">{{ row.time }}</dd>
        </template>
      </dl>
      <div v-if="specialRows.length">
        <p :id="specialTitleId" class="font-semibold">Días especiales</p>
        <ul :aria-labelledby="specialTitleId" class="mt-1 space-y-1">
          <li v-for="row in specialRows" :key="row.date">
            <span class="font-medium">{{ row.day }}:</span> {{ row.reason }}, <span class="whitespace-nowrap">{{ row.time }}</span>
          </li>
        </ul>
      </div>
    </div>
  </div>
</template>
