<script setup>
// Next 7 days and the free slots of the chosen worker for the chosen service.
import { onMounted, ref, watch } from 'vue'
import { getSlots } from '@/services/bookingService'
import { formatTime, parseISO, todayISO } from '@/lib/format'
import { useBookingStore } from '@/stores/booking'

const booking = useBookingStore()
const weekday = new Intl.DateTimeFormat('es-CO', { weekday: 'short' })

const days = Array.from({ length: 7 }, (_, i) => {
  const iso = todayISO(i)
  const label = i === 0 ? 'Hoy' : i === 1 ? 'Mañana' : weekday.format(parseISO(iso)).replace('.', '')
  return { iso, label, day: parseISO(iso).getDate() }
})

const date = ref(booking.date ?? days[0].iso)
const slots = ref([])
const loading = ref(true)

async function load() {
  loading.value = true
  slots.value = await getSlots({ workerId: booking.worker.id, serviceId: booking.service.id, date: date.value })
  loading.value = false
}

onMounted(load)
watch(date, load)
</script>

<template>
  <div class="space-y-6">
    <div class="no-scrollbar -mx-4 flex gap-2 overflow-x-auto px-4 lg:mx-0 lg:px-0" role="group" aria-label="Elige el día">
      <button
        v-for="d in days"
        :key="d.iso"
        type="button"
        class="flex min-h-16 w-16 shrink-0 flex-col items-center justify-center rounded-md font-medium capitalize transition-colors"
        :class="date === d.iso ? 'bg-primary text-white' : 'bg-surface text-ink border border-border hover:border-primary'"
        :aria-pressed="date === d.iso"
        @click="date = d.iso"
      >
        <span class="text-xs">{{ d.label }}</span>
        <span class="text-lg font-bold">{{ d.day }}</span>
      </button>
    </div>

    <div v-if="loading" class="grid grid-cols-3 gap-2 sm:grid-cols-4">
      <div v-for="n in 8" :key="n" class="h-12 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
    </div>
    <p v-else-if="!slots.length" class="rounded-md bg-surface p-6 text-center text-ink-soft">
      No hay horarios libres este día. Prueba con otro día.
    </p>
    <div v-else class="grid grid-cols-3 gap-2 sm:grid-cols-4" role="group" aria-label="Horarios libres">
      <button
        v-for="time in slots"
        :key="time"
        type="button"
        class="min-h-12 rounded-sm border border-border bg-surface font-medium transition-colors hover:bg-yellow"
        @click="booking.pickSlot(date, time)"
      >
        {{ formatTime(time) }}
      </button>
    </div>
  </div>
</template>
