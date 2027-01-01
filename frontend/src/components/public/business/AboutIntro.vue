<script setup>
// «Sobre nosotros»: title, description and actions; the arch keeps the space of the shop illustration.
import { PhArrowRight } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import logoKo from '@/assets/image/brand/logo-ko.svg'
import GoogleRatingBadge from '@/components/public/reviews/GoogleRatingBadge.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import { scrollToSection } from '@/lib/scrollToSection'
import { useBusinessStore } from '@/stores/business'

const { business } = storeToRefs(useBusinessStore())
</script>

<template>
  <section class="mx-auto grid max-w-6xl items-center gap-10 px-4 pt-6 lg:grid-cols-2 lg:px-8 lg:pt-12">
    <div class="space-y-5">
      <p class="text-sm font-medium tracking-[0.2em] text-ink-soft uppercase">Sobre nosotros</p>
      <h1 class="text-4xl leading-tight lg:text-5xl">
        Un lugar <span class="text-highlight">alegre</span> para cortarse el pelo.
      </h1>
      <p v-if="business?.description" class="max-w-xl text-lg text-ink-soft">{{ business.description }}</p>
      <div class="hidden gap-3 lg:flex">
        <AppButton to="/book">Reservar cita <PhArrowRight :size="20" aria-hidden="true" /></AppButton>
        <AppButton variant="outline" class="border-ink!" @click="scrollToSection('como-llegar')">Cómo llegar</AppButton>
      </div>
    </div>
    <div class="relative">
      <!-- Space kept for the shop illustration of the design, until its file arrives. -->
      <div class="aspect-[1/1] rounded-t-pill rounded-b-lg bg-butter shadow-sm lg:aspect-[9/8]" aria-hidden="true" />
      <span class="absolute -top-2 -right-2 rounded-pill bg-surface p-1.5 shadow-lg lg:top-4 lg:right-0" aria-hidden="true">
        <img :src="logoKo" alt="" width="80" height="80" class="size-18 lg:size-20" />
      </span>
      <GoogleRatingBadge />
    </div>
  </section>
</template>
