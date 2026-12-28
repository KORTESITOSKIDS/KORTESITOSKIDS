<script setup>
// A code with its label and a button to copy it (SKU, serial…).
import { computed } from 'vue'
import { PhCopy } from '@phosphor-icons/vue'
import { useToast } from '@/composables/useToast'

const props = defineProps({
  label: { type: String, required: true },
  value: { type: String, required: true },
  short: { type: Boolean, default: false }, // one line, cut with an ellipsis
})
const toast = useToast()
// Mid-sentence: "serial" in lowercase, an acronym like "SKU" as is.
const named = computed(() => (props.label === props.label.toUpperCase() ? props.label : props.label.toLowerCase()))

async function copy() {
  try {
    await navigator.clipboard.writeText(props.value)
    toast.success(`${props.label} copiado.`)
  } catch {
    toast.error(`No se pudo copiar el ${named.value}. Selecciónalo y cópialo a mano.`)
  }
}
</script>

<template>
  <span class="inline-flex max-w-full min-w-0 items-center gap-1.5 text-xs text-ink-soft">
    <span class="shrink-0 font-medium uppercase">{{ label }}:</span>
    <span class="min-w-0 tabular-nums" :class="short ? 'truncate' : 'wrap-anywhere'" :title="value">{{ value }}</span>
    <button
      type="button"
      class="relative z-10 grid size-8 shrink-0 place-items-center rounded-pill bg-primary-soft text-primary-hover hover:bg-border"
      :aria-label="`Copiar ${named} ${value}`"
      @click.stop="copy"
    >
      <PhCopy :size="14" aria-hidden="true" />
    </button>
  </span>
</template>
