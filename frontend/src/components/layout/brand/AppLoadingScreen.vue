<script setup>
// Full-screen brand transition overlay used during auth changes and zone switches: black, the Ko, a bar and a message.
import logoKo from '@/assets/image/brand/logo-ko.svg'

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
        class="fixed inset-0 z-60 grid place-items-center bg-dark px-6 text-center text-on-dark"
      >
        <div class="flex max-w-sm flex-col items-center">
          <div class="loading-logo rounded-pill bg-dark-border p-1.5">
            <img :src="logoKo" alt="" width="96" height="96" class="size-24" />
          </div>

          <div class="mt-8 h-2 w-48 overflow-hidden rounded-pill bg-dark-border" aria-hidden="true">
            <div class="loading-bar h-full rounded-pill bg-on-dark" />
          </div>

          <p class="mt-5 text-lg font-bold">{{ title }}</p>
          <p v-if="subtitle" class="mt-1 text-sm text-on-dark-soft">{{ subtitle }}</p>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
