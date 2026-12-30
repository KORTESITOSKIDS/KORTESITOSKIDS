<script setup>
// Radio buttons shown as cards with a title and a short hint.
const model = defineModel({ type: String, required: true })
defineProps({
  name: { type: String, required: true },
  legend: { type: String, required: true },
  options: { type: Array, required: true },
  error: { type: String, default: '' },
})
</script>

<template>
  <fieldset>
    <legend class="sr-only">{{ legend }}</legend>
    <div class="grid gap-2" :class="options.length === 3 ? 'grid-cols-3' : 'grid-cols-2'">
      <label
        v-for="option in options"
        :key="option.value"
        class="flex min-h-16 min-w-0 cursor-pointer flex-col justify-center rounded-md border-2 px-3 py-2 has-checked:border-primary has-checked:bg-primary-soft has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-ink sm:px-4"
        :class="error ? 'border-error' : 'border-border'"
      >
        <input v-model="model" type="radio" class="sr-only" :name="name" :value="option.value" :aria-invalid="error ? 'true' : undefined" :aria-describedby="error ? `${name}-error` : undefined" />
        <span class="font-semibold">{{ option.label }}</span>
        <span class="text-sm text-ink-soft">{{ option.hint }}</span>
      </label>
    </div>
    <span v-if="error" :id="`${name}-error`" class="sr-only">{{ error }}</span>
  </fieldset>
</template>
