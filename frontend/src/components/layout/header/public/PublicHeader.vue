<script setup>
// Floating Liquid Glass top bar shared by public pages: brand pill, nav capsule and action pill.
import PublicActionPill from '@/components/layout/header/public/PublicActionPill.vue'
import PublicNavPill from '@/components/layout/header/public/PublicNavPill.vue'
import HeaderBrandPill from '@/components/layout/header/shared/HeaderBrandPill.vue'
</script>

<template>
  <header class="pointer-events-none sticky top-3 z-30 px-4 pt-3 lg:px-8">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-2 lg:gap-3">
      <HeaderBrandPill />
      <PublicNavPill />
      <PublicActionPill />
    </div>
  </header>
</template>
