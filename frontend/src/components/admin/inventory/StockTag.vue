<script setup>
import { PhArrowDown, PhCheck } from '@phosphor-icons/vue'

defineProps({ product: { type: Object, required: true } })
</script>

<template>
  <span v-if="!product.active" class="inline-flex rounded-pill bg-border px-2.5 py-0.5 text-sm font-medium">Retirado</span>
  <span v-else class="inline-flex items-center gap-1 rounded-pill px-2.5 py-0.5 text-sm font-medium whitespace-nowrap" :class="product.low ? 'bg-error-bg text-error' : 'bg-success-bg text-success'">
    <component :is="product.low ? PhArrowDown : PhCheck" :size="14" weight="bold" aria-hidden="true" />
    {{ product.low ? 'Por reponer' : 'Suficiente' }}
  </span>
</template>
