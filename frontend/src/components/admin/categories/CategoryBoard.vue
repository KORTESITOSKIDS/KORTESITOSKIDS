<script setup>
import { PhPencilSimple, PhTrash } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import BoardServiceCard from '@/components/admin/categories/BoardServiceCard.vue'
import CategoryBoardIcon from '@/components/admin/categories/CategoryBoardIcon.vue'
import MoveServiceSheet from '@/components/admin/categories/MoveServiceSheet.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import AppKanban from '@/components/ui/display/AppKanban.vue'
import KanbanDropZone from '@/components/ui/display/KanbanDropZone.vue'
import ConfirmSheet from '@/components/ui/overlays/ConfirmSheet.vue'
import { SERVICE_UNDO_CONFLICT, SERVICE_UNDO_UNAVAILABLE, useToast } from '@/composables/useToast'
import { useFocusRevalidation } from '@/composables/useFocusRevalidation'
import { DEFAULT_CATEGORY_IMAGE } from '@/lib/images'
import { useCategoryStore } from '@/stores/category'
import { useServiceStore } from '@/stores/service'

const categoryStore = useCategoryStore()
const serviceStore = useServiceStore()
const { adminCategories: categories, adminLoading: categoryLoading, adminError: categoryError } = storeToRefs(categoryStore)
const { services, loading: serviceLoading, loaded: serviceLoaded, error: serviceError, moving } = storeToRefs(serviceStore)
const emit = defineEmits(['order'])
const toast = useToast()
const route = useRoute()
const deleting = ref(null)
const deletingBusy = ref(false)
const selectedService = ref(null)
const board = ref(null)
let moveTrigger

const confirmOpen = computed({
  get: () => deleting.value !== null,
  set: (open) => {
    if (!open) deleting.value = null
  },
})
const columns = computed(() => {
  const bySlug = new Map([[null, []], ...categories.value.map((category) => [category.slug, []])])
  for (const service of services.value) bySlug.get(service.category_slug)?.push(service)
  return [
    { slug: null, name: 'Sin categoría', services: bySlug.get(null) },
    ...categories.value.map((category) => ({ ...category, services: bySlug.get(category.slug) })),
  ]
})
const shownColumns = computed(() => columns.value.filter((column) => column.slug !== null || column.services.length))
const boardColumns = computed(() => shownColumns.value.map((column) => ({
  ...column,
  key: columnKey(column.slug),
  count: serviceLoaded.value ? column.services.length : null,
  items: serviceLoaded.value ? column.services : null,
  dashed: column.slug === null,
})))
const counts = computed(() => new Map(columns.value.map((column) => [column.slug, column.services.length])))
// A category renamed by someone else leaves its services with the old slug.
const orphaned = computed(() => {
  const slugs = new Set(categories.value.map((category) => category.slug))
  return services.value.some((service) => service.category_slug !== null && !slugs.has(service.category_slug))
})
const categoryImages = computed(() => new Map(categories.value.map(({ slug, image }) => [slug, image])))
const selectedBusy = computed(() => moving.value.has(selectedService.value?.reference))
const summary = computed(() => {
  const total = categories.value.length
  const parts = [`${total} ${total === 1 ? 'categoría' : 'categorías'}`]
  if (serviceLoaded.value) parts.push(`${services.value.length} ${services.value.length === 1 ? 'servicio' : 'servicios'}`)
  return parts
})
const columnKey = (slug) => slug === null ? 'none' : `c-${slug}`

function retryCategories() {
  return categoryStore.loadAdmin()
}

watch(categoryError, (message) => {
  if (!message) return
  toast.error(message, { action: { label: 'Reintentar', onClick: retryCategories } })
})

watch(serviceError, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: serviceStore.loadAdmin } })
})

async function remove() {
  if (!deleting.value || deletingBusy.value || moving.value.size) return
  const slug = deleting.value.slug
  deletingBusy.value = true
  try {
    const { message } = await categoryStore.remove(slug)
    board.value?.openColumn(columnKey(null))
    toast.success(message)
    deleting.value = null
  } catch (cause) {
    toast.error(cause.message)
  } finally {
    deletingBusy.value = false
  }
}

function openMover(service, trigger) {
  moveTrigger = trigger
  selectedService.value = service
}

async function closeMover(moved = false, destination = null) {
  const service = selectedService.value
  const trigger = moveTrigger
  selectedService.value = null
  moveTrigger = null
  if (!service) return

  await nextTick()
  if (!moved && trigger?.isConnected) {
    trigger.focus()
    return
  }

  board.value?.focusItemAction(columnKey(moved ? destination : service.category_slug), service.reference)
}

async function undoMove(reference, { previousCategory, categorySlug, version }) {
  if (!board.value) return
  const service = services.value.find((item) => item.reference === reference)
  const originExists = previousCategory === null || categories.value.some((category) => category.slug === previousCategory)
  if (!originExists || !service || moving.value.has(reference) || deletingBusy.value) {
    toast.warning(SERVICE_UNDO_UNAVAILABLE)
    return
  }
  if (service.category_slug !== categorySlug || service.version !== version) {
    toast.warning(SERVICE_UNDO_CONFLICT)
    return
  }

  try {
    const result = await serviceStore.move(reference, previousCategory, version)
    board.value?.openColumn(columnKey(previousCategory))
    if (result?.message) toast.success(result.message)
  } catch (cause) {
    toast.error(cause.status === 409 ? SERVICE_UNDO_CONFLICT : cause.message, reloadAction(cause))
  }
}

// When the move could not be confirmed, the toast offers to reload the board.
const reloadAction = (cause) => (cause.unconfirmed ? { action: { label: 'Recargar', onClick: loadBoard } } : undefined)

async function move(reference, categorySlug) {
  if (deletingBusy.value) return
  try {
    const result = await serviceStore.move(reference, categorySlug)
    if (!result) return
    toast.success(result.message, {
      id: `service-move-${reference}`,
      duration: 8000,
      action: { label: 'Deshacer', onClick: () => undoMove(reference, result) },
    })
    board.value?.openColumn(columnKey(result.categorySlug))
    if (selectedService.value?.reference === reference) await closeMover(true, result.categorySlug)
  } catch (cause) {
    toast.error(cause.message, reloadAction(cause))
  }
}

function loadBoard() {
  return Promise.all([categoryStore.loadAdmin(), serviceStore.loadAdmin()])
}

watch(orphaned, (stale) => {
  if (stale && !categoryLoading.value && !serviceLoading.value && !moving.value.size) void loadBoard()
})

useFocusRevalidation(() => {
  if (route.name !== 'admin-categories' || moving.value.size || deleting.value || selectedService.value) return
  return loadBoard()
})

onMounted(loadBoard)
</script>

<template>
  <AppKanban
    ref="board"
    :columns="boardColumns"
    item-key="reference"
    :item-labels="['servicio', 'servicios']"
    label="Columnas de categorías"
    empty-message="Sin servicios"
    :loading="categoryLoading && !categories.length"
    :items-loading="serviceLoading"
    :can-drag="serviceLoaded && !deletingBusy"
    :show-drop-target="(service) => Boolean(service.category_slug)"
    @move="(service, column) => move(service.reference, column.slug)"
  >
    <template #status>
      <AppButton v-if="categoryError" variant="secondary" class="shrink-0 self-start" @click="retryCategories">Reintentar categorías</AppButton>
      <p v-else-if="!categoryLoading && !categories.length" class="shrink-0 text-ink-soft">Aún no hay categorías.</p>
      <span v-if="serviceLoading" role="status" class="sr-only">Cargando servicios…</span>
      <AppButton v-if="serviceError" variant="secondary" class="shrink-0 self-start" @click="serviceStore.loadAdmin">Reintentar servicios</AppButton>
    </template>
    <template #mobile-summary>{{ summary.join(' · ') }}</template>
    <template #mobile-actions>
      <button
        type="button"
        class="min-h-12 rounded-pill px-2.5 font-semibold text-primary-hover hover:bg-primary-soft disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:bg-transparent"
        :disabled="categories.length < 2"
        @click="emit('order')"
      >Ordenar</button>
    </template>
    <template #drop-target="{ group, animation }">
      <KanbanDropZone :group="group" :animation="animation" @drop="move($event.reference, null)" />
    </template>
    <template #column-icon="{ column, wide }">
      <CategoryBoardIcon :image="column.image" :wide="wide" />
    </template>
    <template #column-meta="{ column }">
      <span
        v-if="column.slug"
        class="rounded-pill px-2 py-0.5 text-xs font-medium"
        :class="column.active ? 'bg-success-bg text-success' : 'bg-border'"
      >{{ column.active ? 'Visible' : 'Oculta' }}</span>
      <span v-else>· Se ven solo en «Todos»</span>
    </template>
    <template #column-actions="{ column, wide }">
      <div v-if="column.slug" class="flex gap-2">
        <RouterLink
          :to="{ name: 'admin-category-edit', params: { slug: column.slug } }"
          :class="wide ? 'grid size-12 place-items-center rounded-pill text-primary-hover hover:bg-primary-soft' : 'inline-flex min-h-12 flex-1 items-center justify-center gap-1.5 rounded-pill bg-primary-soft px-3 font-semibold text-primary-hover hover:bg-border'"
          :aria-label="`Editar ${column.name}`"
        >
          <PhPencilSimple :size="20" aria-hidden="true" /><span v-if="!wide">Editar categoría</span>
        </RouterLink>
        <button
          type="button"
          :class="wide ? 'grid size-12 place-items-center rounded-pill text-error hover:bg-error-bg' : 'inline-flex min-h-12 items-center gap-1.5 rounded-pill px-3 font-semibold text-error hover:bg-error-bg'"
          class="disabled:opacity-60"
          :aria-label="`Eliminar ${column.name}`"
          :disabled="Boolean(moving.size)"
          @click="deleting = column"
        >
          <PhTrash :size="20" aria-hidden="true" /><span v-if="!wide">Eliminar</span>
        </button>
      </div>
    </template>
    <template #card="{ item, draggable }">
      <BoardServiceCard
        :service="item"
        :fallback-image="categoryImages.get(item.category_slug) || DEFAULT_CATEGORY_IMAGE"
        :draggable="draggable"
        :busy="moving.has(item.reference)"
        @move="openMover"
      />
    </template>
  </AppKanban>
  <MoveServiceSheet :service="selectedService" :categories="categories" :counts="counts" :busy="selectedBusy" @close="closeMover()" @move="move(selectedService.reference, $event)" />
  <ConfirmSheet
    v-model:open="confirmOpen"
    title="Eliminar categoría"
    :message="deleting ? `¿Eliminar ${deleting.name}? Sus servicios se conservan sin categoría.` : ''"
    :icon="PhTrash"
    confirm-label="Eliminar categoría"
    busy-label="Eliminando…"
    :busy="deletingBusy"
    @confirm="remove"
  />
</template>
