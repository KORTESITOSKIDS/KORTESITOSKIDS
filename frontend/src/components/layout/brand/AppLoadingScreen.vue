<script setup>
// Branded transition loading screen: Option 1 (primary + inverted sticker logo) by default, soft variant optional.
import { motion, useReducedMotion } from 'motion-v'
import { computed } from 'vue'
import BrandLogo from '@/components/layout/brand/BrandLogo.vue'

const props = defineProps({
  open: { type: Boolean, default: false },
  title: { type: String, default: 'Cargando Kortesitos Kids…' },
  subtitle: { type: String, default: '' },
  variant: { type: String, default: 'primary' }, // primary | soft
  showBar: { type: Boolean, default: true },
})

const reducedMotion = useReducedMotion()
const isPrimary = computed(() => props.variant !== 'soft')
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
        class="fixed inset-0 z-60 grid place-items-center px-6 text-center"
        :class="isPrimary ? 'bg-primary text-white' : 'bg-primary-soft text-ink'"
      >
        <div class="flex max-w-sm flex-col items-center">
          <motion.div
            :animate="reducedMotion ? { y: 0 } : { y: [0, -4, 0] }"
            :transition="reducedMotion ? { duration: 0 } : { duration: 2.2, repeat: Infinity, ease: 'easeInOut' }"
          >
            <BrandLogo :inverted="isPrimary" class="origin-center scale-125 sm:scale-150" />
          </motion.div>

          <div
            v-if="showBar"
            class="mt-8 h-2 w-48 overflow-hidden rounded-pill"
            :class="isPrimary ? 'bg-white/25' : 'bg-surface'"
            aria-hidden="true"
          >
            <div class="loading-bar h-full rounded-pill" :class="isPrimary ? 'bg-white' : 'bg-primary'" />
          </div>

          <p class="mt-5 text-xl font-bold">{{ title }}</p>
          <p v-if="subtitle" class="mt-1 text-sm" :class="isPrimary ? 'text-white/90' : 'text-ink-soft'">
            {{ subtitle }}
          </p>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
