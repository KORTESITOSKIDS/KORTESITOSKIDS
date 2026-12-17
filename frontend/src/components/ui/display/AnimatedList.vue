<script setup>
// Adapted from Vue Bits Animated List by David Haz (MIT + Commons Clause): https://vue-bits.dev/components/animated-list
import { motion, useReducedMotion } from 'motion-v'
import { computed, ref, watch } from 'vue'

const props = defineProps({
  items: { type: Array, required: true },
  animation: {
    type: String,
    default: 'pop',
    validator: (value) => ['pop', 'fade', 'slide', 'none'].includes(value),
  },
  duration: { type: Number, default: 0.28 },
  stagger: { type: Number, default: 0.04 },
  animateOnce: { type: Boolean, default: true },
  gap: { type: String, default: 'calc(var(--spacing) * 2)' },
  selectOnHover: { type: Boolean, default: false },
})

const selectedId = ref(null)
const reducedMotion = useReducedMotion()
const animations = {
  pop: { from: { opacity: 0, scale: 0.98 }, to: { opacity: 1, scale: 1 } },
  fade: { from: { opacity: 0 }, to: { opacity: 1 } },
  slide: { from: { opacity: 0, y: '8%' }, to: { opacity: 1, y: '0%' } },
}
const animation = computed(() => reducedMotion.value ? undefined : animations[props.animation])
const viewport = computed(() => ({ once: props.animateOnce, amount: 0.2 }))

function selectHoveredItem(event, id) {
  if (props.selectOnHover && event.pointerType !== 'touch') selectedId.value = id
}

watch([() => props.items, () => props.selectOnHover], () => {
  selectedId.value = null
})
</script>

<template>
  <ul class="flex flex-col" :style="{ gap }">
    <component
      :is="animation ? motion.li : 'li'"
      v-for="(item, index) in items"
      :key="item.id"
      v-bind="animation ? {
        initial: animation.from,
        whileInView: animation.to,
        inViewOptions: viewport,
        transition: { duration, delay: Math.min(index, 3) * stagger },
      } : {}"
      class="focus-within:opacity-100!"
      @pointerenter="selectHoveredItem($event, item.id)"
    >
      <slot :item="item" :selected="selectOnHover && selectedId === item.id" />
    </component>
  </ul>
</template>
