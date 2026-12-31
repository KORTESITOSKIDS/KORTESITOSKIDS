<script setup>
// White card over the cover: Google rating (once the reviews load), booking, opening days and address.
import { PhCalendarBlank, PhClock, PhMapPin } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed } from 'vue'
import GoogleMapsMark from '@/components/public/reviews/GoogleMapsMark.vue'
import ReviewStars from '@/components/public/reviews/ReviewStars.vue'
import { groupWeek } from '@/lib/businessHours'
import { formatRating, reviewCount } from '@/lib/reviews'
import { useBusinessStore } from '@/stores/business'
import { useReviewStore } from '@/stores/review'

const { business } = storeToRefs(useBusinessStore())
const { place } = storeToRefs(useReviewStore())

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

const rating = computed(() => {
  if (!place.value?.available || place.value.rating == null) return null
  const { rating: value, total } = place.value
  return { stars: value, title: formatRating(value), text: total ? `${reviewCount(total)} en ` : 'Calificación en ', maps: true, sep: ' · ', label: ' de 5 estrellas' }
})

const items = computed(() => [
  rating.value,
  { icon: PhCalendarBlank, title: 'Reserva en línea', text: 'en 4 pasos' },
  openDays.value && { icon: PhClock, title: 'Abierto', text: openDays.value },
  address.value.street && { icon: PhMapPin, title: address.value.street, text: address.value.city, sep: ', ' },
].filter(Boolean))
</script>

<template>
  <div class="relative mx-auto -mt-16 max-w-6xl px-4 lg:-mt-10 lg:px-8">
    <ul
      class="grid grid-cols-2 gap-x-4 gap-y-6 rounded-lg bg-surface p-5 shadow-lg lg:flex lg:items-center lg:justify-around lg:gap-0 lg:divide-x lg:divide-border lg:px-4 lg:py-5"
    >
      <li
        v-for="item in items"
        :key="item.title"
        class="flex items-start gap-3 lg:flex-1 lg:items-center lg:justify-center lg:px-3 lg:text-sm xl:px-5"
        :class="{ 'col-span-2 lg:col-span-1': item.stars }"
      >
        <ReviewStars v-if="item.stars" :rating="item.stars" :size="18" class="mt-0.5 lg:mt-0" />
        <component :is="item.icon" v-else :size="28" class="shrink-0 text-ink lg:size-6" aria-hidden="true" />
        <span class="min-w-0 xl:whitespace-nowrap">
          <!-- The rating reads on one line also on phones: «4,9 · 128 reseñas en Google Maps». -->
          <span class="font-bold text-ink lg:inline lg:font-normal" :class="item.stars ? 'inline' : 'block'">{{ item.title }}<span v-if="item.label" class="sr-only">{{ item.label }}</span></span><span :class="item.stars ? 'inline' : 'hidden lg:inline'">{{ item.sep ?? ' ' }}</span>
          <span class="text-ink-soft lg:inline lg:text-ink" :class="item.stars ? 'inline' : 'block'">{{ item.text }}<GoogleMapsMark v-if="item.maps" /></span>
        </span>
      </li>
    </ul>
  </div>
</template>
