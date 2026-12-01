<script setup>
// Pill button, minimum 48 px tall. One "primary" per screen (see styles.md).
// Renders a RouterLink with "to", an external link (new tab) with "href", otherwise a button.
import { computed } from 'vue'
import { RouterLink } from 'vue-router'

const props = defineProps({
  variant: { type: String, default: 'primary' }, // primary | secondary
  block: { type: Boolean, default: false },
  type: { type: String, default: 'button' },
  to: { type: [String, Object], default: null },
  href: { type: String, default: null },
})

const tag = computed(() => (props.to ? RouterLink : props.href ? 'a' : 'button'))
const attrs = computed(() => {
  if (props.to) return { to: props.to }
  if (props.href) return { href: props.href, target: '_blank', rel: 'noopener noreferrer' }
  return { type: props.type }
})
</script>

<template>
  <component
    :is="tag"
    v-bind="attrs"
    class="inline-flex min-h-[52px] items-center justify-center gap-2 rounded-pill px-6 text-lg font-bold transition-colors"
    :class="[
      block ? 'w-full' : '',
      variant === 'primary'
        ? 'bg-primary text-white hover:bg-primary-hover'
        : 'bg-primary-soft text-primary-hover hover:bg-border',
    ]"
  >
    <slot />
  </component>
</template>
