<script setup>
import { PhCaretLeft, PhCaretRight } from '@phosphor-icons/vue'

defineProps({
  page: { type: Number, required: true },
  pages: { type: Number, required: true },
  label: { type: String, required: true }, // "Páginas de productos"
  busy: { type: Boolean, default: false },
})
defineEmits(['change'])
</script>

<template>
  <nav v-if="pages > 1" class="flex items-center justify-center gap-3" :aria-label="label">
    <button type="button" class="grid size-12 place-items-center rounded-full bg-primary-soft text-primary-hover disabled:opacity-40" :disabled="page <= 1 || busy" aria-label="Página anterior" @click="$emit('change', page - 1)">
      <PhCaretLeft :size="20" aria-hidden="true" />
    </button>
    <span aria-live="polite">Página {{ page }} de {{ pages }}</span>
    <button type="button" class="grid size-12 place-items-center rounded-full bg-primary-soft text-primary-hover disabled:opacity-40" :disabled="page >= pages || busy" aria-label="Página siguiente" @click="$emit('change', page + 1)">
      <PhCaretRight :size="20" aria-hidden="true" />
    </button>
  </nav>
</template>
