<script setup>
// Section heading of the public site: small spaced label, big title and a short line under it.
defineProps({
  eyebrow: { type: String, default: '' },
  titleId: { type: String, default: undefined },
  subtitle: { type: String, default: '' },
  onDark: { type: Boolean, default: false },
  level: { type: String, default: 'h2' },
})
</script>

<template>
  <div class="space-y-3">
    <p v-if="eyebrow || $slots.eyebrow" class="text-sm font-medium tracking-[0.2em] uppercase" :class="onDark ? 'text-on-dark-soft' : 'text-ink-soft'">
      <slot name="eyebrow">{{ eyebrow }}</slot>
    </p>
    <component :is="level" :id="titleId" class="text-3xl leading-tight lg:text-4xl" :class="onDark ? 'text-on-dark' : 'text-ink'">
      <slot />
    </component>
    <p v-if="subtitle || $slots.subtitle" class="text-lg" :class="onDark ? 'text-on-dark-soft' : 'text-ink-soft'">
      <slot name="subtitle">{{ subtitle }}</slot>
    </p>
  </div>
</template>
