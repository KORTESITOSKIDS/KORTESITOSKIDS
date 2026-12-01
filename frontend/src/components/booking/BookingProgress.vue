<script setup>
import { PhArrowLeft } from '@phosphor-icons/vue'
import { useBookingStore } from '../../stores/booking'

const booking = useBookingStore()
const titles = ['Elige el servicio', 'Elige quién te atiende', 'Elige día y hora', 'Tus datos']
</script>

<template>
  <div v-if="booking.step < 5" class="space-y-3">
    <div class="flex items-center gap-2">
      <button
        v-if="booking.step > 1"
        type="button"
        class="grid size-12 shrink-0 place-items-center rounded-full bg-primary-soft text-primary-hover"
        aria-label="Volver al paso anterior"
        @click="booking.back()"
      >
        <PhArrowLeft :size="22" aria-hidden="true" />
      </button>
      <div>
        <p class="text-sm font-medium text-ink-soft">Paso {{ booking.step }} de 4</p>
        <h1 class="text-2xl text-primary lg:text-3xl">{{ titles[booking.step - 1] }}</h1>
      </div>
    </div>
    <div class="flex gap-1.5" aria-hidden="true">
      <span v-for="n in 4" :key="n" class="h-2 flex-1 rounded-pill" :class="n <= booking.step ? 'bg-primary' : 'bg-primary-soft'" />
    </div>
  </div>
</template>
