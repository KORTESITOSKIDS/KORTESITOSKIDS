<script setup>
// On/off switch used for "active" fields in admin forms.
const model = defineModel({ type: Boolean, default: false })
defineProps({ label: { type: String, required: true } })
</script>

<template>
  <label class="flex min-h-12 cursor-pointer items-center justify-between gap-4">
    <span class="font-medium">{{ label }}</span>
    <input v-model="model" type="checkbox" role="switch" class="peer sr-only" />
    <span
      class="relative h-7 w-12 shrink-0 rounded-pill bg-field-border transition-colors peer-checked:bg-success peer-focus-visible:outline-3 peer-focus-visible:outline-ink after:absolute after:left-1 after:top-1 after:size-5 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-5"
      aria-hidden="true"
    />
  </label>
</template>
