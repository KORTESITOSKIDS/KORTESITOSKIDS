<script setup>
// Business hours as a list: one row per group of days, then the special dates of the coming month.
import { PhClock } from '@phosphor-icons/vue'
import { computed } from 'vue'
import { groupWeek } from '@/lib/businessHours'
import UpcomingSpecialDates from '@/components/shared/UpcomingSpecialDates.vue'

const props = defineProps({
  hours: { type: Array, default: () => [] },
  specialDates: { type: Array, default: () => [] },
  iconSize: { type: Number, default: 20 },
  inline: { type: Boolean, default: false }, // «Lunes a sábado · 9:00 am a 7:00 pm», without the icon
})

const rows = computed(() => groupWeek(props.hours))
</script>

<template>
  <div v-if="inline" class="space-y-3">
    <ul class="space-y-1">
      <li v-for="row in rows" :key="row.days">{{ row.days }} · <span class="whitespace-nowrap">{{ row.time }}</span></li>
    </ul>
    <UpcomingSpecialDates :dates="specialDates" />
  </div>
  <div v-else class="flex items-start gap-2">
    <PhClock :size="iconSize" class="mt-0.5 shrink-0 text-primary" aria-hidden="true" />
    <div class="space-y-4">
      <dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1">
        <template v-for="row in rows" :key="row.days">
          <dt class="whitespace-nowrap font-medium">{{ row.days }}</dt>
          <dd class="whitespace-nowrap">{{ row.time }}</dd>
        </template>
      </dl>
      <UpcomingSpecialDates :dates="specialDates" />
    </div>
  </div>
</template>
