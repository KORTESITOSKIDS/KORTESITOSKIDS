<script setup>
// «Cómo llegar» (Pasarela): address, hours, phone and WhatsApp with pastel icons, the two actions and the
// real Google map (on the right on desktop, on top on phones).
import { PhClock, PhMapPin, PhNavigationArrow, PhPhone, PhWhatsappLogo } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed } from 'vue'
import { useBusinessStore } from '@/stores/business'
import { directionsUrl, mapEmbedUrl } from '@/lib/maps'
import { formatPhone } from '@/lib/format'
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
  <section v-if="business" id="como-llegar" class="mx-auto max-w-6xl scroll-mt-28 space-y-6 px-4 pb-14 lg:px-8 lg:pb-20" aria-labelledby="location-title">
    <div class="space-y-3">
      <p class="text-sm font-medium tracking-[0.2em] text-ink-soft uppercase">Visítanos</p>
      <h2 id="location-title" class="text-3xl lg:text-4xl">Cómo llegar</h2>
    </div>

    <div class="grid overflow-hidden rounded-lg bg-surface shadow-lg lg:grid-cols-[2fr_3fr]">
      <div class="order-2 space-y-5 p-6 lg:order-1 lg:p-9">
        <ul class="space-y-5">
          <li class="flex gap-4">
            <span class="grid size-12 shrink-0 place-items-center rounded-full bg-peach text-ink" aria-hidden="true"><PhMapPin :size="22" /></span>
            <div><p class="font-bold">Dirección</p><p class="text-ink-soft">{{ business.address }}</p></div>
          </li>
          <li class="flex gap-4">
            <span class="grid size-12 shrink-0 place-items-center rounded-full bg-sage text-ink" aria-hidden="true"><PhClock :size="22" /></span>
            <div><p class="font-bold">Horario</p><BusinessHours inline :hours="business.hours" :special-dates="business.special_dates" class="text-ink-soft" /></div>
          </li>
          <li class="flex gap-4">
            <span class="grid size-12 shrink-0 place-items-center rounded-full bg-lavender text-ink" aria-hidden="true"><PhPhone :size="22" /></span>
            <div>
              <p class="font-bold">Teléfono</p>
              <a :href="business.phone_url" class="text-ink-soft hover:text-ink"><span class="sr-only">Llamar al </span>{{ formatPhone(business.phone.number) }}</a>
            </div>
          </li>
          <li v-if="business.whatsapp_url" class="flex gap-4">
            <span class="grid size-12 shrink-0 place-items-center rounded-full bg-sage text-ink" aria-hidden="true"><PhWhatsappLogo :size="22" /></span>
            <div>
              <p class="font-bold">WhatsApp</p>
              <a :href="business.whatsapp_url" target="_blank" rel="noopener noreferrer" class="text-ink-soft hover:text-ink">
                <span class="sr-only">Escribir por WhatsApp al </span>{{ formatPhone(business.whatsapp.number) }}
              </a>
            </div>
          </li>
        </ul>
        <div class="grid gap-3">
          <AppButton :href="directionsUrl(location)"><PhNavigationArrow :size="22" weight="fill" aria-hidden="true" /> Abrir en Google Maps</AppButton>
          <AppButton v-if="business.whatsapp_url" :href="business.whatsapp_url" variant="outline">
            <PhWhatsappLogo :size="22" class="text-whatsapp" aria-hidden="true" /> Escribir por WhatsApp
          </AppButton>
        </div>
      </div>
      <!-- The box sets the size; the map fills it, so it never loads at the small default size of an iframe. -->
      <div class="relative order-1 h-72 w-full lg:order-2 lg:h-auto lg:min-h-96">
        <iframe
          :src="mapEmbedUrl(location)"
          title="Mapa con la ubicación de Kortesitos Kids"
          class="absolute inset-0 size-full border-0"
          referrerpolicy="no-referrer-when-downgrade"
          allowfullscreen
        />
      </div>
    </div>
  </section>
</template>
