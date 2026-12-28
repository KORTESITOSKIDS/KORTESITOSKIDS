<script setup>
// Movements, 10 per page: of one product (sku) or of the whole inventory, filtered from the address.
import { PhFunnel } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, nextTick, onMounted, ref, useId, watch } from 'vue'
import { useRoute } from 'vue-router'
import MovementDetailSheet from '@/components/admin/inventory/MovementDetailSheet.vue'
import MovementFilterChips from '@/components/admin/inventory/MovementFilterChips.vue'
import MovementFilterFields from '@/components/admin/inventory/MovementFilterFields.vue'
import MovementFiltersSheet from '@/components/admin/inventory/MovementFiltersSheet.vue'
import MovementRows from '@/components/admin/inventory/MovementRows.vue'
import MovementSearch from '@/components/admin/inventory/MovementSearch.vue'
import ReverseSheet from '@/components/admin/inventory/ReverseSheet.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import Pagination from '@/components/ui/navigation/Pagination.vue'
import { useFocusRevalidation } from '@/composables/useFocusRevalidation'
import { useIsWide } from '@/composables/useIsWide'
import { useMovementFilters } from '@/composables/useMovementFilters'
import { useToast } from '@/composables/useToast'
import { movementFiltersFrom } from '@/lib/inventory'
import { useInventoryStore } from '@/stores/inventory'

const props = defineProps({ sku: { type: String, default: '' } })
const titleId = useId()
const filtersTitleId = useId()
const store = useInventoryStore()
const { movements, movementsVersion, movementsLoading: loading, movementsError: error, authorsError } = storeToRefs(store)
const route = useRoute()
const toast = useToast()
// From 1536 px the filters stay in a side column instead of a sheet.
const isWide = useIsWide()
const { clear } = useMovementFilters()
const filters = computed(() => movementFiltersFrom(route.query, { withProduct: !props.sku }))
const filtered = computed(() => Object.keys(filters.value).length > 0)
// The serial has its own field; the other filters count on the "Filtros" button.
const filterCount = computed(() => Object.keys(filters.value).filter((key) => key !== 'movement_id').length)
const choosing = ref(false)
const wanted = ref(1)
const listKey = computed(() => store.movementsListKey(props.sku, filters.value))
// The last page of the same list stays visible while the next one arrives.
const current = computed(() => (movements.value?.list === listKey.value ? movements.value : null))
const detail = ref(null)
const reversing = ref(null)

const items = computed(() => current.value?.items ?? [])
const total = computed(() => current.value?.meta.total ?? 0)
const page = computed(() => current.value?.meta.page ?? 1)
const totalPages = computed(() => (current.value ? Math.max(1, Math.ceil(current.value.meta.total / current.value.meta.per_page)) : 1))
const empty = computed(() => {
  if (filters.value.movement_id && Object.keys(filters.value).length === 1) return 'No encontramos un movimiento con ese serial.'
  return filtered.value ? 'Ningún movimiento coincide con los filtros.' : 'Aún no hay movimientos.'
})
const sheet = (target) => computed({
  get: () => target.value !== null,
  set: (open) => {
    if (!open) target.value = null
  },
})
const detailOpen = sheet(detail)
const reverseOpen = sheet(reversing)

const load = () => store.loadMovements(props.sku, wanted.value, filters.value)

function goTo(number) {
  wanted.value = number
  void load()
}

// The detail closes before the reversal opens: two sheets are never open at once.
async function startReversal(movement) {
  detail.value = null
  await nextTick()
  reversing.value = movement
}

watch(error, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: () => load() } })
})
watch(authorsError, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: store.loadAuthors } })
})

// New filters start again on page 1.
watch(listKey, () => {
  wanted.value = 1
  detail.value = null
  void load()
}, { immediate: true })
watch(movementsVersion, () => void load())
// Not while a movement is open.
useFocusRevalidation(() => (detail.value || reversing.value ? undefined : load()))
// Names for the filters and their chips.
onMounted(() => Promise.all([store.loadAuthors(), !props.sku && store.loadProducts()]))
</script>

<template>
  <div class="2xl:grid 2xl:grid-cols-[20rem_minmax(0,1fr)] 2xl:items-start 2xl:gap-6">
    <aside v-if="isWide" class="rounded-md border border-border bg-surface p-5" :aria-labelledby="filtersTitleId">
      <div class="mb-3 flex min-h-11 items-center justify-between gap-2">
        <h2 :id="filtersTitleId" class="text-xl">Filtros</h2>
        <button v-if="filterCount" type="button" class="min-h-11 px-2 font-medium text-primary-hover underline" @click="clear">Quitar filtros</button>
      </div>
      <MovementFilterFields :filters="filters" :with-product="!sku" stacked />
    </aside>

    <section class="min-w-0 rounded-md border border-border bg-surface p-4 sm:p-5" :aria-labelledby="titleId">
      <h2 :id="titleId" :class="sku ? 'mb-3 text-xl' : 'sr-only'">{{ sku ? 'Movimientos' : 'Todos los movimientos' }}</h2>
      <div class="flex flex-wrap items-center gap-x-4 gap-y-3">
        <div class="flex min-w-0 flex-1 basis-full gap-2 sm:basis-auto">
          <MovementSearch :value="filters.movement_id ?? ''" />
          <AppButton v-if="!isWide" variant="outline" class="shrink-0 max-sm:px-4 max-sm:text-base" :aria-label="filterCount ? `Filtros: ${filterCount} en uso` : undefined" @click="choosing = true">
            <PhFunnel :size="20" aria-hidden="true" />
            Filtros
            <span v-if="filterCount" class="grid h-6 min-w-6 place-items-center rounded-pill bg-primary px-1.5 text-sm text-white" aria-hidden="true">{{ filterCount }}</span>
          </AppButton>
        </div>
        <p class="min-h-5 text-sm text-ink-soft" aria-live="polite">
          <template v-if="current">{{ total === 1 ? '1 movimiento' : `${total} movimientos` }}{{ filtered ? ' con estos filtros' : '' }}</template>
        </p>
      </div>
      <MovementFilterChips v-if="!isWide" class="mt-3" :filters="filters" />

      <div v-if="!current && !error" role="status" class="mt-3 divide-y divide-border">
        <span class="sr-only">Cargando movimientos…</span>
        <span aria-hidden="true" class="hidden h-7 lg:block" />
        <span v-for="row in 10" :key="row" aria-hidden="true" class="block py-2.5 lg:py-2"><span class="block h-14.5 rounded-sm bg-primary-soft motion-safe:animate-pulse lg:h-9" /></span>
      </div>
      <AppButton v-else-if="error && !items.length" variant="secondary" class="mt-4" @click="load()">Reintentar</AppButton>
      <p v-else-if="!items.length" class="py-6 text-center text-ink-soft">{{ empty }}</p>
      <MovementRows v-else class="mt-3" :movements="items" :show-product="!sku" :aria-busy="loading || undefined" @open="detail = $event" />

      <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-ink-soft">Un error no se borra: se anula.</p>
        <Pagination v-if="items.length" :page="page" :pages="totalPages" label="Páginas de movimientos" :busy="loading" @change="goTo" />
      </div>

      <MovementFiltersSheet v-if="!isWide" v-model:open="choosing" :filters="filters" :with-product="!sku" :count="filterCount" />
      <MovementDetailSheet v-model:open="detailOpen" :movement="detail" :sku="sku" @reverse="startReversal" />
      <ReverseSheet v-model:open="reverseOpen" :movement="reversing" />
    </section>
  </div>
</template>
