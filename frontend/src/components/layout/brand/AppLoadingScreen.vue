<script setup>
// Full-screen brand transition overlay used during auth changes and zone switches.
import BrandLogo from '@/components/layout/brand/BrandLogo.vue'

defineProps({
  open: { type: Boolean, default: false },
  title: { type: String, default: 'Cargando Kortesitos Kids…' },
  subtitle: { type: String, default: '' },
})
</script>

<template>
  <Teleport to="body">
    <Transition
      appear
      enter-active-class="motion-safe:transition-opacity motion-safe:duration-200"
      enter-from-class="motion-safe:opacity-0"
      leave-active-class="motion-safe:transition-opacity motion-safe:duration-200"
      leave-to-class="motion-safe:opacity-0"
    >
      <div
        v-if="open"
        role="status"
        aria-live="polite"
        aria-busy="true"
        class="fixed inset-0 z-60 grid place-items-center bg-primary px-6 text-center text-white"
      >
        <div class="flex max-w-sm flex-col items-center">
          <div class="loading-logo">
            <BrandLogo inverted class="origin-center scale-125 sm:scale-150" />
          </div>

          <div class="mt-8 h-2 w-48 overflow-hidden rounded-pill bg-white/25" aria-hidden="true">
            <div class="loading-bar h-full rounded-pill bg-white" />
          </div>

          <p class="mt-5 text-xl font-bold">{{ title }}</p>
          <p v-if="subtitle" class="mt-1 text-sm text-white/90">{{ subtitle }}</p>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
