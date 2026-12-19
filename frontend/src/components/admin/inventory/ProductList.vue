<script setup>
import { PhCaretRight, PhMagnifyingGlass, PhPackage, PhWarning } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, onMounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import AppButton from '@/components/ui/controls/AppButton.vue'
import TextField from '@/components/ui/forms/TextField.vue'
import { useToast } from '@/composables/useToast'
import { formatCOP } from '@/lib/format'
import { PRODUCT_TYPES, formatUnits, productTypeLabel } from '@/lib/inventory'
import { useInventoryStore } from '@/stores/inventory'

const store = useInventoryStore()
const { products, productsLoading: loading, productsError: error } = storeToRefs(store)
const toast = useToast()
const search = ref('')
const type = ref('all')

const filters = [{ value: 'all', label: 'Todos' }, ...PRODUCT_TYPES, { value: 'low', label: 'Bajo el mínimo' }]

const normalize = (value) => value.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase()

const visible = computed(() => {
  const term = normalize(search.value.trim())
  return products.value.filter((product) => {
    if (type.value === 'low' && !product.low) return false
    if (!['all', 'low'].includes(type.value) && product.type !== type.value) return false
    return !term || normalize(`${product.name} ${product.sku} ${product.category?.name ?? ''}`).includes(term)
  })
})

const load = () => store.loadProducts(true)

watch(error, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: load } })
})

onMounted(() => store.loadProducts())
</script>

<template>
  <section class="space-y-4" aria-labelledby="inventory-products-title">
    <h2 id="inventory-products-title" class="sr-only">Productos</h2>
    <div class="flex flex-col gap-3 md:flex-row md:items-end">
      <TextField id="inventory-search" v-model="search" class="md:flex-1" label="Buscar" :icon="PhMagnifyingGlass" placeholder="Nombre, SKU o categoría" type="search" />
      <div role="group" aria-label="Filtrar productos" class="flex flex-wrap gap-2">
        <button
          v-for="filter in filters"
          :key="filter.value"
          type="button"
          class="min-h-12 rounded-pill px-4 font-medium transition-colors"
          :class="type === filter.value ? 'bg-primary text-white' : 'bg-primary-soft text-primary-hover hover:bg-border'"
          :aria-pressed="type === filter.value"
          @click="type = filter.value"
        >
          {{ filter.label }}
        </button>
      </div>
    </div>

    <div v-if="loading && !products.length" role="status" class="space-y-2">
      <span class="sr-only">Cargando productos…</span>
      <div v-for="row in 4" :key="row" aria-hidden="true" class="flex min-h-20 items-center gap-3 rounded-md border border-border bg-surface p-4">
        <span class="size-12 shrink-0 rounded-full bg-primary-soft motion-safe:animate-pulse" />
        <div class="min-w-0 flex-1 space-y-2">
          <span class="block h-5 w-40 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
          <span class="block h-4 w-56 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
        </div>
      </div>
    </div>
    <AppButton v-else-if="error && !products.length" variant="secondary" @click="load">Reintentar</AppButton>
    <p v-else-if="!products.length" class="rounded-md border border-border bg-surface p-6 text-center text-ink-soft">
      Aún no hay productos. Crea el primero con «Nuevo producto».
    </p>
    <p v-else-if="!visible.length" class="rounded-md border border-border bg-surface p-6 text-center text-ink-soft">
      Ningún producto coincide con la búsqueda.
    </p>

    <ul v-else class="space-y-2">
      <li v-for="product in visible" :key="product.sku">
        <RouterLink
          :to="{ name: 'admin-inventory-product', params: { sku: product.sku } }"
          class="flex items-center gap-3 rounded-md border bg-surface p-3 transition-colors hover:border-primary sm:p-4"
          :class="product.low ? 'border-orange' : 'border-border'"
        >
          <span class="grid size-12 shrink-0 place-items-center rounded-full bg-primary-soft text-primary-hover" aria-hidden="true">
            <PhPackage :size="24" weight="duotone" />
          </span>
          <div class="min-w-0 flex-1">
            <p class="flex flex-wrap items-center gap-x-2 font-semibold">
              {{ product.name }}
              <span v-if="!product.active" class="rounded-pill bg-border px-2 text-sm font-medium">Retirado</span>
            </p>
            <p class="text-sm text-ink-soft">
              {{ product.sku }} · {{ product.category?.name }} · {{ productTypeLabel(product.type) }}
            </p>
          </div>
          <div class="text-right">
            <p class="flex items-center justify-end gap-1 font-semibold">
              <PhWarning v-if="product.low" :size="18" weight="fill" class="text-orange" aria-hidden="true" />
              {{ formatUnits(product.stock) }}
              <span v-if="product.low" class="sr-only">(bajo el mínimo)</span>
            </p>
            <p class="text-sm text-ink-soft">
              Mín. {{ product.min_stock }}<template v-if="product.sale_price"> · {{ formatCOP(product.sale_price) }}</template>
            </p>
          </div>
          <PhCaretRight :size="20" class="shrink-0 text-ink-soft" aria-hidden="true" />
        </RouterLink>
      </li>
    </ul>
  </section>
</template>
