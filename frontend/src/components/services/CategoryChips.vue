<script setup>
// Category filter. "Todos" (null) also includes services without a category.
import { computed } from 'vue'

const props = defineProps({
  categories: { type: Array, required: true },
})
const selected = defineModel({ type: Number, default: null })

const chips = computed(() => [{ id: null, name: 'Todos' }, ...props.categories])
</script>

<template>
  <div
    class="no-scrollbar -mx-4 flex gap-2 overflow-x-auto px-4 lg:mx-0 lg:flex-wrap lg:px-0"
    role="group"
    aria-label="Filtrar por categoría"
  >
    <button
      v-for="chip in chips"
      :key="chip.id ?? 'all'"
      type="button"
      class="min-h-12 shrink-0 rounded-pill px-5 font-medium transition-colors"
      :class="selected === chip.id ? 'bg-primary text-white' : 'bg-primary-soft text-primary-hover hover:bg-border'"
      :aria-pressed="selected === chip.id"
      @click="selected = chip.id"
    >
      {{ chip.name }}
    </button>
  </div>
</template>
