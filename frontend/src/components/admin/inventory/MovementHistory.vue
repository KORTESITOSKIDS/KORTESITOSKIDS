<script setup>
// Movements, 10 per page: of one product (sku), of the whole inventory, or the latest ones (recent).
import { storeToRefs } from 'pinia'
import { computed, ref, shallowRef, useId, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { PhMagnifyingGlass } from '@phosphor-icons/vue'
import MovementRows from '@/components/admin/inventory/MovementRows.vue'
import ReverseSheet from '@/components/admin/inventory/ReverseSheet.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import TextField from '@/components/ui/forms/TextField.vue'
import Pagination from '@/components/ui/navigation/Pagination.vue'
import { useToast } from '@/composables/useToast'
import { useInventoryStore } from '@/stores/inventory'

const props = defineProps({
  sku: { type: String, default: '' },
  recent: { type: Boolean, default: false }, // inventory home: no reversal, with a link to the full history
})
const titleId = useId()
const store = useInventoryStore()
const { movements, movementsVersion, movementsRequests } = storeToRefs(store)
const route = useRoute()
const router = useRouter()
const search = ref('')
const searchError = ref('')
const movementId = computed(() => props.recent || typeof route.query.movement_id !== 'string' ? '' : route.query.movement_id.trim().toLowerCase())
const toast = useToast()
const reversing = ref(null)
const wanted = ref(1)
// The last page that loaded stays visible while the next one arrives.
const current = shallowRef(null)

const key = computed(() => store.movementsKey(props.sku, wanted.value, movementId.value))
const loading = computed(() => movementsRequests.value[key.value]?.loading ?? false)
const error = computed(() => movementsRequests.value[key.value]?.error ?? '')
const items = computed(() => current.value?.items ?? [])
const page = computed(() => current.value?.meta.page ?? 1)
const totalPages = computed(() => (current.value ? Math.max(1, Math.ceil(current.value.meta.total / current.value.meta.per_page)) : 1))
const reverseOpen = computed({
  get: () => reversing.value !== null,
  set: (open) => {
    if (!open) reversing.value = null
  },
})

const load = (force = false) => store.loadMovements(props.sku, wanted.value, movementId.value, force)
const UUID_PATTERN = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i

function submitSearch() {
  const id = search.value.trim().toLowerCase()
  if (id && !UUID_PATTERN.test(id)) {
    searchError.value = 'Escribe un UUID completo y válido.'
    return
  }
  searchError.value = ''
  if (id === movementId.value) {
    wanted.value = 1
    void load(true)
    return
  }
  void router.push({ query: { ...route.query, movement_id: id || undefined } })
}

function clearSearch() {
  search.value = ''
  submitSearch()
}

function goTo(number) {
  wanted.value = number
  void load()
}

watch(error, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: () => load(true) } })
})

watch([() => props.sku, movementId], () => {
  wanted.value = 1
  search.value = movementId.value
  searchError.value = ''
  current.value = movements.value[key.value] ?? null
  void load(Boolean(movementId.value))
}, { immediate: true })

watch(() => movements.value[key.value], (entry) => {
  if (entry) current.value = entry
}, { immediate: true })
watch(movementsVersion, () => void load())
</script>

<template>
  <section class="rounded-md border border-border bg-surface p-4 sm:p-5" :aria-labelledby="titleId">
    <div class="flex flex-wrap items-baseline justify-between gap-x-4">
      <h2 :id="titleId" class="text-xl">{{ recent ? 'Últimos movimientos' : sku ? 'Movimientos' : 'Todos los movimientos' }}</h2>
      <p class="text-sm text-ink-soft">{{ recent ? 'Solo el administrador registra entradas, salidas y ajustes.' : 'Un error no se borra: se anula con el movimiento contrario.' }}</p>
    </div>

    <form v-if="!recent" class="mt-4" novalidate @submit.prevent="submitSearch">
      <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
        <TextField
          :id="`${titleId}-movement-id`"
          v-model="search"
          class="min-w-0 flex-1"
          label="Buscar movimiento por UUID"
          :icon="PhMagnifyingGlass"
          placeholder="UUID del movimiento"
          type="search"
          :error="searchError"
          autocomplete="off"
          spellcheck="false"
          @update:model-value="searchError = ''"
        />
        <div class="flex gap-2">
          <AppButton type="submit">Buscar</AppButton>
          <AppButton v-if="movementId" variant="secondary" @click="clearSearch">Limpiar</AppButton>
        </div>
      </div>
      <p v-if="searchError" class="mt-1 text-sm text-error">{{ searchError }}</p>
    </form>

    <div v-if="!current && !error" role="status" class="mt-4 space-y-2">
      <span class="sr-only">Cargando movimientos…</span>
      <span v-for="row in 10" :key="row" aria-hidden="true" class="block h-14 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
    </div>
    <AppButton v-else-if="error && !items.length" variant="secondary" class="mt-4" @click="load(true)">Reintentar</AppButton>
    <p v-else-if="!items.length" class="py-6 text-center text-ink-soft">{{ movementId ? 'No encontramos un movimiento con ese UUID.' : 'Aún no hay movimientos.' }}</p>

    <template v-else>
      <MovementRows class="mt-2" :movements="items" :show-product="!sku" :reversible="!recent" :full-identifier="Boolean(movementId)" :aria-busy="loading || undefined" @reverse="reversing = $event" />
      <Pagination class="mt-3" :page="page" :pages="totalPages" label="Páginas de movimientos" :busy="loading" @change="goTo" />
      <RouterLink v-if="recent" :to="{ name: 'admin-inventory-history' }" class="inline-flex min-h-12 items-center font-medium text-primary-hover underline">Ver todo el historial</RouterLink>
    </template>

    <ReverseSheet v-if="!recent" v-model:open="reverseOpen" :movement="reversing" />
  </section>
</template>
