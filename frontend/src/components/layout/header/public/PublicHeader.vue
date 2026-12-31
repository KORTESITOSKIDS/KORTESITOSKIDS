<script setup>
// Floating Liquid Glass top bar shared by public pages: brand pill, nav capsule and action pill.
import PublicActionPill from '@/components/layout/header/public/PublicActionPill.vue'
import PublicNavPill from '@/components/layout/header/public/PublicNavPill.vue'
import HeaderBrandPill from '@/components/layout/header/shared/HeaderBrandPill.vue'
import { useRoute } from 'vue-router'
import { useHeaderScroll } from '@/composables/useHeaderScroll'

const { overCover, scrolled, hidden } = useHeaderScroll()
const route = useRoute()
</script>

<template>
  <!-- Hides while scrolling down and comes back on a stop, going up or keyboard focus. Phones: none on the service page. -->
  <header
    class="pointer-events-none sticky top-3 z-30 px-4 pt-3 transition-transform duration-200 motion-reduce:transition-none lg:px-8"
    :class="{
      'max-lg:hidden': route.meta.bookingBar,
      'on-dark': overCover,
      '-translate-y-[calc(100%+2rem)] focus-within:translate-y-0': hidden,
    }"
  >
    <!-- Cream band behind the bar once the page scrolls, so the logo never sits over the content. -->
    <div
      class="absolute inset-x-0 -top-3 -bottom-3 bg-bg/90 shadow-sm backdrop-blur-md transition-opacity duration-200 motion-reduce:transition-none"
      :class="scrolled && !overCover ? 'opacity-100' : 'opacity-0'"
      aria-hidden="true"
    />
    <div class="relative mx-auto flex max-w-6xl items-center justify-between gap-2 lg:gap-3">
      <HeaderBrandPill plain :on-dark="overCover" />
      <PublicNavPill :on-dark="overCover" />
      <PublicActionPill :on-dark="overCover" />
    </div>
  </header>
</template>
