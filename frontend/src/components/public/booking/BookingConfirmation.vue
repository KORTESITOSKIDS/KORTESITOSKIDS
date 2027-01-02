<script setup>
import { PhCheckCircle, PhNavigationArrow, PhWhatsappLogo } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, onMounted } from 'vue'
import { formatCOP } from '@/lib/format'
import { dateOf, formatClockTime, formatDateLong } from '@/lib/dateTime'
import { directionsUrl } from '@/lib/maps'
import { fullPhone } from '@/lib/phone'
import { useBookingStore } from '@/stores/booking'
import { useBusinessStore } from '@/stores/business'
import { useCountryStore } from '@/stores/country'
import AppButton from '@/components/ui/controls/AppButton.vue'

const booking = useBookingStore()
const { result, draft } = storeToRefs(booking)
const businessStore = useBusinessStore()
const { business } = storeToRefs(businessStore)
const { countries } = storeToRefs(useCountryStore())

const phone = computed(() => {
  const country = countries.value.find((item) => item.id === draft.value.phone_country_id)
  return fullPhone({ dial_code: country?.dial_code ?? '', number: draft.value.phone })
})
const location = computed(() => ({
  lat: business.value.latitude,
  lng: business.value.longitude,
  placeId: business.value.google_place_id,
}))

onMounted(businessStore.load)
</script>

<template>
  <div v-if="result" class="mx-auto max-w-lg space-y-6 text-center">
    <PhCheckCircle :size="72" weight="fill" class="mx-auto text-success" aria-hidden="true" />
    <div>
      <h1 class="text-2xl lg:text-3xl">¡Reserva confirmada!</h1>
      <p class="text-ink-soft">Te esperamos, {{ result.clientName }}.</p>
    </div>
    <dl class="space-y-3 rounded-md border border-border bg-surface p-5 text-left">
      <div class="flex justify-between gap-4"><dt class="text-ink-soft">Servicio</dt><dd class="text-end font-semibold">{{ result.serviceName }}</dd></div>
      <div class="flex justify-between gap-4"><dt class="text-ink-soft">Te atiende</dt><dd class="text-end font-semibold">{{ result.workerName }}</dd></div>
      <div class="flex justify-between gap-4"><dt class="text-ink-soft">Fecha</dt><dd class="text-end font-semibold first-letter:uppercase">{{ formatDateLong(dateOf(result.startsAt)) }}</dd></div>
      <div class="flex justify-between gap-4"><dt class="text-ink-soft">Hora</dt><dd class="text-end font-semibold">{{ formatClockTime(result.startsAt) }}</dd></div>
      <div class="flex justify-between gap-4 border-t border-border pt-3"><dt class="text-ink-soft">Precio</dt><dd class="font-bold">{{ formatCOP(result.price) }}</dd></div>
      <div v-if="business?.address" class="flex justify-between gap-4 border-t border-border pt-3">
        <dt class="text-ink-soft">Dirección</dt><dd class="text-end font-semibold">{{ business.address }}</dd>
      </div>
    </dl>
    <p class="flex items-start gap-3 text-left text-ink-soft">
      <PhWhatsappLogo :size="24" weight="fill" class="shrink-0 text-whatsapp" aria-hidden="true" />
      <span v-if="result.reminderAt">
        Te escribiremos al <strong class="whitespace-nowrap text-ink">{{ phone }}</strong> por WhatsApp 2 horas antes de tu cita para recordártela.
      </span>
      <span v-else>Tu cita es en menos de 2 horas, así que no te enviaremos recordatorio.</span>
    </p>
    <div class="grid gap-3">
      <AppButton v-if="business?.latitude" variant="secondary" block :href="directionsUrl(location)">
        <PhNavigationArrow :size="22" weight="fill" aria-hidden="true" /> Cómo llegar
      </AppButton>
      <AppButton to="/" block>Volver al inicio</AppButton>
    </div>
  </div>
</template>
