<script setup>
import { PhPencilSimple, PhPlus, PhTag, PhTrash } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, onMounted, ref, watch } from 'vue'
import BoardProductCard from '@/components/admin/inventory/BoardProductCard.vue'
import CategoryEditSheet from '@/components/admin/inventory/CategoryEditSheet.vue'
import MoveProductSheet from '@/components/admin/inventory/MoveProductSheet.vue'
import ProductSheet from '@/components/admin/inventory/ProductSheet.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import AppKanban from '@/components/ui/display/AppKanban.vue'
import KanbanDropZone from '@/components/ui/display/KanbanDropZone.vue'
import { useToast } from '@/composables/useToast'
import { UNCATEGORIZED_LABEL } from '@/lib/inventory'
import { useInventoryStore } from '@/stores/inventory'

const store = useInventoryStore()
const { categories, categoriesLoading, categoriesError, products, productsReady, productsError, moving } = storeToRefs(store)
const toast = useToast()
const board = ref(null)
const choosing = ref(null)
const editing = ref(undefined) // undefined: closed · null: new category
const deletingFirst = ref(false) // the trash opens the sheet on its delete step
const editingProduct = ref(null)
const ready = computed(() => productsReady.value && (categories.value.length > 0 || !categoriesLoading.value))
const error = computed(() => categoriesError.value || productsError.value)
const categoryKey = (slug) => slug == null ? 'none' : `c-${slug}`
const columns = computed(() => {
  if (!ready.value) return []
  const byCategory = new Map([[null, []], ...categories.value.map(({ slug }) => [slug, []])])
  for (const product of products.value) byCategory.get(product.category?.slug ?? null)?.push(product)

  const unassigned = byCategory.get(null)
  return [
    ...(unassigned.length ? [{ key: categoryKey(null), name: UNCATEGORIZED_LABEL, category: null, items: unassigned, count: unassigned.length, dashed: true }] : []),
    ...categories.value.map((category) => {
      const items = byCategory.get(category.slug)
      return { key: categoryKey(category.slug), name: category.name, category, items, count: items.length }
    }),
  ]
})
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
  try {
    const result = await store.moveProduct(product.sku, target)
    if (!result) return
    board.value?.openColumn(categoryKey(target?.slug))
    toast.success(result.message, { action: { label: 'Deshacer', onClick: () => void move(result.product, result.from) } })
  } catch (cause) {
    toast.error(cause.message)
  }
}

const retry = () => Promise.all([store.loadCategories(true), store.loadProducts(true)])

watch(error, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: retry } })
})

onMounted(() => Promise.all([store.loadCategories(), store.loadProducts()]))
</script>

<template>
  <div class="flex min-h-0 flex-1 flex-col gap-3">
    <div class="flex shrink-0 flex-wrap items-center justify-between gap-2">
      <p class="text-ink-soft max-lg:hidden">Arrastra un producto a otra categoría, o usa «Mover».</p>
      <AppButton variant="outline" @click="openCategory(null)"><PhPlus :size="20" weight="bold" aria-hidden="true" /> Nueva categoría</AppButton>
    </div>

    <AppKanban
      ref="board"
      :columns="columns"
      item-key="sku"
      :item-labels="['producto', 'productos']"
      label="Tablero de categorías de inventario"
      empty-message="Sin productos"
      :loading="!ready && !error"
      :can-drag="ready"
      :show-drop-target="(product) => Boolean(product.category)"
      @move="(product, column) => move(product, column.category)"
    >
      <template #status>
        <AppButton v-if="error && !ready" variant="secondary" class="shrink-0 self-start" @click="retry">Reintentar</AppButton>
        <p v-else-if="ready && !columns.length" class="rounded-md border border-border bg-surface p-8 text-center text-sm text-ink-soft">Aún no hay categorías. Crea la primera con «Nueva categoría».</p>
      </template>
      <template #mobile-summary>{{ categories.length }} {{ categories.length === 1 ? 'categoría' : 'categorías' }}</template>
      <template #drop-target="{ group, animation }">
        <KanbanDropZone :group="group" :animation="animation" @drop="move($event, null)" />
      </template>
      <template #column-icon="{ wide }">
        <span class="grid shrink-0 place-items-center rounded-sm bg-primary-soft text-primary-hover" :class="wide ? 'size-12' : 'size-11'" aria-hidden="true"><PhTag :size="22" /></span>
      </template>
      <template #column-meta="{ column }">
        <span v-if="column.category" class="rounded-pill px-2 py-0.5 text-xs font-medium" :class="column.category.active ? 'bg-success-bg text-success' : 'bg-primary-soft text-primary-hover'">
          {{ column.category.active ? 'Visible' : 'Oculta' }}
        </span>
      </template>
      <template #column-actions="{ column, wide }">
        <div v-if="column.category" class="flex gap-2">
          <button
            type="button"
            :class="wide ? 'grid size-12 place-items-center rounded-pill text-primary-hover hover:bg-primary-soft' : 'inline-flex min-h-12 flex-1 items-center justify-center gap-1.5 rounded-pill bg-primary-soft px-3 font-semibold text-primary-hover hover:bg-border'"
            :aria-label="`Editar ${column.name}`"
            @click="openCategory(column.category)"
          >
            <PhPencilSimple :size="20" aria-hidden="true" /><span v-if="!wide">Editar categoría</span>
          </button>
          <button
            type="button"
            :class="wide ? 'grid size-12 place-items-center rounded-pill text-error hover:bg-error-bg' : 'inline-flex min-h-12 items-center gap-1.5 rounded-pill px-3 font-semibold text-error hover:bg-error-bg'"
            :aria-label="`Eliminar ${column.name}`"
            @click="openCategory(column.category, true)"
          >
            <PhTrash :size="20" aria-hidden="true" /><span v-if="!wide">Eliminar</span>
          </button>
        </div>
      </template>
      <template #card="{ item, draggable }">
        <BoardProductCard :product="item" :draggable="draggable" :busy="moving.has(item.sku)" @move="choosing = $event" @edit="editingProduct = $event" />
      </template>
    </AppKanban>

    <MoveProductSheet v-model:open="moveOpen" :product="choosing" :categories="categories" @move="move(choosing, $event)" />
    <CategoryEditSheet v-model:open="editOpen" :category="editing ?? null" :start-deleting="deletingFirst" />
    <ProductSheet v-model:open="productOpen" :product="editingProduct" />
  </div>
</template>
