<script setup>
// Location: Google Maps embed plus a button that opens directions in Google Maps.
import { PhClock, PhMapPin, PhNavigationArrow, PhPhone } from '@phosphor-icons/vue'
import { onMounted, ref } from 'vue'
import { getBusiness } from '@/services/businessService'
import { directionsUrl, mapEmbedUrl } from '@/lib/maps'
import AppButton from '@/components/ui/AppButton.vue'

const business = ref(null)
onMounted(async () => {
  business.value = await getBusiness()
})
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
          <li class="flex items-start gap-2">
            <PhClock :size="22" class="mt-0.5 shrink-0 text-primary" aria-hidden="true" />{{ business.hours }}
          </li>
          <li class="flex items-start gap-2">
            <PhPhone :size="22" class="mt-0.5 shrink-0 text-primary" aria-hidden="true" />{{ business.phone }}
          </li>
        </ul>
        <AppButton :href="directionsUrl(business.location)" block>
          <PhNavigationArrow :size="22" weight="fill" aria-hidden="true" /> Abrir en Google Maps
        </AppButton>
      </div>
      <iframe
        :src="mapEmbedUrl(business.location)"
        title="Mapa con la ubicación de Kortesitos Kids"
        class="h-72 w-full border-0 lg:h-full lg:min-h-96"
        loading="lazy"
        referrerpolicy="no-referrer-when-downgrade"
        allowfullscreen
      />
    </div>
  </section>
</template>
