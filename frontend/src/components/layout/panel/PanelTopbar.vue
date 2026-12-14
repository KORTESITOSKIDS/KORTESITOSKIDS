<script setup>
// Top bar for the worker and admin panels: magenta on mobile/tablet, light surface on desktop.
import { PhSignOut } from '@phosphor-icons/vue'
import { RouterLink } from 'vue-router'
import BrandLogo from '@/components/layout/BrandLogo.vue'
import StripeDivider from '@/components/layout/StripeDivider.vue'

defineProps({ userName: { type: String, required: true } })
const emit = defineEmits(['logout'])
</script>

<template>
  <header class="sticky top-0 z-30 bg-primary text-white lg:border-b lg:border-border lg:bg-surface lg:text-ink">
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-2 px-4 lg:px-8">
      <RouterLink to="/" aria-label="Ir al sitio público" class="inline-flex min-h-12 shrink-0 items-center">
        <span class="lg:hidden"><BrandLogo inverted /></span>
        <span class="hidden lg:inline-flex"><BrandLogo /></span>
      </RouterLink>
      <div class="flex min-w-0 items-center gap-2 lg:gap-4">
        <span class="min-w-0 max-w-40 truncate text-sm font-medium sm:max-w-none lg:text-ink-soft">
          <span class="hidden lg:inline">Sesión de </span>
          <span class="lg:font-semibold lg:text-ink">{{ userName }}</span>
        </span>
        <button
          type="button"
          class="inline-flex min-h-12 min-w-12 items-center justify-center gap-2 rounded-full hover:bg-primary-hover lg:rounded-pill lg:px-4 lg:font-medium lg:text-ink-soft lg:hover:bg-bg lg:hover:text-ink"
          aria-label="Salir"
          @click="emit('logout')"
        >
          <PhSignOut :size="20" aria-hidden="true" />
          <span class="hidden lg:inline">Salir</span>
        </button>
      </div>
    </div>
    <StripeDivider class="lg:hidden" />
  </header>
</template>
