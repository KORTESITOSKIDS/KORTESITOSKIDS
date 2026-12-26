<script setup>
import { PhTrash } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import CategoryColumn from '@/components/admin/categories/CategoryColumn.vue'
import CategoryJumpBar from '@/components/admin/categories/CategoryJumpBar.vue'
import UncategorizedDropZone from '@/components/admin/categories/UncategorizedDropZone.vue'
import MoveServiceSheet from '@/components/admin/categories/MoveServiceSheet.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import ConfirmSheet from '@/components/ui/overlays/ConfirmSheet.vue'
import { SERVICE_UNDO_CONFLICT, SERVICE_UNDO_UNAVAILABLE, useToast } from '@/composables/useToast'
import { useFitColumns } from '@/composables/useFitColumns'
import { useFocusRevalidation } from '@/composables/useFocusRevalidation'
import { useCategoryStore } from '@/stores/category'
import { useServiceStore } from '@/stores/service'

const categoryStore = useCategoryStore()
const serviceStore = useServiceStore()
const { adminCategories: categories, adminLoading: categoryLoading, adminError: categoryError } = storeToRefs(categoryStore)
const { services, loading: serviceLoading, loaded: serviceLoaded, error: serviceError, moving } = storeToRefs(serviceStore)
const emit = defineEmits(['order'])
const toast = useToast()
const route = useRoute()
const wideMedia = window.matchMedia('(min-width: 1024px)')
const desktopMedia = window.matchMedia('(min-width: 1024px) and (pointer: fine)')
const motionMedia = window.matchMedia('(prefers-reduced-motion: reduce)')
const deleting = ref(null)
const deletingBusy = ref(false)
const selectedService = ref(null)
const dragging = ref(null)
const board = ref(null)
const scroller = ref(null)
const expanded = ref(new Set())
const wide = ref(wideMedia.matches)
const desktop = ref(desktopMedia.matches)
const reduceMotion = ref(motionMedia.matches)
const skeleton = 'bg-primary-soft motion-safe:animate-pulse'
// Columns of at least 20rem with the board's gap-4.
const { count: fitCount, width: columnWidth } = useFitColumns(board, { min: 20, gap: 1 })
let moveTrigger
let firstOpened = false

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
const jumpColumns = computed(() => shownColumns.value.map((column) => ({
  key: columnKey(column.slug),
  name: column.name,
  count: serviceLoaded.value ? column.services.length : null,
})))
const counts = computed(() => new Map(columns.value.map((column) => [column.slug, column.services.length])))
// A category renamed by someone else leaves its services with the old slug.
const orphaned = computed(() => {
  const slugs = new Set(categories.value.map((category) => category.slug))
  return services.value.some((service) => service.category_slug !== null && !slugs.has(service.category_slug))
})
const categoryImages = computed(() => new Map(categories.value.map(({ slug, image }) => [slug, image])))
const selectedBusy = computed(() => moving.value.has(selectedService.value?.reference))
// Dragging a service that has a category offers a place to drop it without one.
const dropZoneOpen = computed(() => Boolean(services.value.find((service) => service.reference === dragging.value)?.category_slug))
const canDrag = computed(() => desktop.value && serviceLoaded.value && !deletingBusy.value)
const animation = computed(() => reduceMotion.value ? 0 : 150)
const allOpen = computed(() => shownColumns.value.every((column) => expanded.value.has(column.slug)))
const summary = computed(() => {
  const total = categories.value.length
  const parts = [`${total} ${total === 1 ? 'categoría' : 'categorías'}`]
  if (serviceLoaded.value) parts.push(`${services.value.length} ${services.value.length === 1 ? 'servicio' : 'servicios'}`)
  return parts
})
const columnKey = (slug) => slug === null ? 'none' : `c-${slug}`

function updateMedia() {
  wide.value = wideMedia.matches
  desktop.value = desktopMedia.matches
  reduceMotion.value = motionMedia.matches
}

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

// On phones the first block starts open.
watch(() => (serviceLoaded.value ? shownColumns.value[0] : undefined), (first) => {
  if (!first || firstOpened) return
  firstOpened = true
  expanded.value.add(first.slug)
}, { immediate: true })

async function remove() {
  if (!deleting.value || deletingBusy.value || moving.value.size) return
  const slug = deleting.value.slug
  deletingBusy.value = true
  try {
    const { message } = await categoryStore.remove(slug)
    expanded.value.add(null)
    toast.success(message)
    deleting.value = null
  } catch (cause) {
    toast.error(cause.message)
  } finally {
    deletingBusy.value = false
  }
}

function toggleColumn(slug) {
  if (expanded.value.has(slug)) expanded.value.delete(slug)
  else expanded.value.add(slug)
}

function toggleAll() {
  expanded.value = allOpen.value ? new Set() : new Set(shownColumns.value.map((column) => column.slug))
}

function openMover(service, trigger) {
  moveTrigger = trigger
  selectedService.value = service
}

async function closeMover(moved = false) {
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

  const section = `#services-${CSS.escape(columnKey(service.category_slug))}`
  board.value?.querySelector(`${section} [data-service-reference="${CSS.escape(service.reference)}"] [data-service-move]`)?.focus()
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
    expanded.value.add(previousCategory)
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
    expanded.value.add(result.categorySlug)
    if (selectedService.value?.reference === reference) await closeMover(true)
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

onMounted(() => {
  for (const media of [wideMedia, desktopMedia, motionMedia]) media.addEventListener('change', updateMedia)
  void loadBoard()
})

onBeforeUnmount(() => {
  for (const media of [wideMedia, desktopMedia, motionMedia]) media.removeEventListener('change', updateMedia)
})
</script>

<template>
  <div ref="board" class="flex min-h-0 flex-1 flex-col gap-3" :style="columnWidth && { '--board-column': columnWidth }">
    <div v-if="categoryLoading && !categories.length" role="status" class="flex min-h-0 flex-1 flex-col gap-3 overflow-hidden">
      <span class="sr-only">Cargando categorías…</span>
      <template v-if="wide">
        <div aria-hidden="true" class="flex shrink-0 gap-2">
          <span v-for="chip in 6" :key="chip" class="h-12 w-28 rounded-pill" :class="skeleton" />
        </div>
        <div aria-hidden="true" class="flex gap-4">
          <div v-for="column in fitCount" :key="column" class="grid w-[var(--board-column,calc(var(--spacing)*83))] shrink-0 content-start gap-3 rounded-md border border-border bg-bg p-3">
            <div class="flex items-center gap-2.5">
              <span class="size-12 rounded-sm" :class="skeleton" />
              <span class="grid flex-1 gap-1.5">
                <span class="h-5 w-32 rounded-pill" :class="skeleton" />
                <span class="h-4 w-24 rounded-pill" :class="skeleton" />
              </span>
            </div>
            <span v-for="card in 2" :key="card" class="h-42.25 rounded-sm" :class="skeleton" />
          </div>
        </div>
      </template>
      <template v-else>
        <span aria-hidden="true" class="h-5 w-44 shrink-0 rounded-pill" :class="skeleton" />
        <span v-for="block in 5" :key="block" aria-hidden="true" class="h-18.5 shrink-0 rounded-md" :class="skeleton" />
      </template>
    </div>
    <AppButton v-else-if="categoryError" variant="secondary" class="shrink-0 self-start" @click="retryCategories">Reintentar categorías</AppButton>
    <p v-else-if="!categories.length" class="shrink-0 text-ink-soft">Aún no hay categorías.</p>
    <span v-if="serviceLoading" role="status" class="sr-only">Cargando servicios…</span>
    <AppButton v-if="serviceError" variant="secondary" class="shrink-0 self-start" @click="serviceStore.loadAdmin">Reintentar servicios</AppButton>

    <template v-if="shownColumns.length && (!categoryLoading || categories.length)">
      <template v-if="wide">
        <UncategorizedDropZone v-if="dropZoneOpen" :animation="animation" @drop="move($event, null)" />
        <CategoryJumpBar v-else :columns="jumpColumns" :scroller="scroller" :reduce-motion="reduceMotion" />
        <div
          ref="scroller"
          role="region"
          aria-label="Columnas de categorías"
          tabindex="0"
          data-lenis-prevent-horizontal
          class="relative flex min-h-0 flex-1 items-start gap-4 overflow-x-auto overflow-y-hidden overscroll-x-contain pb-3 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-primary"
        >
          <CategoryColumn
            v-for="column in shownColumns"
            :key="columnKey(column.slug)"
            :column="column"
            :column-key="columnKey(column.slug)"
            wide
            :service-loaded="serviceLoaded"
            :service-loading="serviceLoading"
            :category-images="categoryImages"
            :moving="moving"
            :draggable="canDrag"
            :animation="animation"
            :delete-disabled="Boolean(moving.size)"
            @delete="deleting = column"
            @move="openMover"
            @drop="move"
            @drag-start="dragging = $event"
            @drag-end="dragging = null"
          />
        </div>
      </template>
      <template v-else>
        <div class="flex shrink-0 items-center justify-between gap-2">
          <p class="min-w-0 text-sm text-ink-soft">
            <template v-for="(part, index) in summary" :key="part"><template v-if="index"> · </template><span class="whitespace-nowrap">{{ part }}</span></template>
          </p>
          <div class="flex shrink-0">
            <button
              type="button"
              class="min-h-12 rounded-pill px-2.5 font-semibold text-primary-hover hover:bg-primary-soft disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:bg-transparent"
              :disabled="categories.length < 2"
              @click="emit('order')"
            >
              Ordenar
            </button>
            <button type="button" class="min-h-12 rounded-pill px-2.5 font-semibold text-primary-hover hover:bg-primary-soft" @click="toggleAll">
              {{ allOpen ? 'Cerrar todas' : 'Abrir todas' }}
            </button>
          </div>
        </div>
        <div class="-mx-1 grid min-h-0 flex-1 content-start gap-2 overflow-y-auto overscroll-y-contain px-1 pb-3" data-lenis-prevent>
          <CategoryColumn
            v-for="column in shownColumns"
            :key="columnKey(column.slug)"
            :column="column"
            :column-key="columnKey(column.slug)"
            :expanded="expanded.has(column.slug)"
            :service-loaded="serviceLoaded"
            :service-loading="serviceLoading"
            :category-images="categoryImages"
            :moving="moving"
            :animation="animation"
            :delete-disabled="Boolean(moving.size)"
            @toggle="toggleColumn(column.slug)"
            @delete="deleting = column"
            @move="openMover"
          />
        </div>
      </template>
    </template>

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
  </div>
</template>
