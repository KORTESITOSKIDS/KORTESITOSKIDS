<script setup>
// Copies a value and confirms it with a toast; the icon turns into a check for a moment.
import { PhCheck, PhCopy } from '@phosphor-icons/vue'
import { onBeforeUnmount, ref } from 'vue'
import { COPY_FAILED, useToast } from '@/composables/useToast'

const props = defineProps({
  value: { type: String, required: true },
  label: { type: String, required: true }, // «Copiar correo»
  message: { type: String, required: true }, // toast after copying
})

const toast = useToast()
const copied = ref(false)
let timer = null

async function copy() {
  try {
    await navigator.clipboard.writeText(props.value)
  } catch {
    toast.error(COPY_FAILED)
    return
  }
  toast.success(props.message)
  copied.value = true
  clearTimeout(timer)
  timer = setTimeout(() => (copied.value = false), 2000)
}

onBeforeUnmount(() => clearTimeout(timer))
</script>

<template>
  <button
    type="button"
    :aria-label="label"
    :title="label"
    class="grid size-12 shrink-0 place-items-center rounded-pill bg-primary-soft transition-colors hover:bg-primary-soft sm:bg-transparent"
    :class="copied ? 'text-success' : 'text-primary-hover'"
    @click="copy"
  >
    <PhCheck v-if="copied" :size="20" weight="bold" aria-hidden="true" />
    <PhCopy v-else :size="20" aria-hidden="true" />
  </button>
</template>
