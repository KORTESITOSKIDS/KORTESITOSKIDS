<script setup>
// What the client has chosen so far. "compact" is the one-line mobile version.
import { formatCOP } from '@/lib/format'
import { dateOf, formatClockTime, formatDateLong } from '@/lib/dateTime'
import { useBookingStore } from '@/stores/booking'

defineProps({ compact: { type: Boolean, default: false } })
const booking = useBookingStore()
</script>

<template>
  <p v-if="compact && booking.service" class="rounded-sm bg-sand px-4 py-3 text-sm font-medium text-primary-hover">
    {{ booking.service.name }}<template v-if="booking.worker"> · {{ booking.worker.name }}</template>
    <template v-if="booking.slot"> · {{ formatClockTime(booking.slot.startsAt) }}</template>
  </p>

  <aside v-else-if="!compact" class="h-fit space-y-4 rounded-md border border-border bg-surface p-5 lg:sticky lg:top-28">
    <h2 class="text-lg">Tu reserva</h2>
    <dl class="space-y-3 text-sm">
      <div>
        <dt class="text-ink-soft">Servicio</dt>
        <dd class="font-medium">{{ booking.service?.name ?? 'Sin elegir' }}</dd>
      </div>
      <div>
        <dt class="text-ink-soft">Te atiende</dt>
        <dd class="font-medium">{{ booking.worker?.name ?? 'Sin elegir' }}</dd>
      </div>
      <div>
        <dt class="text-ink-soft">Día y hora</dt>
        <dd class="font-medium first-letter:uppercase">
          {{ booking.slot ? `${formatDateLong(dateOf(booking.slot.startsAt))}, ${formatClockTime(booking.slot.startsAt)}` : 'Sin elegir' }}
        </dd>
      </div>
    </dl>
    <p v-if="booking.service" class="flex justify-between border-t border-border pt-3 font-bold">
      <span>Precio</span><span>{{ formatCOP(booking.service.price) }}</span>
    </p>
  </aside>
</template>
