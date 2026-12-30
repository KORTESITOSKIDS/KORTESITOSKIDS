<script setup>
// Public header action pills: account button on desktop, «Reservar» pill on mobile (not on the booking page).
import { PhCalendarBlank } from '@phosphor-icons/vue'
import { computed } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { useAccountLink } from '@/composables/useAccountLink'

const route = useRoute()
const account = useAccountLink()
const onBookPage = computed(() => route.path.startsWith('/book'))
// Over the dark picture of the home page the pill is white; on the other pages, black.
const onHome = computed(() => route.name === 'home')
</script>

<template>
  <div class="pointer-events-auto flex shrink-0 items-center">
    <RouterLink
      :to="account.to"
      class="relative hidden min-h-12 items-center gap-2 overflow-hidden rounded-pill border px-5 font-bold transition-all active:scale-95 lg:inline-flex lg:px-6"
      :class="onHome ? 'border-surface bg-surface text-ink shadow-lg' : 'glass-liquid-primary border-surface/55 text-white'"
    >
      <span class="pointer-events-none absolute inset-0 rounded-pill bg-linear-to-b from-surface/20 to-transparent to-45%" aria-hidden="true" />
      <component :is="account.icon" :size="20" weight="bold" class="relative" aria-hidden="true" />
      <span class="relative">{{ account.label }}</span>
    </RouterLink>

    <RouterLink
      v-if="!route.meta.bookingBar && !onBookPage"
      to="/book"
      class="relative inline-flex min-h-12 items-center gap-2 rounded-pill px-5 font-bold shadow-lg transition-all active:scale-95 lg:hidden"
      :class="onHome ? 'bg-surface text-ink' : 'bg-primary text-surface'"
    >
      <PhCalendarBlank :size="20" aria-hidden="true" />
      <span>Reservar</span>
    </RouterLink>
  </div>
</template>
