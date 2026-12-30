<script setup>
// White card over the bottom of the cover: online booking, opening days and address.
// Phones: two columns. Desktop: one row split by grey lines. The Google rating joins it with RQ-19.
import { PhCalendarBlank, PhClock, PhMapPin } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed } from 'vue'
import { groupWeek } from '@/lib/businessHours'
import { useBusinessStore } from '@/stores/business'

const { business } = storeToRefs(useBusinessStore())

const openDays = computed(() => {
  const open = (business.value?.hours ?? []).filter((day) => day.opens_at && day.closes_at)
  if (open.length === 7) return 'todos los días'
  return groupWeek(open).map((row) => row.days.toLowerCase()).join(', ')
})

// «Cra. 80 #10a-10, Cali, Valle del Cauca» -> «Cra. 80 #10a-10» and «Cali».
const address = computed(() => {
  const [street, city] = (business.value?.address ?? '').split(',').map((part) => part.trim())
  return { street, city }
})

const items = computed(() => [
  { icon: PhCalendarBlank, title: 'Reserva en línea', text: 'en 4 pasos' },
  openDays.value && { icon: PhClock, title: 'Abierto', text: openDays.value },
  address.value.street && { icon: PhMapPin, title: address.value.street, text: address.value.city, comma: true },
].filter(Boolean))
</script>

<template>
  <div class="relative mx-auto -mt-16 max-w-6xl px-4 lg:-mt-10 lg:px-8">
    <ul
      class="grid grid-cols-2 gap-x-4 gap-y-6 rounded-lg bg-surface p-5 shadow-lg lg:flex lg:items-center lg:justify-around lg:gap-0 lg:divide-x lg:divide-border lg:px-4 lg:py-5"
    >
      <li v-for="item in items" :key="item.title" class="flex items-start gap-3 lg:flex-1 lg:items-center lg:justify-center lg:px-6">
        <component :is="item.icon" :size="28" class="shrink-0 text-ink lg:size-6" aria-hidden="true" />
        <span class="min-w-0 lg:whitespace-nowrap">
          <span class="block font-bold text-ink lg:inline lg:font-normal">{{ item.title }}</span><span class="hidden lg:inline">{{ item.comma ? ', ' : ' ' }}</span>
          <span class="block text-ink-soft lg:inline lg:text-ink">{{ item.text }}</span>
        </span>
      </li>
    </ul>
  </div>
</template>
