<script setup>
import { computed } from 'vue'
import { RouterLink } from 'vue-router'

const props = defineProps({
  variant: { type: String, default: 'primary' }, // primary | secondary | outline | accent | outline-dark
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
      {
        primary: 'bg-primary text-white hover:bg-primary-hover',
        secondary: 'bg-primary-soft text-primary-hover hover:bg-border',
        outline: 'border border-border bg-surface text-ink hover:bg-primary-soft',
        accent: 'bg-accent text-ink hover:bg-surface',
        'outline-dark': 'border border-on-dark-soft/60 text-on-dark hover:bg-dark-surface',
      }[variant],
    ]"
  >
    <slot />
  </component>
</template>
