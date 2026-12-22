<script setup>
import { PhCaretDown, PhPencilSimple, PhTag, PhTrash } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import BoardServiceList from '@/components/admin/categories/BoardServiceList.vue'
import MoveServiceSheet from '@/components/admin/categories/MoveServiceSheet.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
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
const toast = useToast()
const route = useRoute()
const deleting = ref(null)
const deletingBusy = ref(false)
const selectedService = ref(null)
const board = ref(null)
const expanded = ref(new Set([null]))
const desktop = ref(false)
const reduceMotion = ref(false)
const desktopMedia = window.matchMedia('(min-width: 1024px) and (pointer: fine)')
const motionMedia = window.matchMedia('(prefers-reduced-motion: reduce)')
const categoryColumnWidth = 'w-[90%] min-w-0 shrink-0 sm:w-[calc((100%_-_var(--spacing)*3)/2)] lg:w-[calc((100%_-_var(--spacing)*6)/3)]'
let moveTrigger

const confirmOpen = computed({
  get: () => deleting.value !== null,
  set: (open) => {
    if (!open) deleting.value = null
  },
})
const columns = computed(() => {
  const byId = new Map([[null, []], ...categories.value.map((category) => [category.id, []])])
  for (const service of services.value) byId.get(service.category_id)?.push(service)
  return [
    { id: null, name: 'Sin categoría', services: byId.get(null) },
    ...categories.value.map((category) => ({ ...category, services: byId.get(category.id) })),
  ]
})
const categoryImages = computed(() => new Map(categories.value.map(({ id, image }) => [id, image])))
const selectedBusy = computed(() => moving.value.has(selectedService.value?.id))
const canDrag = computed(() => desktop.value && serviceLoaded.value && !deletingBusy.value)
const animation = computed(() => reduceMotion.value ? 0 : 150)
const columnKey = (id) => id ?? 'unassigned'

function updateMedia() {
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

async function remove() {
  if (!deleting.value || deletingBusy.value || moving.value.size) return
  const id = deleting.value.id
  deletingBusy.value = true
  try {
    const { message } = await categoryStore.remove(id)
    expanded.value.add(null)
    toast.success(message)
    deleting.value = null
  } catch (cause) {
    toast.error(cause.message)
  } finally {
    deletingBusy.value = false
  }
}

function toggleColumn(id) {
  if (expanded.value.has(id)) expanded.value.delete(id)
  else expanded.value.add(id)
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

  const section = `#services-${CSS.escape(columnKey(service.category_id))}`
  board.value?.querySelector(`${section} [data-service-id="${CSS.escape(service.id)}"] button`)?.focus()
}

async function undoMove(id, { previousCategory, categoryId, version }) {
  if (!board.value) return
  const service = services.value.find((item) => item.id === id)
  const originExists = previousCategory === null || categories.value.some((category) => category.id === previousCategory)
  if (!originExists || !service || moving.value.has(id) || deletingBusy.value) {
    toast.warning(SERVICE_UNDO_UNAVAILABLE)
    return
  }
  if (service.category_id !== categoryId || service.version !== version) {
    toast.warning(SERVICE_UNDO_CONFLICT)
    return
  }

  try {
    const result = await serviceStore.move(id, previousCategory, version)
    expanded.value.add(previousCategory)
    if (result?.message) toast.success(result.message)
  } catch (cause) {
    toast.error(cause.status === 409 ? SERVICE_UNDO_CONFLICT : cause.message)
  }
}

async function move(id, categoryId) {
  if (deletingBusy.value) return
  try {
    const result = await serviceStore.move(id, categoryId)
    if (!result) return
    toast.success(result.message, {
      id: `service-move-${id}`,
      duration: 8000,
      action: { label: 'Deshacer', onClick: () => undoMove(id, result) },
    })
    expanded.value.add(result.categoryId)
    if (selectedService.value?.id === id) await closeMover(true)
  } catch (cause) {
    toast.error(cause.message)
  }
}

function loadBoard() {
  return Promise.all([categoryStore.loadAdmin(), serviceStore.loadAdmin()])
}

useFocusRevalidation(() => {
  if (route.name !== 'admin-categories' || moving.value.size || deleting.value || selectedService.value) return
  return loadBoard()
})

onMounted(() => {
  updateMedia()
  desktopMedia.addEventListener('change', updateMedia)
  motionMedia.addEventListener('change', updateMedia)
  void loadBoard()
})

onBeforeUnmount(() => {
  desktopMedia.removeEventListener('change', updateMedia)
  motionMedia.removeEventListener('change', updateMedia)
})
</script>

<template>
  <div ref="board" class="flex min-h-0 flex-1 flex-col gap-3">
    <div v-if="categoryLoading && !categories.length" role="status" class="flex shrink-0 gap-3 overflow-hidden pb-3">
      <span class="sr-only">Cargando categorías…</span>
      <div v-for="column in 3" :key="column" aria-hidden="true" class="category-column grid gap-3 rounded-md border border-border bg-surface p-3" :class="categoryColumnWidth">
        <span class="h-12 w-32 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
        <span class="h-20 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
      </div>
    </div>
    <AppButton v-else-if="categoryError" variant="secondary" class="shrink-0 self-start" @click="retryCategories">Reintentar categorías</AppButton>
    <p v-else-if="!categories.length" class="shrink-0 text-ink-soft">Aún no hay categorías.</p>
    <span v-if="serviceLoading" role="status" class="sr-only">Cargando servicios…</span>
    <AppButton v-if="serviceError" variant="secondary" class="shrink-0 self-start" @click="serviceStore.loadAdmin">Reintentar servicios</AppButton>

    <div
      v-if="!categoryLoading || categories.length"
      role="region"
      aria-label="Columnas de categorías"
      tabindex="0"
      data-lenis-prevent-horizontal
      class="flex min-h-0 flex-1 items-start gap-3 overflow-x-auto overflow-y-hidden overscroll-x-contain pb-2 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-primary sm:pb-3"
    >
      <section v-for="column in columns" :key="columnKey(column.id)" :aria-labelledby="`category-${columnKey(column.id)}`" class="category-column flex max-h-full flex-col rounded-md border border-border bg-bg p-2 sm:p-3" :class="categoryColumnWidth">
        <header class="flex shrink-0 flex-wrap items-start gap-1 sm:flex-nowrap sm:gap-2">
          <img v-if="column.id" :src="column.image || DEFAULT_CATEGORY_IMAGE" alt="" class="size-12 shrink-0 rounded-sm object-cover" />
          <span v-else class="grid size-12 shrink-0 place-items-center rounded-sm bg-primary-soft text-primary-hover">
            <PhTag :size="24" aria-hidden="true" />
          </span>
          <div class="min-w-0 flex-1 basis-1/2 sm:basis-auto">
            <h2 :id="`category-${columnKey(column.id)}`" class="wrap-break-word text-lg font-medium">{{ column.name }}</h2>
            <p class="text-sm text-ink-soft">
              <span v-if="serviceLoaded">{{ column.services.length }} {{ column.services.length === 1 ? 'servicio' : 'servicios' }}</span>
              <span v-if="column.id">{{ serviceLoaded ? ' · ' : '' }}{{ column.active ? 'Visible' : 'Oculta' }}</span>
            </p>
          </div>
          <div class="ml-auto flex shrink-0">
            <RouterLink v-if="column.id" :to="{ name: 'admin-category-edit', params: { id: column.id } }" class="grid size-12 place-items-center rounded-pill text-primary-hover hover:bg-primary-soft" :aria-label="`Editar ${column.name}`">
              <PhPencilSimple :size="20" aria-hidden="true" />
            </RouterLink>
            <button v-if="column.id" type="button" class="grid size-12 place-items-center rounded-pill text-error hover:bg-error-bg disabled:opacity-60" :aria-label="`Eliminar ${column.name}`" :disabled="Boolean(moving.size)" @click="deleting = column">
              <PhTrash :size="20" aria-hidden="true" />
            </button>
            <button
              type="button"
              class="grid size-12 place-items-center rounded-pill text-ink-soft hover:bg-primary-soft lg:hidden"
              :aria-label="`Ver servicios de ${column.name}`"
              :aria-controls="`services-${columnKey(column.id)}`"
              :aria-expanded="expanded.has(column.id)"
              @click="toggleColumn(column.id)"
            >
              <PhCaretDown :size="20" :class="{ 'rotate-180': expanded.has(column.id) }" aria-hidden="true" />
            </button>
          </div>
        </header>
        <div
          :id="`services-${columnKey(column.id)}`"
          class="mt-2 min-h-0 overflow-y-auto overscroll-x-auto! overscroll-y-contain focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-primary sm:mt-3 lg:block"
          :class="{ hidden: !expanded.has(column.id) }"
          role="region"
          :aria-label="`Servicios de ${column.name}`"
          tabindex="0"
          data-lenis-prevent
        >
          <BoardServiceList
            v-if="serviceLoaded"
            :services="column.services"
            :category-images="categoryImages"
            :moving="moving"
            :draggable="canDrag"
            :animation="animation"
            :category-id="column.id"
            empty-message="Sin servicios"
            @move="openMover"
            @drop="move"
          />
          <span v-else-if="serviceLoading" aria-hidden="true" class="block h-20 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
        </div>
      </section>
    </div>

    <MoveServiceSheet :service="selectedService" :categories="categories" :busy="selectedBusy" @close="closeMover()" @move="move(selectedService.id, $event)" />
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

<style scoped>
@media (max-height: 40rem) and (width < 40rem) {
  .category-column {
    width: 100%;
  }
}
</style>
