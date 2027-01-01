<script setup>
// Five stars for a Google rating, to the nearest half; the number beside them carries the meaning for screen readers.
import { PhStar, PhStarHalf } from '@phosphor-icons/vue'
import { computed } from 'vue'
import { starShapes } from '@/lib/reviews'

const props = defineProps({
  rating: { type: Number, required: true },
  size: { type: Number, default: 18 },
})

const shapes = computed(() => starShapes(props.rating))
</script>

<template>
  <span class="inline-flex shrink-0" aria-hidden="true">
    <span v-for="(shape, n) in shapes" :key="n" class="relative inline-flex">
      <!-- Empty stars in a darker outline: gold on white alone is too faint. -->
      <PhStar :size="size" :weight="shape === 'full' ? 'fill' : 'regular'" :class="shape === 'full' ? 'text-star' : 'text-field-border'" />
      <PhStarHalf v-if="shape === 'half'" :size="size" weight="fill" class="absolute inset-0 text-star" />
    </span>
  </span>
</template>
