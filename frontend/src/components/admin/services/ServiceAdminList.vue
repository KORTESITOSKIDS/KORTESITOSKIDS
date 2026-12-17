<script setup>
import { PhCaretLeft, PhCaretRight, PhPencilSimple, PhScissors } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, nextTick, onMounted, ref, useTemplateRef, watchPostEffect } from 'vue'
import ServiceForm from '@/components/admin/services/ServiceForm.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import AnimatedList from '@/components/ui/display/AnimatedList.vue'
import { useToast } from '@/composables/useToast'
import { formatDuration } from '@/lib/dateTime'
import { formatCOP } from '@/lib/format'
import { DEFAULT_CATEGORY_IMAGE } from '@/lib/images'
import { useCategoryStore } from '@/stores/category'
import { useServiceStore } from '@/stores/service'

const listOptions = {
  width: '100%',
  maxHeight: 'none',
  radius: 'var(--radius-sm)',
  accentColor: 'var(--color-primary)',
  frame: true,
  scrollbar: false,
  selectOnHover: true,
  edgeFades: false,
  fadeSize: 'calc(var(--spacing) * 8)',
  motion: {
    animation: 'pop',
    duration: 1,
    gap: 'calc(var(--spacing) * 2)',
    stagger: 0.04,
    animateOnce: true,
  },
}

const serviceStore = useServiceStore()
const {
  adminPageServices: services,
  adminPagination: pagination,
  adminPageLoading: loading,
  adminPageError: error,
} = storeToRefs(serviceStore)
const categoryStore = useCategoryStore()
const { adminCategories: categories, adminError: categoryError } = storeToRefs(categoryStore)
const toast = useToast()
const listViewport = useTemplateRef('listViewport')
const listContent = useTemplateRef('listContent')
const fadeStart = ref(false)
const fadeEnd = ref(false)
const editing = ref(undefined)
let requestedPage = 1

const categoryById = computed(() => new Map(categories.value.map((category) => [category.id, category])))
const page = computed(() => pagination.value?.page ?? 1)
const totalPages = computed(() =>
  pagination.value ? Math.max(1, Math.ceil(pagination.value.total / pagination.value.per_page)) : 1,
)

function categoryName(id) {
  return id === null ? 'Sin categoría' : categoryById.value.get(id)?.name ?? 'Categoría no disponible'
}

function categoryImage(id) {
  return categoryById.value.get(id)?.image || DEFAULT_CATEGORY_IMAGE
}

function recoverImage(event, categoryId) {
  const image = event.currentTarget
  const fallback = categoryImage(categoryId)
  if (image.getAttribute('src') !== fallback && image.getAttribute('src') !== DEFAULT_CATEGORY_IMAGE) {
    image.src = fallback
  } else if (image.getAttribute('src') !== DEFAULT_CATEGORY_IMAGE) {
    image.src = DEFAULT_CATEGORY_IMAGE
  }
}

async function loadPage(number = page.value, focus = false) {
  if (loading.value) return
  requestedPage = number
  await serviceStore.loadAdminPage(number)
  if (error.value) {
    toast.error(error.value)
  } else if (focus) {
    await nextTick()
    listViewport.value?.scrollTo({ top: 0, behavior: 'instant' })
    listViewport.value?.focus({ preventScroll: true })
  }
}

async function loadCategories() {
  await categoryStore.loadAdmin()
  if (categoryError.value) {
    toast.error(categoryError.value, { action: { label: 'Reintentar', onClick: loadCategories } })
  }
}

function edit(service) {
  const { category_id, duration_min, image_url, ...details } = service
  editing.value = { ...details, categoryId: category_id, durationMin: duration_min, image: image_url }
}

function createService() {
  editing.value = null
}

function onSaved() {
  editing.value = undefined
  void loadPage()
}

watchPostEffect((onCleanup) => {
  const viewport = listViewport.value
  const content = listContent.value
  if (!listOptions.edgeFades || !viewport || !content) return

  function updateFades() {
    fadeStart.value = viewport.scrollTop > 1
    fadeEnd.value = viewport.scrollHeight - viewport.clientHeight - viewport.scrollTop > 1
  }

  const observer = new ResizeObserver(updateFades)
  observer.observe(viewport)
  observer.observe(content)
  viewport.addEventListener('scroll', updateFades, { passive: true })
  updateFades()
  onCleanup(() => {
    observer.disconnect()
    viewport.removeEventListener('scroll', updateFades)
  })
})

onMounted(async () => {
  await Promise.allSettled([loadPage(), loadCategories()])
})
</script>

<template>
  <section class="flex min-h-0 flex-1 flex-col gap-3 lg:gap-4" aria-labelledby="admin-services-list">
    <div class="shrink-0">
      <slot name="heading" :create-service="createService" />
    </div>

    <h2 id="admin-services-list" class="sr-only">Listado de servicios</h2>
    <div
      ref="listViewport"
      class="services-scroll min-h-0 w-full max-w-full flex-1 self-center overflow-y-auto overscroll-contain focus-visible:outline-(--services-accent)"
      :class="{ 'border border-border': listOptions.frame, 'no-scrollbar': !listOptions.scrollbar }"
      :style="{
        width: listOptions.width,
        maxHeight: listOptions.maxHeight,
        borderRadius: listOptions.radius,
        '--services-accent': listOptions.accentColor,
        '--services-fade-start': fadeStart ? listOptions.fadeSize : '0',
        '--services-fade-end': fadeEnd ? listOptions.fadeSize : '0',
      }"
      :data-edge-fades="fadeStart || fadeEnd"
      role="region"
      aria-labelledby="admin-services-list"
      tabindex="0"
      data-lenis-prevent
      :aria-busy="loading"
    >
      <div ref="listContent">
        <div v-if="loading && !pagination" role="status" class="space-y-2">
          <span class="sr-only">Cargando servicios…</span>
          <div
            v-for="row in 3"
            :key="row"
            aria-hidden="true"
            class="h-24 rounded-md border border-border bg-primary-soft motion-safe:animate-pulse"
          />
        </div>
        <AnimatedList
          v-else-if="services.length"
          v-bind="listOptions.motion"
          :items="services"
          :select-on-hover="listOptions.selectOnHover"
        >
          <template #default="{ item, selected }">
            <article
              class="grid grid-cols-[auto_minmax(0,1fr)] items-center gap-3 rounded-md border p-3 motion-safe:transition-colors sm:grid-cols-[auto_minmax(0,1fr)_auto] sm:p-4"
              :class="selected ? 'border-(--services-accent) bg-primary-soft' : 'border-border bg-surface'"
            >
              <img
                :key="item.image_url || categoryImage(item.category_id)"
                :src="item.image_url || categoryImage(item.category_id)"
                alt=""
                loading="lazy"
                class="size-16 rounded-sm bg-primary-soft object-cover"
                @error="recoverImage($event, item.category_id)"
              />
              <div class="min-w-0 space-y-1">
                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                  <h3 class="wrap-break-word text-lg font-semibold">{{ item.name }}</h3>
                  <span class="rounded-pill px-2 py-1 text-xs font-medium" :class="item.active ? 'bg-primary-soft text-primary-hover' : 'bg-bg text-ink-soft'">
                    {{ item.active ? 'Visible' : 'Oculto' }}
                  </span>
                </div>
                <p class="flex flex-wrap items-center gap-x-2 text-sm text-ink-soft">
                  <span class="wrap-anywhere">{{ item.reference }}</span>
                  <span aria-hidden="true">·</span>
                  <span class="wrap-anywhere">{{ categoryName(item.category_id) }}</span>
                </p>
              </div>
              <div class="col-span-2 flex flex-wrap items-center justify-between gap-2 border-t border-border pt-2 sm:col-span-1 sm:justify-end sm:gap-4 sm:border-0 sm:pt-0">
                <p class="text-sm text-ink-soft">
                  <strong class="text-base font-semibold text-ink">{{ formatCOP(item.price) }}</strong>
                  <span aria-hidden="true"> · </span>{{ formatDuration(item.duration_min) }}
                </p>
                <button
                  type="button"
                  class="inline-flex min-h-12 items-center gap-2 rounded-pill bg-primary-soft px-3 text-sm font-medium text-primary-hover hover:bg-border"
                  :aria-label="`Editar ${item.name}`"
                  @click="edit(item)"
                >
                  <PhPencilSimple :size="20" aria-hidden="true" /> Editar
                </button>
              </div>
            </article>
          </template>
        </AnimatedList>
        <p v-else-if="!error" class="flex items-center gap-2 rounded-md border border-border bg-surface p-4 text-ink-soft">
          <PhScissors :size="20" aria-hidden="true" />
          {{ pagination?.total ? 'No hay servicios en esta página.' : 'Todavía no hay servicios.' }}
        </p>
      </div>
    </div>

    <AppButton v-if="error" variant="secondary" class="shrink-0 self-start" @click="loadPage(requestedPage, true)">Reintentar servicios</AppButton>

    <nav v-if="pagination && (totalPages > 1 || page > 1)" class="flex shrink-0 items-center justify-center gap-1 sm:gap-2" aria-label="Páginas de servicios">
      <button
        type="button"
        class="inline-flex min-h-12 items-center gap-1 rounded-pill px-2 text-sm font-medium text-primary-hover hover:bg-primary-soft disabled:opacity-50 sm:px-3 sm:text-base"
        :disabled="loading || page <= 1"
        @click="loadPage(page - 1, true)"
      >
        <PhCaretLeft :size="16" aria-hidden="true" /> Anterior
      </button>
      <p class="text-center text-sm text-ink-soft" role="status">Página {{ page }} de {{ totalPages }}</p>
      <button
        type="button"
        class="inline-flex min-h-12 items-center gap-1 rounded-pill px-2 text-sm font-medium text-primary-hover hover:bg-primary-soft disabled:opacity-50 sm:px-3 sm:text-base"
        :disabled="loading || page >= totalPages"
        @click="loadPage(page + 1, true)"
      >
        Siguiente <PhCaretRight :size="16" aria-hidden="true" />
      </button>
    </nav>

    <ServiceForm
      v-if="editing !== undefined"
      :service="editing"
      :categories="categories"
      :workers="[]"
      @close="editing = undefined"
      @saved="onSaved"
    />
  </section>
</template>

<style scoped>
.services-scroll {
  scrollbar-color: var(--services-accent) transparent;
}

.services-scroll[data-edge-fades='true']:not(:has(:focus-visible)) {
  mask-image: linear-gradient(
    to bottom,
    transparent,
    black var(--services-fade-start),
    black calc(100% - var(--services-fade-end)),
    transparent
  );
}
</style>
