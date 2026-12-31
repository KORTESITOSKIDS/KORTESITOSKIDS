<script setup>
// «Tu cita, en cuatro pasos»: how booking works, in a dark card. RQ-07.1 makes the steps editable.
import { PhArrowRight } from '@phosphor-icons/vue'
import AppButton from '@/components/ui/controls/AppButton.vue'

const steps = [
  { title: 'Elige el servicio', text: 'Mira precios y duración antes de reservar.', tone: 'bg-lavender' },
  { title: 'Elige tu peluquero', text: 'O deja que te asignemos el primero libre.', tone: 'bg-sage' },
  { title: 'Escoge día y hora', text: 'Solo ves los horarios disponibles.', tone: 'bg-butter' },
  { title: 'Confirma tus datos', text: 'Te llega la confirmación de tu cita.', tone: 'bg-peach' },
]
</script>

<template>
  <section class="mx-auto max-w-6xl px-4 py-12 lg:px-8 lg:py-16" aria-labelledby="steps-title">
    <div class="on-dark space-y-6 rounded-lg bg-dark p-6 shadow-lg lg:p-10">
      <div class="flex items-center justify-between gap-6">
        <h2 id="steps-title" class="text-3xl text-on-dark lg:text-4xl">Tu cita, en cuatro pasos</h2>
        <AppButton to="/book" variant="accent" class="shrink-0 max-lg:hidden!">Reservar cita <PhArrowRight :size="20" aria-hidden="true" /></AppButton>
      </div>
      <ol class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <li v-for="(step, index) in steps" :key="step.title" class="flex gap-4 rounded-md bg-dark-surface p-5 lg:flex-col">
          <span class="grid size-14 shrink-0 place-items-center rounded-full text-xl font-bold text-ink" :class="step.tone" aria-hidden="true">
            {{ index + 1 }}
          </span>
          <span>
            <span class="block text-lg font-bold text-on-dark">{{ step.title }}</span>
            <span class="block text-on-dark-soft">{{ step.text }}</span>
          </span>
        </li>
      </ol>
      <AppButton to="/book" variant="accent" block class="lg:hidden">Reservar cita <PhArrowRight :size="20" aria-hidden="true" /></AppButton>
    </div>
  </section>
</template>
