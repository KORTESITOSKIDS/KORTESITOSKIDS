<script setup>
import { PhCopy } from '@phosphor-icons/vue'
import { REFERENCE_COPIED, REFERENCE_COPY_FAILED, useToast } from '@/composables/useToast'

const props = defineProps({
  reference: { type: String, required: true },
})

const toast = useToast()

async function copy() {
  try {
    await navigator.clipboard.writeText(props.reference)
    toast.success(REFERENCE_COPIED)
  } catch {
    toast.error(REFERENCE_COPY_FAILED)
  }
}
</script>

<template>
  <span class="inline-flex min-w-0 items-center gap-1.5">
    <span class="truncate">Ref. {{ reference }}</span>
    <button
      type="button"
      class="relative z-1 inline-grid size-6 shrink-0 place-items-center rounded-pill bg-primary-soft text-primary-hover transition-colors before:absolute before:-inset-3 hover:bg-border focus-visible:outline-3 focus-visible:outline-ink"
      :aria-label="`Copiar la referencia ${reference}`"
      @click="copy"
    >
      <PhCopy :size="14" aria-hidden="true" />
    </button>
  </span>
</template>
