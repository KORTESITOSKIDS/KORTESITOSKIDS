<script setup>
// Every movement with its pages: of one product (sku) or of the whole inventory.
import { PhCaretLeft, PhCaretRight } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, ref, shallowRef, watch } from 'vue'
import MovementRows from '@/components/admin/inventory/MovementRows.vue'
import ReverseSheet from '@/components/admin/inventory/ReverseSheet.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import { useToast } from '@/composables/useToast'
import { useInventoryStore } from '@/stores/inventory'

const props = defineProps({ sku: { type: String, default: '' } })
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
  <section class="rounded-md border border-border bg-surface p-4 sm:p-5" aria-labelledby="movements-title">
    <div class="flex flex-wrap items-baseline justify-between gap-x-4">
      <h2 id="movements-title" class="text-xl">{{ sku ? 'Movimientos' : 'Todos los movimientos' }}</h2>
      <p class="text-sm text-ink-soft">Un error no se borra: se anula con el movimiento contrario.</p>
    </div>

    <div v-if="!current && !error" role="status" class="mt-4 space-y-2">
      <span class="sr-only">Cargando movimientos…</span>
      <span v-for="row in 5" :key="row" aria-hidden="true" class="block h-14 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
    </div>
    <AppButton v-else-if="error && !items.length" variant="secondary" class="mt-4" @click="load()">Reintentar</AppButton>
    <p v-else-if="!items.length" class="py-6 text-center text-ink-soft">Aún no hay movimientos.</p>

    <template v-else>
      <MovementRows class="mt-2" :movements="items" :show-product="!sku" reversible :aria-busy="loading || undefined" @reverse="reversing = $event" />
      <nav v-if="totalPages > 1" class="mt-3 flex items-center justify-center gap-3" aria-label="Páginas de movimientos">
        <button type="button" class="grid size-12 place-items-center rounded-full bg-primary-soft text-primary-hover disabled:opacity-40" :disabled="page <= 1 || loading" aria-label="Página anterior" @click="goTo(page - 1)">
          <PhCaretLeft :size="20" aria-hidden="true" />
        </button>
        <span aria-live="polite">Página {{ page }} de {{ totalPages }}</span>
        <button type="button" class="grid size-12 place-items-center rounded-full bg-primary-soft text-primary-hover disabled:opacity-40" :disabled="page >= totalPages || loading" aria-label="Página siguiente" @click="goTo(page + 1)">
          <PhCaretRight :size="20" aria-hidden="true" />
        </button>
      </nav>
    </template>

    <ReverseSheet v-model:open="reverseOpen" :movement="reversing" />
  </section>
</template>
