<script setup>
// Finds one movement by its serial; on phones the search button sits inside the field.
import { PhMagnifyingGlass } from '@phosphor-icons/vue'
import { nextTick, ref, useId, watch } from 'vue'
import { useMovementFilters } from '@/composables/useMovementFilters'
import { useToast } from '@/composables/useToast'
import { isUuid } from '@/lib/inventory'

const props = defineProps({ value: { type: String, default: '' } })
const id = useId()
const toast = useToast()
const { apply } = useMovementFilters()
const input = ref(null)
const search = ref('')
const error = ref('')

watch(() => props.value, (value) => {
  search.value = value
  error.value = ''
}, { immediate: true })

// One toast; the field keeps the red border, the focus and its text for screen readers.
async function submit() {
  const value = search.value.trim().toLowerCase()
  if (value && !isUuid(value)) {
    error.value = 'Escribe un serial completo y válido.'
    toast.error(error.value)
    await nextTick()
    input.value?.focus()
    return
  }
  error.value = ''
  if (value !== props.value) apply({ movement_id: value }, 'push')
}
</script>

<template>
  <form class="relative flex min-w-0 flex-1 gap-2 sm:max-w-xl" role="search" novalidate @submit.prevent="submit">
    <div class="group relative min-w-0 flex-1">
      <label :for="id" class="sr-only">Buscar por serial de movimiento</label>
      <PhMagnifyingGlass :size="20" aria-hidden="true" class="pointer-events-none absolute start-3.5 top-1/2 -translate-y-1/2 text-ink-soft group-focus-within:text-primary-hover max-sm:hidden" />
      <input
        :id="id"
        ref="input"
        v-model="search"
        type="search"
        placeholder="Buscar serial"
        autocomplete="off"
        spellcheck="false"
        :aria-invalid="error ? 'true' : undefined"
        :aria-describedby="error ? `${id}-error` : undefined"
        class="field min-h-13 pe-13 placeholder:text-ink-soft sm:ps-11 sm:pe-3.5"
        :class="error ? 'border-error' : 'focus:border-primary'"
        @input="error = ''"
      />
      <span v-if="error" :id="`${id}-error`" class="sr-only">{{ error }}</span>
    </div>
    <button
      type="submit"
      class="grid shrink-0 place-items-center rounded-pill bg-primary-soft font-bold text-primary-hover transition-colors hover:bg-border max-sm:absolute max-sm:end-1 max-sm:top-1/2 max-sm:size-11 max-sm:-translate-y-1/2 sm:min-h-[52px] sm:px-6 sm:text-lg"
    >
      <PhMagnifyingGlass :size="20" aria-hidden="true" class="sm:hidden" />
      <span class="max-sm:sr-only">Buscar</span>
    </button>
  </form>
</template>
