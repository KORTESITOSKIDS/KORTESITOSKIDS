<script setup>
import { PhMinus, PhPlus } from '@phosphor-icons/vue'
import { computed } from 'vue'

const props = defineProps({
  id: { type: String, required: true },
  label: { type: String, required: true },
  min: { type: Number, default: 0 },
  error: { type: String, default: '' },
})
const model = defineModel({ type: String, default: '' })
const amount = computed(() => (/^\d+$/.test(model.value.trim()) ? Number(model.value) : null))

function step(change) {
  model.value = String(Math.max(props.min, (amount.value ?? props.min) + change))
}
</script>

<template>
  <div>
    <label :for="id" class="field-label">{{ label }}</label>
    <div class="relative">
      <button
        type="button"
        class="absolute start-1 top-1/2 grid size-11 -translate-y-1/2 place-items-center rounded-full bg-primary-soft text-primary-hover disabled:opacity-40"
        :disabled="amount !== null && amount <= min"
        :aria-label="`Restar uno a ${label.toLowerCase()}`"
        @click="step(-1)"
      >
        <PhMinus :size="18" weight="bold" aria-hidden="true" />
      </button>
      <input
        :id="id"
        v-model="model"
        inputmode="numeric"
        autocomplete="off"
        class="field min-h-13 px-14 text-center font-semibold"
        :class="error ? 'border-error' : 'focus:border-primary'"
        :aria-invalid="error ? 'true' : undefined"
        :aria-describedby="error ? `${id}-error` : undefined"
      />
      <button
        type="button"
        class="absolute end-1 top-1/2 grid size-11 -translate-y-1/2 place-items-center rounded-full bg-primary-soft text-primary-hover"
        :aria-label="`Sumar uno a ${label.toLowerCase()}`"
        @click="step(1)"
      >
        <PhPlus :size="18" weight="bold" aria-hidden="true" />
      </button>
    </div>
    <span v-if="error" :id="`${id}-error`" class="sr-only">{{ error }}</span>
  </div>
</template>
