<script setup>
// The days left in the week and the times of the chosen one; tapping a free time holds it.
import { storeToRefs } from 'pinia'
import { computed, onMounted, ref, watch } from 'vue'
import { useBookingStore } from '@/stores/booking'
import { useToast } from '@/composables/useToast'
import AppButton from '@/components/ui/controls/AppButton.vue'
import BookingDayPicker from '@/components/public/booking/BookingDayPicker.vue'
import BookingSlotGrid from '@/components/public/booking/BookingSlotGrid.vue'

const booking = useBookingStore()
const { worker, date, days, daysError, slots, slotsError } = storeToRefs(booking)
const toast = useToast()
const holding = ref(null)

function noteOf(day) {
  if (day.reason === 'closed') return day.specialReason ? `Cerrado: ${day.specialReason}` : 'Cerrado'
  if (day.reason === 'day_off') return `${worker.value.name} no atiende este día`
  return day.reason ? 'Ya no quedan horarios este día' : ''
}

const entries = computed(() => days.value?.map((day) => ({ ...day, note: noteOf(day) })) ?? [])
const chosen = computed(() => entries.value.find((day) => day.date === date.value) ?? null)
const weekFull = computed(() => days.value !== null && !days.value.some((day) => !day.reason))
const daysLoading = computed(() => days.value === null && !daysError.value)
const slotsLoading = computed(() => slots.value === null && !slotsError.value)
const dayFull = computed(() => slots.value !== null && !slots.value.some((slot) => slot.state === 'free'))

async function refresh() {
  await booking.loadDays()
  if (!daysError.value) await booking.loadSlots()
}

async function choose(slot) {
  if (holding.value) return
  holding.value = slot.startsAt
  try {
    const message = await booking.hold(slot.startsAt)
    if (message) toast.success(message)
  } catch (cause) {
    toast.error(cause.message)
    if (booking.recover(cause) === 3) await refresh()
  } finally {
    holding.value = null
  }
}

watch([daysError, slotsError], ([daysMessage, slotsMessage]) => {
  const message = daysMessage || slotsMessage
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: refresh } })
})

onMounted(refresh)
</script>

<template>
  <div class="space-y-6">
    <AppButton v-if="daysError || slotsError" variant="secondary" @click="refresh">Reintentar</AppButton>

    <div v-if="daysLoading" class="flex gap-2 overflow-hidden" aria-label="Cargando días" aria-busy="true">
      <div v-for="n in 7" :key="n" class="h-16 w-16 shrink-0 rounded-md bg-sand motion-safe:animate-pulse" />
    </div>
    <BookingDayPicker v-else-if="entries.length" :days="entries" :selected="date" @pick="booking.pickDate" />

    <p v-if="weekFull" class="rounded-md bg-surface p-6 text-center text-ink-soft">
      Ya no quedan horarios esta semana. Podrás reservar la semana siguiente desde el lunes.
    </p>
    <p v-else-if="chosen?.reason" class="rounded-md bg-surface p-6 text-center text-ink-soft">{{ chosen.note }}.</p>
    <template v-else-if="chosen && !slotsError">
      <div v-if="slotsLoading" class="grid grid-cols-3 gap-2 sm:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6" aria-label="Cargando horarios" aria-busy="true">
        <div v-for="n in 8" :key="n" class="h-12 rounded-sm bg-sand motion-safe:animate-pulse" />
      </div>
      <p v-else-if="dayFull" class="rounded-md bg-surface p-6 text-center text-ink-soft">
        Ya no quedan horarios este día. Prueba con otro día.
      </p>
      <BookingSlotGrid v-else :slots="slots" :holding="holding" @choose="choose" />
    </template>
  </div>
</template>
