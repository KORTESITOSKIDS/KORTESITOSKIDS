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
  <span class="inline-flex shrink-0 text-star" aria-hidden="true">
    <span v-for="(shape, n) in shapes" :key="n" class="relative inline-flex">
      <PhStar :size="size" :weight="shape === 'full' ? 'fill' : 'regular'" />
      <PhStarHalf v-if="shape === 'half'" :size="size" weight="fill" class="absolute inset-0" />
    </span>
  </span>
</template>
