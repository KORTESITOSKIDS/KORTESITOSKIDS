<script setup>
// Floating Liquid Glass top bar shared by public pages: brand pill, nav capsule and action pill.
import PublicActionPill from '@/components/layout/header/public/PublicActionPill.vue'
import PublicNavPill from '@/components/layout/header/public/PublicNavPill.vue'
import HeaderBrandPill from '@/components/layout/header/shared/HeaderBrandPill.vue'
import { useRoute } from 'vue-router'
import { useOverCover } from '@/composables/useOverCover'

const { overCover, scrolled } = useOverCover()
const route = useRoute()
</script>

<template>
  <!-- On phones the service page opens with its picture at the top, as in the design: no header there. -->
  <header
    class="pointer-events-none sticky top-3 z-30 px-4 pt-3 lg:px-8"
    :class="{ 'max-lg:hidden': route.meta.bookingBar, 'on-dark': overCover }"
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
