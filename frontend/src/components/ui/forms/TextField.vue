<script setup>
defineOptions({ inheritAttrs: false })

defineProps({
  id: { type: String, required: true },
  label: { type: String, required: true },
  icon: { type: [Object, Function], default: null },
  error: { type: String, default: '' },
})

const value = defineModel({ type: String, default: '' })
</script>

<template>
  <div>
    <label :for="id" class="field-label">{{ label }}</label>
    <div class="group relative">
      <component
        :is="icon"
        v-if="icon"
        :size="20"
        aria-hidden="true"
        class="pointer-events-none absolute start-3.5 top-1/2 -translate-y-1/2 text-ink-soft group-focus-within:text-primary-hover"
      />
      <input
        :id="id"
        v-model="value"
        v-bind="$attrs"
        :aria-invalid="error ? 'true' : undefined"
        :aria-describedby="error ? `${id}-error` : undefined"
        class="field min-h-13 placeholder:text-ink-soft"
        :class="[error ? 'border-error' : 'focus:border-primary', { 'ps-11': icon }]"
      />
    </div>
    <span v-if="error" :id="`${id}-error`" class="sr-only">{{ error }}</span>
  </div>
</template>
