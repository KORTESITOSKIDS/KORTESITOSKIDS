<script setup>
// Desktop floating Liquid Glass navigation capsule for the public header.
import { RouterLink, useRoute } from 'vue-router'
import { isActive, publicNav } from '@/router/navigation'

const route = useRoute()
</script>

<template>
  <nav
    aria-label="Principal"
    class="glass-liquid pointer-events-auto relative hidden items-center gap-1 overflow-hidden rounded-pill border border-surface/90 p-1 lg:flex"
  >
    <span class="pointer-events-none absolute inset-0 rounded-pill bg-linear-to-b from-surface/35 to-transparent to-45%" aria-hidden="true" />
    <RouterLink
      v-for="item in publicNav"
      :key="item.to"
      :to="item.to"
      class="relative inline-flex min-h-12 items-center rounded-pill px-5 font-medium transition-colors"
      :class="isActive(route.path, item) ? 'bg-primary-soft font-semibold text-primary-hover' : 'text-ink hover:bg-primary-soft/60'"
      :aria-current="isActive(route.path, item) ? 'page' : undefined"
    >
      {{ item.label }}
    </RouterLink>
  </nav>
</template>
