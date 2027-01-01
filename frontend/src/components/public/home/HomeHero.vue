<script setup>
// Home cover: the team photo fills the cover behind the title and the two actions.
import { PhArrowRight } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed } from 'vue'
import teamCover from '@/assets/image/home/team-cover.webp'
import AppButton from '@/components/ui/controls/AppButton.vue'
import { COVER_ID } from '@/composables/useHeaderScroll'
import { scrollToSection } from '@/lib/scrollToSection'
import { useServiceStore } from '@/stores/service'

const { publicServices, publicLoaded } = storeToRefs(useServiceStore())
// «Ver trabajos» only while there is featured work to show.
const hasWork = computed(() => !publicLoaded.value || publicServices.value.some((service) => service.featured))
</script>

<template>
  <section :id="COVER_ID" class="on-dark relative -mt-32 overflow-hidden bg-dark pt-32 text-on-dark lg:flex lg:aspect-4/3 lg:flex-col" aria-labelledby="home-title">
    <!-- On desktop the cover keeps the 4:3 shape of the photo, so it shows whole; on phones it fills a tall cover centered on the team. -->
    <img
      :src="teamCover"
      alt="Equipo de Kortesitos Kids en el local"
      width="2304"
      height="1728"
      fetchpriority="high"
      class="absolute inset-0 size-full object-cover"
    />
    <!-- Shade only at the bottom, behind the text; the faces stay clean. -->
    <div class="absolute inset-0 bg-linear-to-t from-dark via-dark/55 via-30% to-transparent to-55%" aria-hidden="true" />

    <div class="relative mx-auto flex min-h-[48rem] w-full max-w-6xl flex-col px-4 pt-6 pb-28 lg:min-h-0 lg:flex-1 lg:pt-10 lg:px-8 lg:pb-36">
      <div class="mt-auto grid gap-6 pt-10 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end lg:gap-12">
        <div class="space-y-5">
          <h1 id="home-title" class="max-w-2xl text-4xl leading-tight text-shadow-cover lg:text-5xl">
            El arte de un buen corte, <span class="text-accent">para toda la familia.</span>
          </h1>
          <p class="max-w-xl text-lg text-on-dark-soft text-shadow-cover">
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
