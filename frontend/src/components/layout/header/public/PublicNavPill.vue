<script setup>
// Desktop floating Liquid Glass navigation capsule for the public header.
import { RouterLink, useRoute } from 'vue-router'
import { isActive, publicNav } from '@/router/navigation'

defineProps({ onDark: { type: Boolean, default: false } })

const route = useRoute()
</script>

<template>
  <nav
    aria-label="Principal"
    class="pointer-events-auto relative hidden items-center gap-1 overflow-hidden rounded-pill border p-1 lg:flex"
    :class="onDark ? 'border-surface/25 bg-surface/15 backdrop-blur-md' : 'glass-liquid border-surface/90'"
  >
    <span v-if="!onDark" class="pointer-events-none absolute inset-0 rounded-pill bg-linear-to-b from-surface/35 to-transparent to-45%" aria-hidden="true" />
    <RouterLink
      v-for="item in publicNav"
      :key="item.to"
      :to="item.to"
      class="relative inline-flex min-h-12 items-center rounded-pill px-5 font-medium transition-colors"
      :class="isActive(route.path, item)
        ? (onDark ? 'bg-surface font-semibold text-ink' : 'bg-primary-soft font-semibold text-ink')
        : (onDark ? 'text-on-dark hover:bg-surface/15' : 'text-ink hover:bg-sand')"
      :aria-current="isActive(route.path, item) ? 'page' : undefined"
    >
      {{ item.label }}
    </RouterLink>
  </nav>
</template>
