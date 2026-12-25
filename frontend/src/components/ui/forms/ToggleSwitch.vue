<script setup>
import { computed, useId } from 'vue'

// On/off switch used for "active" fields in admin forms.
const model = defineModel({ type: Boolean, default: false })
const id = useId()
const props = defineProps({
  label: { type: String, required: true },
  description: { type: String, default: '' },
  tone: { type: String, default: 'success' },
  error: { type: String, default: '' },
})
const describedBy = computed(() => [
  props.description && `${id}-description`,
  props.error && `${id}-error`,
].filter(Boolean).join(' ') || undefined)
</script>

<template>
  <label class="flex min-h-12 cursor-pointer items-center justify-between gap-4">
    <span>
      <span :id="`${id}-label`" class="block font-medium">{{ label }}</span>
      <span v-if="description" :id="`${id}-description`" class="block text-sm text-ink-soft">{{ description }}</span>
    </span>
    <input
      v-model="model"
      type="checkbox"
      role="switch"
      :aria-labelledby="`${id}-label`"
      :aria-describedby="describedBy"
      :aria-invalid="error ? 'true' : undefined"
      class="peer sr-only"
    />
    <span
      class="relative h-7 w-12 shrink-0 rounded-pill bg-field-border transition-colors peer-focus-visible:outline-3 peer-focus-visible:outline-ink after:absolute after:left-1 after:top-1 after:size-5 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-5"
      :class="tone === 'primary' ? 'peer-checked:bg-primary' : 'peer-checked:bg-success'"
      aria-hidden="true"
    />
    <span v-if="error" :id="`${id}-error`" class="sr-only">{{ error }}</span>
  </label>
</template>
