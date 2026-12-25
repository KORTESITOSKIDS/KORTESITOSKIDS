<script setup>
// Movements, 10 per page: of one product (sku) or of the whole inventory, filtered from the address.
import { storeToRefs } from 'pinia'
import { computed, nextTick, ref, shallowRef, useId, watch } from 'vue'
import { useRoute } from 'vue-router'
import MovementDetailSheet from '@/components/admin/inventory/MovementDetailSheet.vue'
import MovementFilters from '@/components/admin/inventory/MovementFilters.vue'
import MovementRows from '@/components/admin/inventory/MovementRows.vue'
import ReverseSheet from '@/components/admin/inventory/ReverseSheet.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import Pagination from '@/components/ui/navigation/Pagination.vue'
import { useToast } from '@/composables/useToast'
import { movementFiltersFrom } from '@/lib/inventory'
import { useInventoryStore } from '@/stores/inventory'

const props = defineProps({ sku: { type: String, default: '' } })
const titleId = useId()
const store = useInventoryStore()
const { movements, movementsVersion, movementsRequests } = storeToRefs(store)
const route = useRoute()
const toast = useToast()
const filters = computed(() => movementFiltersFrom(route.query, { withProduct: !props.sku }))
const filtered = computed(() => Object.keys(filters.value).length > 0)
const wanted = ref(1)
// The last page that loaded stays visible while the next one arrives.
const current = shallowRef(null)
const detail = ref(null)
const reversing = ref(null)

const key = computed(() => store.movementsKey(props.sku, wanted.value, filters.value))
const loading = computed(() => movementsRequests.value[key.value]?.loading ?? false)
const error = computed(() => movementsRequests.value[key.value]?.error ?? '')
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

const load = (force = false) => store.loadMovements(props.sku, wanted.value, filters.value, force)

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
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: () => load(true) } })
})

// New filters start again on page 1, with the rows already kept for them.
watch(() => store.movementsKey(props.sku, 1, filters.value), () => {
  wanted.value = 1
  detail.value = null
  current.value = movements.value[key.value] ?? null
  void load()
}, { immediate: true })

watch(() => movements.value[key.value], (entry) => {
  if (entry) current.value = entry
}, { immediate: true })
// The store answers from its copy unless there is a new movement.
watch(movementsVersion, () => void load())
</script>

<template>
  <section class="rounded-md border border-border bg-surface p-4 sm:p-5" :aria-labelledby="titleId">
    <div class="flex flex-wrap items-baseline justify-between gap-x-4">
      <h2 :id="titleId" class="text-xl">{{ sku ? 'Movimientos' : 'Todos los movimientos' }}</h2>
      <p class="text-sm text-ink-soft" aria-live="polite">
        <template v-if="current">{{ total === 1 ? '1 movimiento' : `${total} movimientos` }}{{ filtered ? ' con estos filtros' : '' }} · </template>Un error no se borra: se anula.
      </p>
    </div>

    <MovementFilters :filters="filters" :with-product="!sku" />

    <div v-if="!current && !error" role="status" class="mt-4 space-y-2">
      <span class="sr-only">Cargando movimientos…</span>
      <span v-for="row in 10" :key="row" aria-hidden="true" class="block h-14 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
    </div>
    <AppButton v-else-if="error && !items.length" variant="secondary" class="mt-4" @click="load(true)">Reintentar</AppButton>
    <p v-else-if="!items.length" class="py-6 text-center text-ink-soft">{{ empty }}</p>

    <template v-else>
      <MovementRows class="mt-2" :movements="items" :show-product="!sku" :aria-busy="loading || undefined" @open="detail = $event" />
      <Pagination class="mt-3" :page="page" :pages="totalPages" label="Páginas de movimientos" :busy="loading" @change="goTo" />
    </template>

    <MovementDetailSheet v-model:open="detailOpen" :movement="detail" :sku="sku" @reverse="startReversal" />
    <ReverseSheet v-model:open="reverseOpen" :movement="reversing" />
  </section>
</template>
