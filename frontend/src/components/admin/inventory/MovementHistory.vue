<script setup>
// Movements, 10 per page: of one product (sku), of the whole inventory, or the latest ones (recent).
import { storeToRefs } from 'pinia'
import { computed, ref, shallowRef, useId, watch } from 'vue'
import { RouterLink } from 'vue-router'
import MovementRows from '@/components/admin/inventory/MovementRows.vue'
import ReverseSheet from '@/components/admin/inventory/ReverseSheet.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import Pagination from '@/components/ui/navigation/Pagination.vue'
import { useToast } from '@/composables/useToast'
import { useInventoryStore } from '@/stores/inventory'

const props = defineProps({
  sku: { type: String, default: '' },
  recent: { type: Boolean, default: false }, // inventory home: no reversal, with a link to the full history
})
const titleId = useId()
const store = useInventoryStore()
const { movements, movementsVersion, movementsLoading: loading, movementsError: error } = storeToRefs(store)
const toast = useToast()
const reversing = ref(null)
const wanted = ref(1)
// The last page that loaded stays visible while the next one arrives.
const current = shallowRef(null)

const items = computed(() => current.value?.items ?? [])
const page = computed(() => current.value?.meta.page ?? 1)
const totalPages = computed(() => (current.value ? Math.max(1, Math.ceil(current.value.meta.total / current.value.meta.per_page)) : 1))
const reverseOpen = computed({
  get: () => reversing.value !== null,
  set: (open) => {
    if (!open) reversing.value = null
  },
})

const load = () => store.loadMovements(props.sku, wanted.value)

function goTo(number) {
  wanted.value = number
  void load()
}

watch(error, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: () => load() } })
})

watch(() => movements.value[store.movementsKey(props.sku, wanted.value)], (entry) => {
  if (entry) current.value = entry
}, { immediate: true })
// The store answers from its copy unless there is a new movement.
watch(movementsVersion, load, { immediate: true })
</script>

<template>
  <section class="rounded-md border border-border bg-surface p-4 sm:p-5" :aria-labelledby="titleId">
    <div class="flex flex-wrap items-baseline justify-between gap-x-4">
      <h2 :id="titleId" class="text-xl">{{ recent ? 'Últimos movimientos' : sku ? 'Movimientos' : 'Todos los movimientos' }}</h2>
      <p class="text-sm text-ink-soft">{{ recent ? 'Solo el administrador registra entradas, salidas y ajustes.' : 'Un error no se borra: se anula con el movimiento contrario.' }}</p>
    </div>

    <div v-if="!current && !error" role="status" class="mt-4 space-y-2">
      <span class="sr-only">Cargando movimientos…</span>
      <span v-for="row in 10" :key="row" aria-hidden="true" class="block h-14 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
    </div>
    <AppButton v-else-if="error && !items.length" variant="secondary" class="mt-4" @click="load()">Reintentar</AppButton>
    <p v-else-if="!items.length" class="py-6 text-center text-ink-soft">Aún no hay movimientos.</p>

    <template v-else>
      <MovementRows class="mt-2" :movements="items" :show-product="!sku" :reversible="!recent" :aria-busy="loading || undefined" @reverse="reversing = $event" />
      <Pagination class="mt-3" :page="page" :pages="totalPages" label="Páginas de movimientos" :busy="loading" @change="goTo" />
      <RouterLink v-if="recent" :to="{ name: 'admin-inventory-history' }" class="inline-flex min-h-12 items-center font-medium text-primary-hover underline">Ver todo el historial</RouterLink>
    </template>

    <ReverseSheet v-if="!recent" v-model:open="reverseOpen" :movement="reversing" />
  </section>
</template>
