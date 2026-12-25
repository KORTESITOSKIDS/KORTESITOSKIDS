<script setup>
// Inventory categories as columns: drag a product with the mouse, or use "Mover" anywhere.
import { PhPlus } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import CategoryColumn from '@/components/admin/inventory/CategoryColumn.vue'
import CategoryEditSheet from '@/components/admin/inventory/CategoryEditSheet.vue'
import MoveProductSheet from '@/components/admin/inventory/MoveProductSheet.vue'
import ProductSheet from '@/components/admin/inventory/ProductSheet.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import { useToast } from '@/composables/useToast'
import { useInventoryStore } from '@/stores/inventory'

const store = useInventoryStore()
const { categories, categoriesLoading, categoriesError, products, productsReady, productsError, moving } = storeToRefs(store)
const toast = useToast()
const dragging = ref(null)
const choosing = ref(null)
const editing = ref(undefined) // undefined: closed · null: new category
const deletingFirst = ref(false) // the trash opens the sheet on its delete step
const editingProduct = ref(null)
const desktopMedia = window.matchMedia('(min-width: 64rem) and (pointer: fine)')
const desktop = ref(desktopMedia.matches)
const updateMedia = () => (desktop.value = desktopMedia.matches)

const ready = computed(() => productsReady.value && (categories.value.length > 0 || !categoriesLoading.value))
const error = computed(() => categoriesError.value || productsError.value)
const columns = computed(() => categories.value.map((category) => ({
  category,
  products: products.value.filter((product) => product.category?.slug === category.slug),
})))
const sheet = (target, closed) => computed({
  get: () => target.value !== closed,
  set: (open) => {
    if (!open) target.value = closed
  },
})
const moveOpen = sheet(choosing, null)
const editOpen = sheet(editing, undefined)
const productOpen = sheet(editingProduct, null)

function openCategory(category, remove = false) {
  deletingFirst.value = remove
  editing.value = category
}

async function move(product, target) {
  choosing.value = null
  dragging.value = null
  try {
    const result = await store.moveProduct(product.sku, target)
    if (!result) return
    toast.success(result.message, { action: { label: 'Deshacer', onClick: () => void move(result.product, result.from) } })
  } catch (cause) {
    toast.error(cause.message)
  }
}

const retry = () => Promise.all([store.loadCategories(true), store.loadProducts(true)])

watch(error, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: retry } })
})

onMounted(() => {
  desktopMedia.addEventListener('change', updateMedia)
  void Promise.all([store.loadCategories(), store.loadProducts()])
})
onBeforeUnmount(() => desktopMedia.removeEventListener('change', updateMedia))
</script>

<template>
  <div class="flex flex-wrap items-center justify-between gap-3">
    <p class="text-ink-soft">{{ desktop ? 'Arrastra un producto a otra categoría, o usa «Mover».' : 'Usa «Mover» para cambiar un producto de categoría.' }}</p>
    <AppButton variant="outline" @click="openCategory(null)"><PhPlus :size="20" weight="bold" aria-hidden="true" /> Nueva categoría</AppButton>
  </div>

  <AppButton v-if="error && !ready" variant="secondary" @click="retry">Reintentar</AppButton>
  <div v-else-if="!ready" role="status" class="flex gap-3 overflow-hidden">
    <span class="sr-only">Cargando categorías…</span>
    <span v-for="column in 3" :key="column" aria-hidden="true" class="block h-72 w-[85%] shrink-0 rounded-md bg-primary-soft motion-safe:animate-pulse sm:w-1/2 lg:w-1/3" />
  </div>
  <p v-else-if="!columns.length" class="rounded-md border border-border bg-surface p-8 text-center text-ink-soft">Aún no hay categorías. Crea la primera con «Nueva categoría».</p>
  <div v-else class="-mx-1 flex snap-x snap-mandatory items-start gap-3 overflow-x-auto px-1 pb-3" data-lenis-prevent>
    <CategoryColumn
      v-for="column in columns"
      :key="column.category.slug"
      :category="column.category"
      :products="column.products"
      :dragging="dragging"
      :draggable="desktop"
      :moving="moving"
      @drag="dragging = $event"
      @drop="move($event, column.category)"
      @move="choosing = $event"
      @edit="openCategory($event)"
      @delete="openCategory($event, true)"
      @edit-product="editingProduct = $event"
    />
  </div>

  <MoveProductSheet v-model:open="moveOpen" :product="choosing" :categories="categories" @move="move(choosing, $event)" />
  <CategoryEditSheet v-model:open="editOpen" :category="editing ?? null" :start-deleting="deletingFirst" />
  <ProductSheet v-model:open="productOpen" :product="editingProduct" />
</template>
