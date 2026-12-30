<script setup>
// Home cover (Pasarela): the Ko centered on top, the title, and the two actions
// (below on phones, stacked on the right on desktop). The illustration of the design goes behind it.
import { PhArrowRight } from '@phosphor-icons/vue'
import logoKo from '@/assets/image/brand/logo-ko.svg'
import AppButton from '@/components/ui/controls/AppButton.vue'

// The router does not scroll to anchors, so the button takes the visitor to the featured work.
function showWork() {
  const smooth = !window.matchMedia('(prefers-reduced-motion: reduce)').matches
  document.getElementById('trabajos-destacados')?.scrollIntoView({ behavior: smooth ? 'smooth' : 'auto' })
}
</script>

<template>
  <section class="relative -mt-32 overflow-hidden bg-dark pt-32 text-on-dark" aria-labelledby="home-title">
    <!-- Space kept for the cover illustration of the design, until its file arrives. -->
    <div class="absolute inset-0 bg-linear-to-b from-dark-surface via-dark-surface to-dark" aria-hidden="true" />

    <div class="relative mx-auto flex min-h-[38rem] max-w-6xl flex-col px-4 pt-6 pb-28 lg:pt-10 lg:min-h-[44rem] lg:px-8 lg:pb-36">
      <div class="flex justify-center">
        <span class="rounded-pill bg-surface p-1.5 shadow-lg">
          <img :src="logoKo" alt="" width="128" height="128" class="size-28 lg:size-32" />
        </span>
      </div>

      <div class="mt-auto grid gap-6 pt-10 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end lg:gap-12">
        <div class="space-y-5">
          <h1 id="home-title" class="max-w-2xl text-4xl leading-tight lg:text-5xl">
            El arte de un buen corte, <span class="text-accent">para toda la familia.</span>
          </h1>
          <p class="max-w-xl text-lg text-on-dark-soft">
            Niñas, niños, mamá y papá, en manos de un equipo que ama lo que hace.<span class="hidden lg:inline"> Reserva en pocos pasos.</span>
          </p>
        </div>
        <div class="grid gap-3 lg:w-52">
          <AppButton to="/book" variant="accent">Reservar cita <PhArrowRight :size="20" aria-hidden="true" /></AppButton>
          <AppButton variant="outline-dark" @click="showWork">Ver trabajos</AppButton>
        </div>
      </div>
    </div>
  </section>
</template>
