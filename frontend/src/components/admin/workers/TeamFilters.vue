<script setup>
// Search and one row of filter chips: everyone, the admins or the workers of one type.
import { PhMagnifyingGlass } from '@phosphor-icons/vue'

const search = defineModel('search', { type: String, default: '' })
const filter = defineModel('filter', { type: String, default: '' })

defineProps({
  chips: { type: Array, required: true },
})

const chipClass = (active) => (active ? 'bg-primary text-surface' : 'bg-primary-soft text-primary-hover hover:bg-border')
</script>

<template>
  <div class="space-y-3 lg:flex lg:items-center lg:gap-3 lg:space-y-0">
    <div class="relative lg:w-72 lg:shrink-0">
      <label for="team-search" class="sr-only">Buscar por nombre o correo</label>
      <PhMagnifyingGlass
        :size="20"
        class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-ink-soft"
        aria-hidden="true"
      />
      <input
        id="team-search"
        v-model="search"
        type="search"
        autocomplete="off"
        class="field rounded-pill pl-11"
        placeholder="Buscar por nombre o correo"
      />
    </div>

    <div
      class="no-scrollbar -mx-4 flex gap-2 overflow-x-auto px-4 lg:mx-0 lg:min-w-0 lg:flex-1 lg:flex-wrap lg:px-0"
      role="group"
      aria-label="Filtrar el equipo"
    >
      <button
        v-for="chip in chips"
        :key="chip.value || 'all'"
        type="button"
        class="inline-flex min-h-12 shrink-0 items-center gap-2 rounded-pill pr-2 pl-4 font-medium transition-colors"
        :class="chipClass(filter === chip.value)"
        :aria-pressed="filter === chip.value"
        @click="filter = chip.value"
      >
        {{ chip.label }}
        <span class="grid h-7 min-w-7 place-items-center rounded-pill bg-surface px-2 text-sm font-semibold text-primary-hover">
          {{ chip.count }}
        </span>
      </button>
    </div>
  </div>
</template>
