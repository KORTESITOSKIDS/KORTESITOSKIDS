<script setup>
// «Misión y visión» (Pasarela): the mission in a dark card, the vision in a white one, and the four values.
import { PhClock, PhEye, PhHeart, PhShieldCheck, PhTag, PhTarget } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { useBusinessStore } from '@/stores/business'

const { business } = storeToRefs(useBusinessStore())

const values = [
  { title: 'Paciencia', text: 'Cada peque tiene su ritmo; lo respetamos.', icon: PhHeart, tone: 'bg-peach' },
  { title: 'Puntualidad', text: 'Tu cita empieza a la hora reservada.', icon: PhClock, tone: 'bg-sage' },
  { title: 'Precios claros', text: 'Ves el precio antes de reservar.', icon: PhTag, tone: 'bg-butter' },
  { title: 'espacio seguro', text: 'Alegre, limpio y pensado para niños.', icon: PhShieldCheck, tone: 'bg-lavender', lead: 'Un ' },
]
</script>

<template>
  <section v-if="business" class="mx-auto max-w-6xl space-y-6 px-4 py-14 lg:px-8 lg:py-20" aria-labelledby="mission-title">
    <div class="space-y-3">
      <p class="text-sm font-medium tracking-[0.2em] text-ink-soft uppercase">Lo que nos mueve</p>
      <h2 id="mission-title" class="text-3xl lg:text-4xl">Misión y visión</h2>
    </div>

    <div class="grid gap-4 lg:grid-cols-[3fr_2fr]">
      <article v-if="business.mission" class="on-dark space-y-4 rounded-lg bg-dark p-7 text-on-dark lg:p-9">
        <span class="grid size-14 place-items-center rounded-full bg-sage text-ink" aria-hidden="true"><PhTarget :size="26" /></span>
        <h3 class="text-3xl">Misión</h3>
        <p class="text-lg lg:text-xl">{{ business.mission }}</p>
      </article>
      <article v-if="business.vision" class="space-y-4 rounded-lg bg-surface p-7 shadow-sm lg:p-9">
        <span class="grid size-14 place-items-center rounded-full bg-butter text-ink" aria-hidden="true"><PhEye :size="26" /></span>
        <h3 class="text-3xl">Visión</h3>
        <p class="text-lg text-ink-soft lg:text-xl">{{ business.vision }}</p>
      </article>
    </div>

    <ul class="grid grid-cols-2 gap-4 lg:grid-cols-4">
      <li v-for="value in values" :key="value.title" class="space-y-3 rounded-lg bg-surface p-5 shadow-sm">
        <span class="grid size-12 place-items-center rounded-full text-ink" :class="value.tone" aria-hidden="true"><component :is="value.icon" :size="22" /></span>
        <h3 class="text-lg font-bold first-letter:uppercase"><span v-if="value.lead" class="hidden lg:inline">{{ value.lead }}</span>{{ value.title }}</h3>
        <p class="text-ink-soft">{{ value.text }}</p>
      </li>
    </ul>
  </section>
</template>
