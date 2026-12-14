<script setup>
// Adapted from BellToggle by Vue Bits (MIT + Commons Clause, © David Haz).
import { PhBell } from '@phosphor-icons/vue'
import { motion, useReducedMotion } from 'motion-v'
import { onBeforeUnmount, ref } from 'vue'

const RING_MS = 550

defineProps({
  active: { type: Boolean, default: false },
  activeLabel: { type: String, default: 'Avisos activados' },
  inactiveLabel: { type: String, default: 'Activar avisos' },
  disabled: { type: Boolean, default: false },
})

const emit = defineEmits(['toggle'])
const reducedMotion = useReducedMotion()
const ringing = ref(false)
let ringTimer = null

function onClick() {
  if (!reducedMotion.value) {
    ringing.value = true
    clearTimeout(ringTimer)
    ringTimer = setTimeout(() => (ringing.value = false), RING_MS)
  }
  emit('toggle')
}

onBeforeUnmount(() => clearTimeout(ringTimer))
</script>

<template>
  <button
    type="button"
    :aria-pressed="active"
    :disabled="disabled"
    class="inline-flex min-h-12 items-center gap-2.5 rounded-pill px-5 font-semibold transition-colors disabled:opacity-50"
    :class="active ? 'bg-primary text-surface hover:bg-primary-hover' : 'bg-primary-soft text-primary-hover hover:bg-primary/15'"
    @click="onClick"
  >
    <motion.span
      class="inline-flex origin-top"
      :animate="ringing ? { rotate: [0, -18, 16, -12, 8, 0] } : { rotate: 0 }"
      :transition="{ duration: 0.5, ease: 'easeInOut' }"
    >
      <PhBell :size="20" :weight="active ? 'fill' : 'regular'" aria-hidden="true" />
    </motion.span>
    <span>{{ active ? activeLabel : inactiveLabel }}</span>
  </button>
</template>
