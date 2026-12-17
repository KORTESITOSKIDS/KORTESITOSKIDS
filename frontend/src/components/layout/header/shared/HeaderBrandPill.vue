<script setup>
// Floating Liquid Glass brand pill shared by both public and panel headers.
import { RouterLink } from 'vue-router'
import BrandLogo from '@/components/layout/brand/BrandLogo.vue'

defineProps({
  to: { type: [String, Object], default: '/' },
  ariaLabel: { type: String, default: 'Kortesitos Kids, ir al inicio' },
})
</script>

<template>
  <RouterLink
    :to="to"
    :aria-label="ariaLabel"
    class="glass-liquid pointer-events-auto relative inline-flex min-h-12 shrink-0 items-center overflow-hidden rounded-pill border border-surface/90 px-3 transition-transform active:scale-95 sm:px-4"
  >
    <span class="pointer-events-none absolute inset-0 rounded-pill bg-linear-to-b from-surface/35 to-transparent to-45%" aria-hidden="true" />
    <BrandLogo compact class="relative" />
  </RouterLink>
</template>
