<script setup>
import { PhScissors } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, nextTick, onMounted, ref, useTemplateRef } from 'vue'
import ServiceCards from '@/components/admin/services/ServiceCards.vue'
import ServiceFilters from '@/components/admin/services/ServiceFilters.vue'
import ServicePagination from '@/components/admin/services/ServicePagination.vue'
import ServiceTable from '@/components/admin/services/ServiceTable.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import { useFocusRevalidation } from '@/composables/useFocusRevalidation'
import { useIsDesktop } from '@/composables/useIsDesktop'
import { useToast } from '@/composables/useToast'
import { DEFAULT_CATEGORY_IMAGE } from '@/lib/images'
import { useCategoryStore } from '@/stores/category'
import { useServiceStore } from '@/stores/service'

const SKELETON_ROWS = 10

const serviceStore = useServiceStore()
const {
  adminPageServices: services,
  adminPagination: pagination,
  adminPageLoading: loading,
  adminPageError: error,
  adminQuery: query,
  serviceCounts: counts,
  countsError,
} = storeToRefs(serviceStore)
const categoryStore = useCategoryStore()
const { adminCategories: categories, adminError: categoryError } = storeToRefs(categoryStore)
const toast = useToast()
const isDesktop = useIsDesktop()
const viewport = useTemplateRef('viewport')
const switching = ref(0)

const categoryBySlug = computed(() => new Map(categories.value.map((category) => [category.slug, category])))
const rows = computed(() => services.value.map((service) => {
  const category = categoryBySlug.value.get(service.category_slug)
  return {
    ...service,
    categoryName: service.category_slug === null ? 'Sin categoría' : category?.name ?? 'Categoría no disponible',
    fallbackImage: category?.image || DEFAULT_CATEGORY_IMAGE,
  }
}))
// A background refresh keeps the rows on screen; a new page or filter shows the skeleton.
const skeleton = computed(() => loading.value && (!pagination.value || switching.value > 0))
const filtered = computed(() => Boolean(query.value.search.trim() || query.value.status || query.value.category))
const emptyMessage = computed(() => {
  if (pagination.value?.total) return 'No hay servicios en esta página.'
  return filtered.value ? 'No hay servicios con estos filtros.' : 'Todavía no hay servicios.'
})

async function loadPage(changes = {}) {
  await serviceStore.loadAdminPage(changes)
  if (error.value) toast.error(error.value)
}

async function switchTo(changes, focus = false) {
  switching.value += 1
  viewport.value?.scrollTo({ top: 0 })
  try {
    await loadPage(changes)
  } finally {
    switching.value -= 1
  }
  if (focus && !error.value) {
    await nextTick()
    viewport.value?.focus({ preventScroll: true })
  }
}

async function loadCategories() {
  await categoryStore.loadAdmin()
  if (categoryError.value) {
    toast.error(categoryError.value, { action: { label: 'Reintentar', onClick: loadCategories } })
  }
}

async function loadAll() {
  await Promise.allSettled([loadPage(), loadCategories(), serviceStore.loadCounts()])
  // Without the list its own notice already explains the failure.
  if (countsError.value && !error.value) toast.error(countsError.value)
}

const changeFilters = (change) => switchTo({ ...change, page: 1 })
const clearFilters = () => switchTo({ search: '', status: '', category: '', page: 1 })

onMounted(loadAll)
useFocusRevalidation(loadAll)
</script>

<template>
  <section class="flex min-h-0 flex-1 flex-col gap-3" aria-labelledby="admin-services-list">
    <div class="shrink-0">
      <slot name="heading" />
    </div>

    <ServiceFilters class="shrink-0" :query="query" :counts="counts" :categories="categories" @change="changeFilters" />

    <h2 id="admin-services-list" class="sr-only">Listado de servicios</h2>
    <div
      ref="viewport"
      class="relative min-h-0 flex-1 overflow-y-auto overscroll-contain focus-visible:outline-3 focus-visible:outline-ink lg:rounded-md lg:border lg:border-border lg:bg-surface"
      role="region"
      aria-labelledby="admin-services-list"
      tabindex="0"
      data-lenis-prevent
      :aria-busy="loading"
    >
      <span v-if="skeleton" class="sr-only" role="status">Cargando servicios…</span>
      <template v-if="skeleton || rows.length">
        <ServiceTable v-if="isDesktop" :services="rows" :skeleton-rows="skeleton ? SKELETON_ROWS : 0" />
        <ServiceCards v-else :services="rows" :skeleton-rows="skeleton ? SKELETON_ROWS : 0" />
      </template>
      <div v-else-if="error" class="p-4 max-lg:px-0">
        <AppButton variant="secondary" @click="switchTo({})">Reintentar servicios</AppButton>
      </div>
      <div v-else class="flex flex-wrap items-center justify-between gap-3 rounded-md border border-border bg-surface p-4 lg:border-0">
        <p class="flex items-center gap-2 text-ink-soft">
          <PhScissors :size="20" aria-hidden="true" /> {{ emptyMessage }}
        </p>
        <AppButton v-if="filtered" variant="secondary" @click="clearFilters">Quitar filtros</AppButton>
      </div>
    </div>

    <ServicePagination
      v-if="pagination?.total"
      class="shrink-0"
      :page="pagination.page"
      :per-page="pagination.per_page"
      :total="pagination.total"
      :loading="loading"
      @go="(page) => switchTo({ page }, true)"
    />
  </section>
</template>
