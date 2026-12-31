<script setup>
// Home cover: the team photo behind the title and the two actions.
import { PhArrowRight } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed } from 'vue'
import teamCover960 from '@/assets/image/home/team-cover-960.webp'
import teamCover1920 from '@/assets/image/home/team-cover-1920.webp'
import AppButton from '@/components/ui/controls/AppButton.vue'
import { COVER_ID } from '@/composables/useHeaderScroll'
import { scrollToSection } from '@/lib/scrollToSection'
import { useServiceStore } from '@/stores/service'

const { publicServices, publicLoaded } = storeToRefs(useServiceStore())
// «Ver trabajos» only while there is featured work to show.
const hasWork = computed(() => !publicLoaded.value || publicServices.value.some((service) => service.featured))
</script>

<template>
  <section :id="COVER_ID" class="on-dark relative -mt-32 overflow-hidden bg-dark pt-32 text-on-dark" aria-labelledby="home-title">
    <img
      :src="teamCover1920"
      :srcset="`${teamCover960} 960w, ${teamCover1920} 1920w`"
      sizes="100vw"
      alt="Equipo de Kortesitos Kids en el local"
      width="1920"
      height="1440"
      fetchpriority="high"
      class="absolute inset-0 size-full object-cover object-[50%_30%]"
    />
    <!-- Darker at the bottom so the title and the buttons read over the photo. -->
    <div class="absolute inset-0 bg-linear-to-t from-dark from-15% via-dark/60 via-50% to-dark/20" aria-hidden="true" />

    <div class="relative mx-auto flex min-h-[44rem] max-w-6xl flex-col px-4 pt-6 pb-28 lg:pt-10 lg:px-8 lg:pb-36">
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
          <AppButton v-if="hasWork" variant="outline-dark" @click="scrollToSection('trabajos-destacados')">Ver trabajos</AppButton>
        </div>
      </div>
    </div>
  </section>
</template>
