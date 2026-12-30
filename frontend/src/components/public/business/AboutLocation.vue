<script setup>
// Location: Google Maps embed plus a button that opens directions in Google Maps.
import { PhMapPin, PhNavigationArrow, PhPhone } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed } from 'vue'
import { useBusinessStore } from '@/stores/business'
import { directionsUrl, mapEmbedUrl } from '@/lib/maps'
import { fullPhone } from '@/lib/phone'
import AppButton from '@/components/ui/controls/AppButton.vue'
import BusinessHours from '@/components/shared/BusinessHours.vue'

const { business } = storeToRefs(useBusinessStore())

const location = computed(() => ({
  lat: business.value.latitude,
  lng: business.value.longitude,
  placeId: business.value.google_place_id,
}))
</script>

<template>
  <section v-if="business" class="mx-auto max-w-6xl px-4 pb-12 lg:px-8 lg:pb-16">
    <div class="grid overflow-hidden rounded-lg border border-border bg-surface lg:grid-cols-[1fr_1.5fr]">
      <div class="space-y-4 p-6 lg:p-8">
        <h2 class="text-xl lg:text-2xl">Cómo llegar</h2>
        <ul class="space-y-3">
          <li class="flex items-start gap-2">
            <PhMapPin :size="22" class="mt-0.5 shrink-0 text-primary" aria-hidden="true" />{{ business.address }}
          </li>
          <li>
            <BusinessHours :hours="business.hours" :special-dates="business.special_dates" :icon-size="22" />
          </li>
          <li>
            <a :href="business.phone_url" class="inline-flex min-h-12 items-center gap-2 font-medium hover:text-primary-hover">
              <PhPhone :size="22" class="shrink-0 text-primary" aria-hidden="true" />
              <span><span class="sr-only">Llamar al </span>{{ fullPhone(business.phone) }}</span>
            </a>
          </li>
        </ul>
        <AppButton :href="directionsUrl(location)" block>
          <PhNavigationArrow :size="22" weight="fill" aria-hidden="true" /> Abrir en Google Maps
        </AppButton>
      </div>
      <iframe
        :src="mapEmbedUrl(location)"
        title="Mapa con la ubicación de Kortesitos Kids"
        class="h-72 w-full border-0 lg:h-full lg:min-h-96"
        loading="lazy"
        referrerpolicy="no-referrer-when-downgrade"
        allowfullscreen
      />
    </div>
  </section>
</template>
