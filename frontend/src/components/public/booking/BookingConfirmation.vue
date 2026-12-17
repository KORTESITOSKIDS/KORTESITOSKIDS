<script setup>
import { PhCheckCircle, PhEnvelopeSimple, PhWhatsappLogo } from '@phosphor-icons/vue'
import { formatCOP, formatPhone } from '@/lib/format'
import { formatDateLong, formatTime } from '@/lib/dateTime'
import { useBookingStore } from '@/stores/booking'
import AppButton from '@/components/ui/controls/AppButton.vue'

const booking = useBookingStore()
</script>

<template>
  <div v-if="booking.result" class="mx-auto max-w-lg space-y-6 text-center">
    <PhCheckCircle :size="72" weight="fill" class="mx-auto text-success" aria-hidden="true" />
    <div>
      <h1 class="text-2xl lg:text-3xl">¡Reserva confirmada!</h1>
      <p class="text-ink-soft">Te esperamos, {{ booking.result.clientName }}.</p>
    </div>
    <dl class="space-y-3 rounded-md border border-border bg-surface p-5 text-left">
      <div class="flex justify-between gap-4"><dt class="text-ink-soft">Servicio</dt><dd class="font-semibold">{{ booking.result.serviceName }}</dd></div>
      <div class="flex justify-between gap-4"><dt class="text-ink-soft">Te atiende</dt><dd class="font-semibold">{{ booking.result.workerName }}</dd></div>
      <div class="flex justify-between gap-4"><dt class="text-ink-soft">Fecha</dt><dd class="font-semibold first-letter:uppercase">{{ formatDateLong(booking.result.date) }}</dd></div>
      <div class="flex justify-between gap-4"><dt class="text-ink-soft">Hora</dt><dd class="font-semibold">{{ formatTime(booking.result.time) }}</dd></div>
      <div class="flex justify-between gap-4 border-t border-border pt-3"><dt class="text-ink-soft">Precio</dt><dd class="font-bold">{{ formatCOP(booking.result.price) }}</dd></div>
    </dl>
    <div class="space-y-2 rounded-md bg-success-bg p-4 text-left text-sm">
      <p class="font-semibold text-success">Te enviamos la confirmación a:</p>
      <p class="flex items-center gap-2"><PhWhatsappLogo :size="20" class="shrink-0 text-success" aria-hidden="true" />{{ formatPhone(booking.result.clientPhone) }}</p>
      <p class="flex items-center gap-2 break-all"><PhEnvelopeSimple :size="20" class="shrink-0 text-success" aria-hidden="true" />{{ booking.result.clientEmail }}</p>
    </div>
    <AppButton to="/" block>Volver al inicio</AppButton>
  </div>
</template>
