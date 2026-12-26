<script setup>
import { PhTag } from '@phosphor-icons/vue'
import { VueDraggable } from 'vue-draggable-plus'

defineProps({
  animation: Number,
})

const emit = defineEmits(['drop'])

function onAdd({ data }) {
  if (data) emit('drop', data.reference)
}
</script>

<template>
  <VueDraggable
    :model-value="[]"
    group="category-services"
    :sort="false"
    :animation="animation"
    :empty-insert-threshold="24"
    draggable=".service-card"
    ghost-class="service-drop-preview"
    class="drop-zone relative flex h-12 shrink-0 items-center justify-center gap-2 overflow-hidden rounded-pill border-2 border-dashed border-primary bg-surface font-semibold text-primary-hover transition-colors has-[.service-card]:bg-primary-soft"
    @add="onAdd"
  >
    <PhTag :size="20" aria-hidden="true" /> Suelta aquí para dejarlo sin categoría
  </VueDraggable>
</template>

<style scoped>
.drop-zone :deep(.service-card) {
  position: absolute;
  inset: 0;
  opacity: 0;
  pointer-events: none;
}
</style>
