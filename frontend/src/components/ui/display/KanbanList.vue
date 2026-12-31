<script setup>
import { computed } from 'vue'
import { VueDraggable } from 'vue-draggable-plus'

const props = defineProps({
  items: { type: Array, required: true },
  itemKey: { type: String, required: true },
  group: { type: String, required: true },
  draggable: Boolean,
  dropDisabled: Boolean,
  animation: Number,
  emptyMessage: { type: String, required: true },
})

const emit = defineEmits(['drop', 'drag-start', 'drag-end'])
const groupOptions = computed(() => ({ name: props.group, put: props.dropDisabled ? false : [props.group] }))

function onDrop({ data }) {
  if (data && !props.dropDisabled) emit('drop', data)
}

function onStart({ item }) {
  emit('drag-start', props.items.find((entry) => String(entry[props.itemKey]) === item.dataset.kanbanItem))
}
</script>

<template>
  <div class="relative">
    <VueDraggable
      :model-value="items"
      :group="groupOptions"
      :sort="false"
      :disabled="!draggable"
      :animation="animation"
      :empty-insert-threshold="16"
      fallback-on-body
      handle=".kanban-handle"
      draggable=".kanban-item"
      ghost-class="kanban-drop-preview"
      role="list"
      class="relative z-10 grid min-h-20 content-start gap-2"
      @add="onDrop"
      @start="onStart"
      @end="emit('drag-end')"
    >
      <div v-for="item in items" :key="item[itemKey]" role="listitem" class="kanban-item min-w-0 rounded-sm" :data-kanban-item="item[itemKey]">
        <slot :item="item" />
      </div>
    </VueDraggable>
    <p v-if="!items.length" class="pointer-events-none absolute inset-0 grid place-items-center rounded-sm border border-dashed border-border px-2 text-center text-sm text-ink-soft">
      {{ emptyMessage }}
    </p>
  </div>
</template>

<style scoped>
.kanban-drop-preview {
  outline: 1px dashed var(--color-primary);
  background-color: var(--color-primary-soft);
  opacity: 0.65;
}
</style>
