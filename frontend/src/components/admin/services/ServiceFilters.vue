<script setup>
import { PhCaretDown, PhEye, PhEyeSlash, PhMagnifyingGlass, PhStar, PhTag } from '@phosphor-icons/vue'
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { UNCATEGORIZED } from '@/stores/service'

const props = defineProps({
  query: { type: Object, required: true },
  counts: { type: Object, default: null },
  categories: { type: Array, required: true },
})
const emit = defineEmits(['change'])

const SEARCH_DELAY_MS = 300
const search = ref(props.query.search)
let timer = null

const states = computed(() => [
  { value: '', label: 'Todos', count: props.counts?.total },
  { value: 'visible', label: 'Visibles', icon: PhEye, count: props.counts?.visible },
  { value: 'hidden', label: 'Ocultos', icon: PhEyeSlash, count: props.counts?.hidden },
  { value: 'featured', label: 'Destacados', icon: PhStar, count: props.counts?.featured },
])

// The list is asked again only when the person stops typing.
watch(search, (value) => {
  clearTimeout(timer)
  if (value !== props.query.search) timer = setTimeout(() => emit('change', { search: value }), SEARCH_DELAY_MS)
})
watch(() => props.query.search, (value) => {
  if (value !== search.value) search.value = value
})
onBeforeUnmount(() => clearTimeout(timer))
</script>

<template>
  <div class="flex flex-col gap-3 lg:flex-row lg:flex-wrap lg:items-center lg:justify-between">
    <div class="flex gap-2 max-lg:order-last max-lg:-mx-4 max-lg:overflow-x-auto max-lg:px-4 lg:flex-wrap" role="group" aria-label="Filtrar por estado">
      <button
        v-for="state in states"
        :key="state.value"
        type="button"
        class="inline-flex min-h-12 shrink-0 items-center gap-1.5 rounded-pill border px-4 font-medium transition-colors"
        :class="query.status === state.value ? 'border-primary bg-primary text-surface' : 'border-border bg-surface text-ink hover:border-primary'"
        :aria-pressed="query.status === state.value"
        @click="emit('change', { status: state.value })"
      >
        <component
          :is="state.icon"
          v-if="state.icon"
          :size="16"
          :weight="state.value === 'featured' ? 'fill' : 'regular'"
          :class="{ 'text-star': state.value === 'featured' && query.status !== 'featured' }"
          aria-hidden="true"
        />
        {{ state.label }}<template v-if="state.count != null"> · {{ state.count }}</template>
      </button>
    </div>
    <div class="flex gap-2">
      <label class="flex min-h-12 min-w-0 flex-1 items-center gap-2 rounded-pill border border-field-border bg-surface px-4 text-ink-soft focus-within:outline-3 focus-within:outline-ink sm:w-72 sm:flex-none lg:w-64">
        <PhMagnifyingGlass :size="18" class="shrink-0" aria-hidden="true" />
        <span class="sr-only">Buscar servicios</span>
        <input
          v-model="search"
          type="search"
          maxlength="120"
          placeholder="Nombre o referencia"
          class="min-w-0 flex-1 bg-transparent text-ink outline-none placeholder:text-ink-soft"
        />
      </label>
      <label class="relative w-32 shrink-0 sm:w-56 lg:w-52">
        <span class="sr-only">Filtrar por categoría</span>
        <PhTag :size="18" class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-ink-soft" aria-hidden="true" />
        <select
          class="field appearance-none truncate rounded-pill pr-9 pl-10"
          :value="query.category"
          @change="emit('change', { category: $event.target.value })"
        >
          <option value="">Todas</option>
          <option :value="UNCATEGORIZED">Sin categoría</option>
          <option v-for="category in categories" :key="category.slug" :value="category.slug">{{ category.name }}</option>
        </select>
        <PhCaretDown :size="16" class="pointer-events-none absolute top-1/2 right-4 -translate-y-1/2 text-ink" aria-hidden="true" />
      </label>
    </div>
  </div>
</template>
