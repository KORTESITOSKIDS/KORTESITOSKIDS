<script setup>
// Category filter. "Todos" (null) also includes services without a category.
import { computed } from 'vue'

const props = defineProps({
  categories: { type: Array, required: true },
})
const selected = defineModel({ type: String, default: null })

const chips = computed(() => [{ slug: null, name: 'Todos' }, ...props.categories])
</script>

<template>
  <div
    class="no-scrollbar -mx-4 flex gap-2 overflow-x-auto px-4 lg:mx-0 lg:flex-wrap lg:px-0"
    role="group"
    aria-label="Filtrar por categoría"
  >
    <button
      v-for="chip in chips"
      :key="chip.slug ?? 'all'"
      type="button"
      class="min-h-12 shrink-0 rounded-pill px-5 font-medium transition-colors"
      :class="selected === chip.slug ? 'bg-primary text-white' : 'bg-primary-soft text-primary-hover hover:bg-border'"
      :aria-pressed="selected === chip.slug"
      @click="selected = chip.slug"
    >
      {{ chip.name }}
    </button>
  </div>
</template>
