<script setup>
import { PhTag } from '@phosphor-icons/vue'
import { VueDraggable } from 'vue-draggable-plus'

defineProps({
  animation: Number,
  group: { type: String, required: true },
  label: { type: String, default: 'Suelta aquí para dejarlo sin categoría' },
})

const emit = defineEmits(['drop'])

function onAdd({ data }) {
  if (data) emit('drop', data)
}
</script>

<template>
  <VueDraggable
    :model-value="[]"
    :group="{ name: group, put: [group] }"
    :sort="false"
    :animation="animation"
    :empty-insert-threshold="24"
    draggable=".kanban-item"
    ghost-class="kanban-drop-preview"
    class="drop-zone relative flex h-12 shrink-0 items-center justify-center gap-2 overflow-hidden rounded-pill border-2 border-dashed border-primary bg-surface font-semibold text-primary-hover transition-colors has-[.kanban-item]:bg-primary-soft"
    @add="onAdd"
  >
    <PhTag :size="20" aria-hidden="true" /> {{ label }}
  </VueDraggable>
</template>

<style scoped>
.drop-zone :deep(.kanban-item) {
  position: absolute;
  inset: 0;
  opacity: 0;
  pointer-events: none;
}
</style>
