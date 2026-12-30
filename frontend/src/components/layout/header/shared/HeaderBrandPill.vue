<script setup>
// Floating Liquid Glass brand pill shared by both public and panel headers.
import { RouterLink } from 'vue-router'
import BrandMark from '@/components/layout/brand/BrandMark.vue'

defineProps({
  to: { type: [String, Object], default: '/' },
  ariaLabel: { type: String, default: 'Kortesitos Kids, ir al inicio' },
  plain: { type: Boolean, default: false }, // public site: the brand without the pill, as in the design
  onDark: { type: Boolean, default: false }, // over the home cover: cream «Kids»
})
</script>

<template>
  <RouterLink
    :to="to"
    :aria-label="ariaLabel"
    class="pointer-events-auto relative inline-flex min-h-12 shrink-0 items-center overflow-hidden rounded-lg px-3 py-1.5 transition-[transform,background-color] active:scale-95 sm:px-4"
    :class="plain ? '' : 'glass-liquid border border-surface/90'"
  >
    <span v-if="!plain" class="pointer-events-none absolute inset-0 rounded-lg bg-linear-to-b from-surface/35 to-transparent to-45%" aria-hidden="true" />
    <BrandMark class="relative" :on-dark="onDark" :size="plain ? 'md' : 'sm'" />
  </RouterLink>
</template>
