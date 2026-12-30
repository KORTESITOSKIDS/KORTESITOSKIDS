<script setup>
import { PhCaretRight, PhMagnifyingGlass } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import StockTag from '@/components/admin/inventory/StockTag.vue'
import TypeTag from '@/components/admin/inventory/TypeTag.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import Pagination from '@/components/ui/navigation/Pagination.vue'
import { useFocusRevalidation } from '@/composables/useFocusRevalidation'
import { useIsDesktop } from '@/composables/useIsDesktop'
import { useToast } from '@/composables/useToast'
import { formatCOP } from '@/lib/format'
import { UNCATEGORIZED_LABEL } from '@/lib/inventory'
import { useInventoryStore } from '@/stores/inventory'

const store = useInventoryStore()
const { productPage, productPageLoading: loading, productPageError: error, productCounts, productCountsError, productsError, productsVersion } = storeToRefs(store)
const toast = useToast()
const route = useRoute()
const router = useRouter()
const routeName = route.name
// Phones get a shorter hint, so the example fits in the bar.
const isDesktop = useIsDesktop()
const SEARCH_DELAY_MS = 300
const MAX_PAGE = 2147483647

const FILTERS = [
  { value: '', label: 'Todos', count: 'total' },
  { value: 'sale', label: 'De venta', count: 'sale' },
  { value: 'supply', label: 'Insumos del local', count: 'supply' },
  { value: 'low', label: 'Por reponer', count: 'low' },
]

// Page, search and filter live in the address, so going back and reloading keep them.
const query = computed(() => {
  const page = Number(route.query.page)
  return {
    page: Number.isInteger(page) && page >= 1 && page <= MAX_PAGE ? page : 1,
    search: typeof route.query.search === 'string' ? route.query.search.trim() : '',
    filter: FILTERS.some(({ value }) => value && value === route.query.filter) ? route.query.filter : '',
  }
})
const filtered = computed(() => Boolean(query.value.search || query.value.filter))

function apply(changes) {
  const next = { ...route.query, ...changes }
  for (const key of Object.keys(changes)) if (!next[key] || (key === 'page' && Number(next[key]) === 1)) delete next[key]
  void router.replace({ query: next })
}

// Another page of the same list keeps the rows on screen until it arrives; the server sorts and pages.
const current = computed(() => (productPage.value?.list === store.productsListKey(query.value) ? productPage.value : null))
const items = computed(() => current.value?.items ?? [])
const page = computed(() => current.value?.meta.page ?? query.value.page)
const pages = computed(() => (current.value ? Math.max(1, Math.ceil(current.value.meta.total / current.value.meta.per_page)) : 1))

const search = ref(query.value.search)
let timer = null
// The list is asked again only when the person stops typing.
watch(search, (value) => {
  clearTimeout(timer)
  if (value.trim() !== query.value.search) timer = setTimeout(() => apply({ search: value.trim(), page: undefined }), SEARCH_DELAY_MS)
})
watch(() => query.value.search, (value) => {
  if (value !== search.value.trim()) search.value = value
})
onBeforeUnmount(() => clearTimeout(timer))

const loadPage = () => store.loadProductPage(query.value)
// The tiles and the restock banner above the table still read the full list.
const loadAll = () => Promise.allSettled([loadPage(), store.loadProductCounts(), store.loadProducts()])
const refresh = () => Promise.allSettled([loadPage(), store.loadProductCounts()])

// Not while leaving: the address already belongs to the next screen.
watch(() => JSON.stringify(query.value), () => route.name === routeName && loadPage())
watch(productsVersion, refresh)
// A page past the end (a product left the filter): go to the last one.
watch(current, (value) => {
  if (value && !value.items.length && value.meta.total > 0) apply({ page: Math.ceil(value.meta.total / value.meta.per_page) })
})

// Full bar at twice the minimum, so the bar shows how far it is from restocking.
const stockLevel = ({ stock, min_stock: min }) => Math.min(100, (stock / Math.max(1, min * 2)) * 100)
const productLink = (product) => ({ name: 'admin-inventory-product', params: { sku: product.sku } })

const loadError = computed(() => error.value || productsError.value || productCountsError.value)
watch(loadError, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: loadAll } })
})

onMounted(loadAll)
useFocusRevalidation(loadAll)
</script>

<template>
  <section class="overflow-hidden rounded-md border border-border bg-surface" aria-labelledby="products-title">
    <h2 id="products-title" class="sr-only">Productos</h2>
    <div class="flex flex-col gap-3 p-4 lg:flex-row lg:items-center lg:justify-between">
      <div role="group" aria-label="Filtrar productos" class="flex flex-wrap gap-2">
        <button
          v-for="item in FILTERS"
          :key="item.value"
          type="button"
          class="min-h-12 rounded-pill px-4 font-medium"
          :class="query.filter === item.value ? 'bg-primary text-surface' : item.value === 'low' ? 'bg-error-bg text-error' : 'bg-primary-soft text-primary-hover hover:bg-border'"
          :aria-pressed="query.filter === item.value"
          @click="apply({ filter: item.value, page: undefined })"
        >
          {{ item.label }}<template v-if="productCounts"> · {{ productCounts[item.count] }}</template>
        </button>
      </div>
      <div class="relative lg:w-112 lg:shrink-0">
        <PhMagnifyingGlass :size="20" aria-hidden="true" class="pointer-events-none absolute start-4 top-1/2 -translate-y-1/2 text-ink-soft" />
        <input v-model="search" type="search" maxlength="120" aria-label="Buscar por nombre, SKU o categoría" :placeholder="isDesktop ? 'Nombre, SKU o categoría (ej.: PRD-12345678)' : 'Nombre, SKU o categoría'" class="field min-h-12 rounded-pill ps-11 placeholder:text-ink-soft focus:border-primary" />
      </div>
    </div>

    <div v-if="!current && !error" role="status" class="space-y-2 p-4 pt-0">
      <span class="sr-only">Cargando productos…</span>
      <span v-for="row in 5" :key="row" aria-hidden="true" class="block h-12 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
    </div>
    <div v-else-if="!current" class="p-4 pt-0"><AppButton variant="secondary" @click="loadAll">Reintentar</AppButton></div>
    <p v-else-if="!items.length" class="border-t border-border p-8 text-center text-ink-soft">
      {{ filtered && productCounts?.total !== 0 ? 'Ningún producto coincide con la búsqueda.' : 'Aún no hay productos. Crea el primero con «Nuevo producto».' }}
    </p>

    <template v-else>
      <table class="w-full text-left max-lg:hidden" :aria-busy="loading || undefined">
        <thead class="bg-bg text-sm text-ink-soft">
          <tr>
            <th scope="col" class="px-4 py-3 font-medium">Producto</th>
            <th scope="col" class="px-3 py-3 font-medium">Categoría</th>
            <th scope="col" class="px-3 py-3 text-right font-medium">Precio</th>
            <th scope="col" class="w-44 px-3 py-3 font-medium">Disponible</th>
            <th scope="col" class="px-3 py-3 font-medium">Estado</th>
            <th scope="col" class="px-4 py-3"><span class="sr-only">Detalle</span></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="product in items" :key="product.sku" class="relative border-t border-border hover:bg-primary-soft/50" :class="{ 'bg-error-bg/40': product.low }">
            <th scope="row" class="px-4 py-3 font-semibold">
              <RouterLink :to="productLink(product)" class="after:absolute after:inset-0 focus-visible:outline-none focus-visible:after:outline-3 focus-visible:after:-outline-offset-3 focus-visible:after:outline-ink">{{ product.name }}</RouterLink>
              <span class="mt-0.5 flex items-center gap-2 text-xs font-normal text-ink-soft"><TypeTag :type="product.type" /> <span><span class="font-medium">SKU:</span> {{ product.sku }}</span></span>
            </th>
            <td class="px-3 py-3">{{ product.category?.name ?? UNCATEGORIZED_LABEL }}</td>
            <td class="px-3 py-3 text-right whitespace-nowrap">
              <span class="block font-semibold">{{ product.sale_price ? formatCOP(product.sale_price) : 'No se vende' }}</span>
              <span class="block text-xs text-ink-soft">Compra {{ formatCOP(product.purchase_price) }}</span>
            </td>
            <td class="px-3 py-3">
              <span class="flex items-baseline justify-between gap-2"><strong class="text-lg" :class="{ 'text-error': product.low }">{{ product.stock }}</strong><span class="text-xs text-ink-soft">mín. {{ product.min_stock }}</span></span>
              <span class="mt-1 block h-1.5 overflow-hidden rounded-pill bg-border" aria-hidden="true">
                <span class="block h-full rounded-pill" :class="product.low ? 'bg-error' : 'bg-success'" :style="{ width: `${stockLevel(product)}%` }" />
              </span>
            </td>
            <td class="px-3 py-3"><StockTag :product="product" /></td>
            <td class="px-4 py-3 text-right text-sm font-medium text-primary-hover"><span class="inline-flex items-center gap-1">Ver <PhCaretRight :size="16" aria-hidden="true" /></span></td>
          </tr>
        </tbody>
      </table>

      <ul class="lg:hidden" :aria-busy="loading || undefined">
        <li v-for="product in items" :key="product.sku" class="border-t border-border" :class="{ 'bg-error-bg/40': product.low }">
          <RouterLink :to="productLink(product)" class="block space-y-2 p-4">
            <span class="flex items-start justify-between gap-3">
              <span class="min-w-0">
                <span class="block font-semibold wrap-anywhere">{{ product.name }}</span>
                <span class="block text-sm text-ink-soft">{{ product.category?.name ?? UNCATEGORIZED_LABEL }} · <span class="font-medium">SKU:</span> {{ product.sku }}</span>
              </span>
              <StockTag :product="product" />
            </span>
            <span class="flex flex-wrap items-center justify-between gap-2 text-sm">
              <TypeTag :type="product.type" />
              <span>{{ product.sale_price ? formatCOP(product.sale_price) : `Compra ${formatCOP(product.purchase_price)}` }}</span>
              <span><strong class="text-base" :class="{ 'text-error': product.low }">{{ product.stock }}</strong> de {{ product.min_stock }} mínimas</span>
            </span>
          </RouterLink>
        </li>
      </ul>
      <Pagination class="border-t border-border py-3" :page="page" :pages="pages" label="Páginas de productos" :busy="loading" @change="apply({ page: $event })" />
    </template>
  </section>
</template>
