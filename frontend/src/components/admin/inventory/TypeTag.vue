<script setup>
import { productTypeLabel } from '@/lib/inventory'

defineProps({ type: { type: String, required: true } })
</script>

<template>
  <span class="inline-flex rounded-pill px-2.5 py-0.5 text-sm font-medium" :class="type === 'sale' ? 'bg-primary-soft text-primary-hover' : 'bg-sky/15 text-ink'">{{ productTypeLabel(type) }}</span>
</template>
