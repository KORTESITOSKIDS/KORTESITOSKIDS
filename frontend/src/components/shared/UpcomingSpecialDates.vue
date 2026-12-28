<script setup>
// The special dates of the coming month, such as «Jueves 25 de diciembre: Navidad, cerrado».
import { computed, useId } from 'vue'
import { upcomingSpecialDates } from '@/lib/businessHours'

const props = defineProps({
  dates: { type: Array, default: () => [] },
})

const rows = computed(() => upcomingSpecialDates(props.dates))
const titleId = useId()
</script>

<template>
  <div v-if="rows.length">
    <p :id="titleId" class="font-semibold">Días especiales</p>
    <ul :aria-labelledby="titleId" class="mt-1 space-y-1">
      <li v-for="row in rows" :key="row.date">
        <span class="font-medium">{{ row.day }}:</span> {{ row.reason }}, <span class="whitespace-nowrap">{{ row.time }}</span>
      </li>
    </ul>
  </div>
</template>
