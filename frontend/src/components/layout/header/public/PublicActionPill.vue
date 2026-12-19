<script setup>
// Public header action pills: primary Liquid Glass account CTA on desktop, quick booking pill on mobile.
import { PhCalendarBlank } from '@phosphor-icons/vue'
import { computed } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { useAccountLink } from '@/composables/useAccountLink'

const route = useRoute()
const account = useAccountLink()
const onBookPage = computed(() => route.path.startsWith('/book'))
</script>

<template>
  <div class="pointer-events-auto flex shrink-0 items-center">
    <RouterLink
      :to="account.to"
      class="glass-liquid-primary relative hidden min-h-12 items-center gap-2 overflow-hidden rounded-pill border border-surface/55 px-5 font-bold text-white transition-all active:scale-95 lg:inline-flex lg:px-6"
    >
      <span class="pointer-events-none absolute inset-0 rounded-pill bg-linear-to-b from-surface/20 to-transparent to-45%" aria-hidden="true" />
      <component :is="account.icon" :size="20" weight="bold" class="relative" aria-hidden="true" />
      <span class="relative">{{ account.label }}</span>
    </RouterLink>

    <RouterLink
      v-if="!route.meta.bookingBar"
      to="/book"
      :aria-current="onBookPage ? 'page' : undefined"
      class="glass-liquid relative inline-flex min-h-12 items-center gap-1.5 overflow-hidden rounded-pill border border-surface/90 px-3.5 font-bold text-primary-hover transition-all active:scale-95 lg:hidden"
      :class="onBookPage ? 'ring-2 ring-primary/30' : ''"
    >
      <span
        class="pointer-events-none absolute inset-0 rounded-pill"
        :class="onBookPage ? 'bg-primary-soft/85' : 'bg-linear-to-b from-surface/35 to-transparent to-45%'"
        aria-hidden="true"
      />
      <PhCalendarBlank :size="18" :weight="onBookPage ? 'fill' : 'bold'" class="relative" aria-hidden="true" />
      <span class="relative text-sm">Reservar</span>
    </RouterLink>
  </div>
</template>
