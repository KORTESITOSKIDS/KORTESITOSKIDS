<script setup>
import { PhArrowCounterClockwise, PhCaretLeft, PhCaretRight } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, onMounted, ref, watch } from 'vue'
import ReverseSheet from '@/components/admin/inventory/ReverseSheet.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import { useToast } from '@/composables/useToast'
import { formatDateShort } from '@/lib/dateTime'
import { formatCOP } from '@/lib/format'
import { movementLabel, signedUnits } from '@/lib/inventory'
import { useInventoryStore } from '@/stores/inventory'

const props = defineProps({ sku: { type: String, required: true } })
const store = useInventoryStore()
const { movements, movementsLoading: loading, movementsError: error } = storeToRefs(store)
const toast = useToast()
const reversing = ref(null)

const history = computed(() => movements.value[props.sku] ?? null)
const items = computed(() => history.value?.items ?? [])
const page = computed(() => history.value?.meta.page ?? 1)
const totalPages = computed(() => (history.value ? Math.max(1, Math.ceil(history.value.meta.total / history.value.meta.per_page)) : 1))
const reverseOpen = computed({
  get: () => reversing.value !== null,
  set: (open) => {
    if (!open) reversing.value = null
  },
})

const load = (number = page.value) => store.loadMovements(props.sku, number)

watch(error, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: () => load() } })
})

// History changes with every movement, so it is asked again each time the product opens.
onMounted(() => load(1))
</script>

<template>
  <section class="space-y-3" aria-labelledby="movements-title">
    <h2 id="movements-title" class="text-xl">Movimientos</h2>

    <div v-if="loading && !items.length" role="status" class="space-y-2">
      <span class="sr-only">Cargando movimientos…</span>
      <span v-for="row in 3" :key="row" aria-hidden="true" class="block h-20 rounded-md bg-primary-soft motion-safe:animate-pulse" />
    </div>
    <AppButton v-else-if="error && !items.length" variant="secondary" @click="load()">Reintentar</AppButton>
    <p v-else-if="!items.length" class="rounded-md border border-border bg-surface p-6 text-center text-ink-soft">Este producto aún no tiene movimientos.</p>

    <template v-else>
      <ul class="space-y-2" :aria-busy="loading || undefined">
        <li
          v-for="movement in items"
          :key="movement.id"
          class="flex flex-wrap items-center gap-3 rounded-md border border-border bg-surface p-3 sm:p-4"
          :class="{ 'opacity-70': movement.reversed }"
        >
          <span
            class="grid min-w-14 place-items-center rounded-pill px-2 py-1 text-lg font-bold"
            :class="movement.quantity > 0 ? 'bg-success-bg text-success' : 'bg-primary-soft text-ink'"
          >
            {{ signedUnits(movement.quantity) }}
          </span>
          <div class="min-w-0 flex-1">
            <p class="flex flex-wrap items-center gap-2 font-semibold">
              {{ movementLabel(movement.type) }}
              <span v-if="movement.is_reversal" class="rounded-pill bg-yellow px-2 text-sm font-medium text-ink">Anulación</span>
              <span v-if="movement.reversed" class="rounded-pill bg-border px-2 text-sm font-medium">Anulado</span>
            </p>
            <p class="text-sm">{{ movement.reason }}</p>
            <p class="text-sm text-ink-soft">
              <time :datetime="movement.moved_on">{{ formatDateShort(movement.moved_on) }}</time>
              · Quedaron {{ movement.stock_after }}
              <template v-if="movement.unit_price"> · {{ formatCOP(movement.unit_price) }} c/u</template>
              <template v-else-if="movement.type === 'entry'"> · Costo {{ formatCOP(movement.unit_cost) }} c/u</template>
              <template v-if="movement.created_by"> · {{ movement.created_by }}</template>
            </p>
          </div>
          <button
            v-if="!movement.is_reversal && !movement.reversed"
            type="button"
            class="inline-flex min-h-12 items-center gap-2 rounded-pill px-4 font-medium text-primary-hover hover:bg-primary-soft"
            @click="reversing = movement"
          >
            <PhArrowCounterClockwise :size="18" aria-hidden="true" /> Anular
          </button>
        </li>
      </ul>

      <nav v-if="totalPages > 1" class="flex items-center justify-center gap-3" aria-label="Páginas de movimientos">
        <button type="button" class="grid size-12 place-items-center rounded-full bg-primary-soft text-primary-hover disabled:opacity-40" :disabled="page <= 1 || loading" aria-label="Página anterior" @click="load(page - 1)">
          <PhCaretLeft :size="20" aria-hidden="true" />
        </button>
        <span>Página {{ page }} de {{ totalPages }}</span>
        <button type="button" class="grid size-12 place-items-center rounded-full bg-primary-soft text-primary-hover disabled:opacity-40" :disabled="page >= totalPages || loading" aria-label="Página siguiente" @click="load(page + 1)">
          <PhCaretRight :size="20" aria-hidden="true" />
        </button>
      </nav>
    </template>

    <ReverseSheet v-model:open="reverseOpen" :sku="sku" :movement="reversing" />
  </section>
</template>
