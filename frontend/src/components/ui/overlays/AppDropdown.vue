<script setup>
// Reusable anchored dropdown menu: handles click-outside, Escape, route change and reduced motion.
import { onClickOutside } from '@vueuse/core'
import { AnimatePresence, motion, useReducedMotion } from 'motion-v'
import { onBeforeUnmount, ref, watch } from 'vue'
import { useRoute } from 'vue-router'

const props = defineProps({
  align: { type: String, default: 'right' }, // left | right
  widthClass: { type: String, default: 'w-72 sm:w-80' },
  maxHeightClass: { type: String, default: 'max-h-[70dvh]' },
  panelClass: { type: String, default: '' },
  label: { type: String, default: 'Menú desplegable' },
  closeOnEscape: { type: Boolean, default: true },
  closeOnClickOutside: { type: Boolean, default: true },
})

const open = defineModel('open', { type: Boolean, default: false })
const root = ref(null)
const route = useRoute()
const reducedMotion = useReducedMotion()

function close() {
  open.value = false
}

function toggle() {
  open.value = !open.value
}

function onKeydown(event) {
  if (props.closeOnEscape && event.key === 'Escape') close()
}

onClickOutside(root, () => {
  if (props.closeOnClickOutside && open.value) close()
})

watch(open, (value) => {
  if (value) document.addEventListener('keydown', onKeydown)
  else document.removeEventListener('keydown', onKeydown)
})

watch(() => route.fullPath, close)
onBeforeUnmount(() => document.removeEventListener('keydown', onKeydown))
</script>

<template>
  <div ref="root" class="relative">
    <slot name="trigger" :open="open" :toggle="toggle" :close="close" />

    <AnimatePresence>
      <motion.div
        v-if="open"
        role="dialog"
        :aria-label="label"
        :initial="reducedMotion ? false : { opacity: 0, y: -6, scale: 0.98 }"
        :animate="{ opacity: 1, y: 0, scale: 1 }"
        :exit="reducedMotion ? { opacity: 0 } : { opacity: 0, y: -4, scale: 0.98 }"
        :transition="{ duration: reducedMotion ? 0 : 0.16, ease: [0.22, 1, 0.36, 1] }"
        class="glass-panel absolute top-full z-40 mt-2.5 overflow-hidden rounded-lg border border-border"
        :class="[align === 'left' ? 'left-0 origin-top-left' : 'right-0 origin-top-right', widthClass, panelClass]"
      >
        <div class="overflow-y-auto p-4" :class="maxHeightClass" data-lenis-prevent>
          <slot :close="close" />
        </div>
      </motion.div>
    </AnimatePresence>
  </div>
</template>
