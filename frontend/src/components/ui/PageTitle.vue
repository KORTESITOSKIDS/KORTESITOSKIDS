<script setup>
defineProps({
  title: { type: String, required: true },
  subtitle: { type: String, default: '' },
})
</script>

<template>
  <div class="flex flex-wrap items-end justify-between gap-4">
    <div>
      <h1 class="text-2xl text-primary lg:text-3xl">{{ title }}</h1>
      <p v-if="subtitle" class="text-ink-soft">{{ subtitle }}</p>
    </div>
    <slot />
  </div>
</template>
