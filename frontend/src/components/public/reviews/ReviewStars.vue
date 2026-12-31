<script setup>
// Five stars for a Google rating; the number beside them carries the meaning for screen readers.
import { PhStar } from '@phosphor-icons/vue'

defineProps({
  rating: { type: Number, required: true },
  size: { type: Number, default: 18 },
})
</script>

<template>
  <span class="inline-flex shrink-0 text-ink" aria-hidden="true">
    <PhStar v-for="n in 5" :key="n" :size="size" :weight="n <= Math.round(rating) ? 'fill' : 'regular'" />
  </span>
</template>
