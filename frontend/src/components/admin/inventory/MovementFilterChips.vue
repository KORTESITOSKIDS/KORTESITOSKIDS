<script setup>
// The filters in use, one chip each: a tap removes it.
import { PhX } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed } from 'vue'
import { useMovementFilters } from '@/composables/useMovementFilters'
import { formatDateShort } from '@/lib/dateTime'
import { movementType } from '@/lib/inventory'
import { useInventoryStore } from '@/stores/inventory'

const props = defineProps({ filters: { type: Object, required: true } })
const { products, authors } = storeToRefs(useInventoryStore())
const { apply, clear } = useMovementFilters()

const chips = computed(() => {
  const { product, author, type, from, to } = props.filters
  return [
    product && { key: 'product', label: 'Producto', value: products.value.find(({ sku }) => sku === product)?.name ?? product },
    author && { key: 'author', label: 'Responsable', value: authors.value.find(({ id }) => id === author)?.name ?? 'Otra persona' },
    type && { key: 'type', label: 'Tipo', value: movementType(type).label },
    from && { key: 'from', label: 'Desde', value: formatDateShort(from) },
    to && { key: 'to', label: 'Hasta', value: formatDateShort(to) },
  ].filter(Boolean)
})
</script>

<template>
  <!-- One row that slides sideways on phones, so the list keeps its space. -->
  <div v-if="chips.length" class="no-scrollbar flex items-center gap-2 max-sm:-mx-4 max-sm:overflow-x-auto max-sm:px-4 sm:flex-wrap">
    <button
      v-for="chip in chips"
      :key="chip.key"
      type="button"
      class="inline-flex min-h-11 max-w-64 shrink-0 items-center gap-1.5 rounded-pill bg-primary-soft ps-4 pe-3 text-sm font-semibold text-primary-hover transition-colors hover:bg-border sm:max-w-full"
      :aria-label="`Quitar el filtro ${chip.label}: ${chip.value}`"
      @click="apply({ [chip.key]: '' })"
    >
      <span class="shrink-0 font-medium text-ink-soft">{{ chip.label }}:</span>
      <span class="truncate">{{ chip.value }}</span>
      <PhX :size="16" weight="bold" class="shrink-0" aria-hidden="true" />
    </button>
    <button type="button" class="inline-flex min-h-11 shrink-0 items-center px-2 font-medium whitespace-nowrap text-primary-hover underline" @click="clear">Quitar filtros</button>
  </div>
</template>
