<script setup>
// Average stars plus the number (the number carries the meaning; stars are visual).
import { PhStar } from '@phosphor-icons/vue'
import { computed } from 'vue'

const props = defineProps({
  rating: { type: Object, required: true }, // { average, count, isPublic }
  showAlways: { type: Boolean, default: false }, // admin sees it even with few ratings
})

const visible = computed(() => props.rating.isPublic || (props.showAlways && props.rating.count))
const value = computed(() => props.rating.average.toLocaleString('es-CO', { minimumFractionDigits: 1 }))
const label = computed(() => `${value.value} de 5 estrellas, ${props.rating.count} opiniones`)
</script>

<template>
  <span v-if="visible" class="inline-flex items-center gap-1.5" :aria-label="label" role="img">
    <span class="flex text-star" aria-hidden="true">
      <PhStar v-for="n in 5" :key="n" :size="18" :weight="n <= Math.round(rating.average) ? 'fill' : 'regular'" />
    </span>
    <span class="font-semibold text-ink" aria-hidden="true">{{ value }}</span>
    <span class="text-sm text-ink-soft" aria-hidden="true">· {{ rating.count }} opiniones</span>
  </span>
  <span v-else class="inline-block rounded-pill bg-aqua px-3 py-0.5 text-sm font-medium text-ink">Nuevo en el equipo</span>
</template>
