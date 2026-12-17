<script setup>
// Previous and next buttons of AppCarousel.
import { PhCaretLeft, PhCaretRight } from '@phosphor-icons/vue'

defineProps({
  canPrev: { type: Boolean, default: false },
  canNext: { type: Boolean, default: false },
  prevLabel: { type: String, required: true },
  nextLabel: { type: String, required: true },
})
defineEmits(['prev', 'next'])

const buttonClass = 'grid size-12 place-items-center rounded-full border border-border bg-surface text-ink transition-opacity disabled:opacity-40'
</script>

<template>
  <div class="flex shrink-0 gap-2">
    <button type="button" :class="buttonClass" :disabled="!canPrev" :aria-label="prevLabel" @click="$emit('prev')">
      <PhCaretLeft :size="22" aria-hidden="true" />
    </button>
    <button type="button" :class="buttonClass" :disabled="!canNext" :aria-label="nextLabel" @click="$emit('next')">
      <PhCaretRight :size="22" aria-hidden="true" />
    </button>
  </div>
</template>
